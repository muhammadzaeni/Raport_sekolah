<?php

namespace App\Services;

use App\Models\AnggotaRombel;
use App\Models\DapodikSetting;
use App\Models\DapodikSyncLog;
use App\Models\Ekstrakurikuler;
use App\Models\Gtk;
use App\Models\MataPelajaran;
use App\Models\Pembelajaran;
use App\Models\Rombel;
use App\Models\Sekolah;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\TujuanPembelajaran;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DapodikSyncService
{
    public function getSetting(): DapodikSetting
    {
        return DapodikSetting::current();
    }

    public function testConnection(): array
    {
        $setting = $this->getSetting();

        if ($setting->mode_koneksi === 'simulasi') {
            return [
                'ok' => true,
                'message' => 'Mode Simulasi aktif. Siap menjalankan sinkronisasi data contoh.',
                'data' => null,
            ];
        }

        if (blank($setting->npsn) || blank($setting->token)) {
            return [
                'ok' => false,
                'message' => 'NPSN dan Token/Key Web Service Dapodik harus diisi terlebih dahulu.',
                'data' => null,
            ];
        }

        $start = microtime(true);
        try {
            $rows = $this->fetchEndpoint('getSekolah', $setting);
            $ms = (int) round((microtime(true) - $start) * 1000);
            $namaSekolah = $rows[0]['nama'] ?? 'Sekolah Terdeteksi';

            return [
                'ok' => true,
                'message' => "Terhubung ke Dapodik ({$namaSekolah}) dalam {$ms} ms.",
                'data' => $rows[0] ?? null,
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal terhubung ke Web Service Dapodik: '.$e->getMessage(),
                'data' => null,
            ];
        }
    }

    public function syncAll(?int $userId = null): array
    {
        $setting = $this->getSetting();

        if ($setting->mode_koneksi === 'simulasi') {
            return $this->syncSimulationData($userId);
        }

        $summary = [];
        $endpoints = [
            'getSekolah' => fn (array $rows) => $this->upsertSekolah($rows),
            'getGtk' => fn (array $rows) => $this->upsertGtk($rows),
            'getPesertaDidik' => fn (array $rows) => $this->upsertPesertaDidik($rows),
            'getRombonganBelajar' => fn (array $rows) => $this->upsertRombel($rows, $setting),
        ];

        foreach ($endpoints as $endpoint => $handler) {
            $start = microtime(true);
            try {
                $rows = $this->fetchEndpoint($endpoint, $setting);
                $count = DB::transaction(fn () => $handler($rows));
                $ms = (int) round((microtime(true) - $start) * 1000);

                $this->logSync($userId, $endpoint, 'success', $count, 'Sinkronisasi berhasil.', $ms);
                $summary[$endpoint] = ['status' => 'success', 'count' => $count];
            } catch (\Throwable $e) {
                $ms = (int) round((microtime(true) - $start) * 1000);
                $this->logSync($userId, $endpoint, 'failed', 0, $e->getMessage(), $ms);
                $summary[$endpoint] = ['status' => 'failed', 'error' => $e->getMessage()];
            }
        }

        $provisioned = $this->provisionUsersFromDapodik();
        $setting->update(['last_synced_at' => now()]);

        $summary['provisioned_users'] = $provisioned;

        return $summary;
    }

    /**
     * Digunakan oleh endpoint Sync Bridge saat aplikasi sudah di-hosting di VPS online.
     */
    public function syncFromPayload(array $payload, ?int $userId = null): array
    {
        $setting = $this->getSetting();
        $summary = [];

        $map = [
            'sekolah' => ['getSekolah', fn (array $rows) => $this->upsertSekolah($rows)],
            'gtk' => ['getGtk', fn (array $rows) => $this->upsertGtk($rows)],
            'peserta_didik' => ['getPesertaDidik', fn (array $rows) => $this->upsertPesertaDidik($rows)],
            'rombel' => ['getRombonganBelajar', fn (array $rows) => $this->upsertRombel($rows, $setting)],
        ];

        foreach ($map as $key => [$endpoint, $handler]) {
            if (! isset($payload[$key]) || ! is_array($payload[$key])) {
                continue;
            }

            $rows = $this->normalizeRows($payload[$key]);
            $count = DB::transaction(fn () => $handler($rows));
            $this->logSync($userId, "bridge:{$endpoint}", 'success', $count, 'Sinkronisasi via Sync Bridge.', 0);
            $summary[$key] = $count;
        }

        $summary['provisioned_users'] = $this->provisionUsersFromDapodik();
        $setting->update(['last_synced_at' => now()]);

        return $summary;
    }

    protected function fetchEndpoint(string $endpoint, DapodikSetting $setting): array
    {
        $baseUrl = rtrim((string) ($setting->base_url ?: config('dapodik.base_url')), '/');
        $baseUrl = preg_replace('#/WebService$#i', '', $baseUrl) ?: $baseUrl;
        $url = "{$baseUrl}/WebService/{$endpoint}";

        $token = preg_replace('/^Bearer\s+/i', '', trim((string) $setting->token));
        $npsn = trim((string) $setting->npsn);

        $response = Http::timeout(config('dapodik.timeout', 30))
            ->acceptJson()
            ->withToken($token)
            ->get($url, [
                'npsn' => $npsn,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException("HTTP {$response->status()} dari {$endpoint}: {$response->body()}");
        }

        $rawBody = $response->body();
        $cleanBody = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', $rawBody));
        $json = json_decode($cleanBody, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);

        // Beberapa versi Web Service Dapodik menyisipkan header HTTP mentah di dalam body sebelum JSON
        if (! is_array($json) && preg_match('/^HTTP\/\d+\.\d+\s+\d+.*?(\{|\[)/s', $cleanBody, $m, PREG_OFFSET_CAPTURE)) {
            $jsonPart = substr($cleanBody, $m[1][1]);
            $json = json_decode($jsonPart, true, 512, JSON_INVALID_UTF8_SUBSTITUTE);
        }

        if (! is_array($json)) {
            $contentType = $response->header('Content-Type') ?: 'tidak diketahui';
            $snippet = Str::limit(trim((string) preg_replace('/\s+/', ' ', strip_tags($rawBody))), 200);
            throw new RuntimeException(
                "Respons {$endpoint} bukan JSON yang valid (HTTP {$response->status()}, Content-Type: {$contentType}, URL: {$url}). Cuplikan respons: {$snippet}"
            );
        }

        if ((isset($json['results']) && $json['results'] === false) || (isset($json['success']) && $json['success'] === false)) {
            throw new RuntimeException($json['message'] ?? "Dapodik menolak request {$endpoint}.");
        }

        return $this->normalizeRows($json);
    }

    protected function normalizeRows(array $json): array
    {
        if (isset($json['rows']) && is_array($json['rows'])) {
            return $json['rows'];
        }

        if (Arr::isList($json)) {
            return $json;
        }

        return [$json];
    }

    protected function upsertSekolah(array $rows): int
    {
        $count = 0;
        foreach ($rows as $row) {
            $sekolahId = $row['sekolah_id'] ?? null;
            if (! $sekolahId) {
                continue;
            }

            Sekolah::updateOrCreate(
                ['sekolah_id' => $sekolahId],
                [
                    'npsn' => $row['npsn'] ?? '',
                    'nama' => $row['nama'] ?? 'SMAS Manbaul Huda',
                    'nss' => $row['nss'] ?? null,
                    'status_sekolah' => ($row['status_sekolah_str'] ?? '') ?: 'Swasta',
                    'alamat_jalan' => 'Jl.Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841',
                    'desa_kelurahan' => 'Sirnasari',
                    'kecamatan' => 'Tanjungsari',
                    'kabupaten_kota' => 'Kab. Bogor',
                    'provinsi' => $row['provinsi'] ?? 'Jawa Barat',
                    'kode_pos' => '16841',
                    'nomor_telepon' => $row['nomor_telepon'] ?? null,
                    'email' => 'smamanbaulhuda17@gmail.com',
                    'website' => $row['website'] ?? null,
                ]
            );
            $count++;
        }

        return $count;
    }

    protected function upsertGtk(array $rows): int
    {
        $count = 0;
        foreach ($rows as $row) {
            $ptkId = $row['ptk_id'] ?? null;
            if (! $ptkId) {
                continue;
            }

            Gtk::updateOrCreate(
                ['ptk_id' => $ptkId],
                [
                    'ptk_terdaftar_id' => $row['ptk_terdaftar_id'] ?? null,
                    'nama' => $row['nama'] ?? 'Tanpa Nama',
                    'nip' => $row['nip'] ?? null,
                    'nuptk' => $row['nuptk'] ?? null,
                    'nik' => $row['nik'] ?? null,
                    'jenis_kelamin' => $row['jenis_kelamin'] ?? null,
                    'tempat_lahir' => $row['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $this->parseDate($row['tanggal_lahir'] ?? null),
                    'jenis_ptk' => $row['jenis_ptk_id_str'] ?? ($row['jenis_ptk'] ?? null),
                    'status_kepegawaian' => $row['status_kepegawaian_id_str'] ?? ($row['status_kepegawaian'] ?? null),
                    'email' => $row['email'] ?? null,
                    'no_hp' => $row['no_hp'] ?? null,
                ]
            );
            $count++;
        }

        return $count;
    }

    protected function upsertRombel(array $rows, DapodikSetting $setting): int
    {
        $tahunAjaran = $this->resolveTahunAjaran($setting->semester_id);
        $count = 0;

        foreach ($rows as $row) {
            $rombelId = $row['rombongan_belajar_id'] ?? null;
            if (! $rombelId) {
                continue;
            }

            $tingkat = (string) ($row['tingkat_pendidikan_id'] ?? '10');
            $fase = $tingkat === '10' ? 'E' : 'F';
            $ptkId = $row['ptk_id'] ?? null;
            $waliGtk = $ptkId ? Gtk::where('ptk_id', $ptkId)->first() : null;
            $jenisRombel = $this->detectJenisRombel($row);

            $rombel = Rombel::updateOrCreate(
                ['rombongan_belajar_id' => $rombelId],
                [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'nama' => $row['nama'] ?? 'Kelas',
                    'tingkat_pendidikan_id' => $tingkat,
                    'fase' => $fase,
                    'kurikulum' => $row['kurikulum_id_str'] ?? ($row['kurikulum'] ?? 'Kurikulum Merdeka'),
                    'jenis_rombel' => $jenisRombel,
                    'ptk_id' => $ptkId,
                    'wali_kelas_gtk_id' => $waliGtk?->id,
                ]
            );

            if ($jenisRombel === 'ekskul') {
                Ekstrakurikuler::updateOrCreate(
                    ['rombongan_belajar_id' => $rombelId],
                    [
                        'nama' => $row['nama'] ?? 'Ekstrakurikuler',
                        'pembina_gtk_id' => $waliGtk?->id,
                    ]
                );
            }

            // Sync anggota rombel (termasuk reguler, matpel pilihan, dan ekstrakurikuler)
            if (! empty($row['anggota_rombel']) && is_array($row['anggota_rombel'])) {
                foreach ($row['anggota_rombel'] as $anggota) {
                    $pdId = $anggota['peserta_didik_id'] ?? null;
                    if (! $pdId) {
                        continue;
                    }

                    $siswa = Siswa::where('peserta_didik_id', $pdId)->first();
                    if (! $siswa && ! empty($anggota['nama'])) {
                        $siswa = Siswa::create([
                            'peserta_didik_id' => $pdId,
                            'nisn' => $anggota['nisn'] ?? null,
                            'nipd' => $anggota['nipd'] ?? null,
                            'nama' => $anggota['nama'],
                            'jenis_kelamin' => $anggota['jenis_kelamin'] ?? null,
                        ]);
                    }

                    if ($siswa) {
                        $arId = $anggota['anggota_rombel_id'] ?? ('dapodik-ar-'.$rombel->id.'-'.$pdId);
                        AnggotaRombel::updateOrCreate(
                            ['rombel_id' => $rombel->id, 'siswa_id' => $siswa->id],
                            ['anggota_rombel_id' => $arId]
                        );
                    }
                }
            }

            // Sync pembelajaran (mapping guru-mapel di rombel tersebut)
            if (! empty($row['pembelajaran']) && is_array($row['pembelajaran'])) {
                foreach ($row['pembelajaran'] as $idx => $pemb) {
                    $pembId = $pemb['pembelajaran_id'] ?? null;
                    if (! $pembId) {
                        continue;
                    }

                    $mapelIdDapodik = (string) ($pemb['mata_pelajaran_id'] ?? '');
                    $namaMapel = $pemb['nama_mata_pelajaran'] ?? ($pemb['mata_pelajaran_id_str'] ?? 'Mata Pelajaran');

                    $mapel = MataPelajaran::updateOrCreate(
                        ['mata_pelajaran_id' => $mapelIdDapodik ?: Str::slug($namaMapel)],
                        [
                            'nama' => $namaMapel,
                            'kelompok' => 'Umum',
                            'urutan' => $idx + 1,
                        ]
                    );

                    $guruPtkId = $pemb['ptk_id'] ?? null;
                    $guruGtk = $guruPtkId ? Gtk::where('ptk_id', $guruPtkId)->first() : null;

                    Pembelajaran::updateOrCreate(
                        ['pembelajaran_id' => $pembId],
                        [
                            'rombel_id' => $rombel->id,
                            'mata_pelajaran_id' => $mapel->id,
                            'gtk_id' => $guruGtk?->id,
                            'ptk_id_dapodik' => $guruPtkId,
                            'nama_mapel_dapodik' => $namaMapel,
                        ]
                    );
                }
            }

            $count++;
        }

        return $count;
    }

    protected function upsertPesertaDidik(array $rows): int
    {
        $count = 0;
        foreach ($rows as $row) {
            $pdId = $row['peserta_didik_id'] ?? null;
            if (! $pdId) {
                continue;
            }

            $siswa = Siswa::updateOrCreate(
                ['peserta_didik_id' => $pdId],
                [
                    'nisn' => $row['nisn'] ?? null,
                    'nipd' => $row['nipd'] ?? null,
                    'nik' => $row['nik'] ?? null,
                    'nama' => $row['nama'] ?? 'Siswa',
                    'jenis_kelamin' => $row['jenis_kelamin'] ?? null,
                    'tempat_lahir' => $row['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $this->parseDate($row['tanggal_lahir'] ?? null),
                    'agama' => $row['agama_id_str'] ?? ($row['agama'] ?? null),
                    'alamat_jalan' => $row['alamat_jalan'] ?? null,
                    'nama_ayah' => $row['nama_ayah'] ?? null,
                    'nama_ibu' => $row['nama_ibu'] ?? null,
                    'nama_wali' => $row['nama_wali'] ?? null,
                    'no_telp_ortu' => $row['nomor_telepon_seluler'] ?? ($row['nomor_telepon_rumah'] ?? null),
                    'sekolah_asal' => $row['sekolah_asal'] ?? null,
                ]
            );

            // Jika payload getPesertaDidik membawa rombongan_belajar_id & anggota_rombel_id
            $rombelDapodikId = $row['rombongan_belajar_id'] ?? null;
            $anggotaRombelId = $row['anggota_rombel_id'] ?? null;
            if ($rombelDapodikId && $anggotaRombelId) {
                $rombel = Rombel::where('rombongan_belajar_id', $rombelDapodikId)->first();
                if ($rombel) {
                    AnggotaRombel::updateOrCreate(
                        ['rombel_id' => $rombel->id, 'siswa_id' => $siswa->id],
                        ['anggota_rombel_id' => $anggotaRombelId]
                    );
                }
            }

            $count++;
        }

        return $count;
    }

    /**
     * Generate/update akun login otomatis untuk seluruh GTK hasil Dapodik.
     */
    public function provisionUsersFromDapodik(bool $includeSiswa = false): int
    {
        $createdOrUpdated = 0;

        foreach (Gtk::all() as $gtk) {
            $username = $gtk->nuptk ?: ($gtk->nip ?: ($gtk->email ?: Str::slug($gtk->nama, '.')));
            $user = User::where('ptk_id', $gtk->ptk_id)->first();

            if (! $user) {
                $uniqueUsername = $this->ensureUniqueUsername($username);
                $user = User::create([
                    'name' => $gtk->nama,
                    'username' => $uniqueUsername,
                    'email' => $this->uniqueEmailOrNull($gtk->email),
                    'password' => Hash::make('guru12345'),
                    'ptk_id' => $gtk->ptk_id,
                    'is_active' => true,
                ]);
                $createdOrUpdated++;
            } else {
                $user->update(['name' => $gtk->nama]);
            }

            $roles = $user->roles->pluck('slug')->all();
            if (! in_array('guru', $roles, true)) {
                $roles[] = 'guru';
            }

            $isWalas = Rombel::where('wali_kelas_gtk_id', $gtk->id)->exists();
            if ($isWalas && ! in_array('walas', $roles, true)) {
                $roles[] = 'walas';
            }

            $user->syncRoleSlugs(array_unique($roles));
        }

        if ($includeSiswa) {
            foreach (Siswa::all() as $siswa) {
                $username = $siswa->nisn ?: ($siswa->nipd ?: Str::slug($siswa->nama, '.'));
                $user = User::where('peserta_didik_id', $siswa->peserta_didik_id)->first();

                if (! $user) {
                    $user = User::create([
                        'name' => $siswa->nama,
                        'username' => $this->ensureUniqueUsername($username),
                        'password' => Hash::make('siswa12345'),
                        'peserta_didik_id' => $siswa->peserta_didik_id,
                        'is_active' => true,
                    ]);
                    $user->syncRoleSlugs(['siswa']);
                    $createdOrUpdated++;
                }
            }
        }

        return $createdOrUpdated;
    }

    /**
     * Mode simulasi agar aplikasi dapat diuji coba langsung tanpa server Dapodik aktif.
     */
    public function syncSimulationData(?int $userId = null): array
    {
        $setting = $this->getSetting();
        $tahunAjaran = $this->resolveTahunAjaran($setting->semester_id ?: '20261');

        DB::transaction(function () use ($setting, $tahunAjaran) {
            $sekolah = Sekolah::updateOrCreate(
                ['sekolah_id' => 'demo-sekolah-001'],
                [
                    'npsn' => $setting->npsn ?: '20109999',
                    'nama' => 'SMAS Manbaul Huda',
                    'status_sekolah' => 'Swasta',
                    'nama_yayasan' => null,
                    'alamat_jalan' => 'Jl.Transyogie Serena, Ds. Sirnasari Kec. Tanjungsari Kab. Bogor 16841',
                    'kecamatan' => 'Tanjungsari',
                    'kabupaten_kota' => 'Kab. Bogor',
                    'provinsi' => 'Jawa Barat',
                    'kode_pos' => '16841',
                    'email' => 'smamanbaulhuda17@gmail.com',
                    'kepala_sekolah' => $setting->nama_kepsek ?: 'Drs. Ahmad Hidayat, M.Pd.',
                    'nip_kepsek' => $setting->nip_kepsek ?: '-',
                ]
            );

            $guru1 = Gtk::updateOrCreate(
                ['ptk_id' => 'demo-ptk-001'],
                [
                    'nama' => 'Budi Santoso, S.Pd.',
                    'nuptk' => '1234567890123451',
                    'jenis_kelamin' => 'L',
                    'jenis_ptk' => 'Guru Mapel',
                    'status_kepegawaian' => 'GTY/PTY',
                    'email' => 'budi.santoso@sekolah.sch.id',
                ]
            );

            $guru2 = Gtk::updateOrCreate(
                ['ptk_id' => 'demo-ptk-002'],
                [
                    'nama' => 'Siti Aminah, M.Pd.',
                    'nuptk' => '1234567890123452',
                    'jenis_kelamin' => 'P',
                    'jenis_ptk' => 'Guru Mapel',
                    'status_kepegawaian' => 'GTY/PTY',
                    'email' => 'siti.aminah@sekolah.sch.id',
                ]
            );

            $rombel = Rombel::updateOrCreate(
                ['rombongan_belajar_id' => 'demo-rombel-xa'],
                [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'nama' => 'X-A',
                    'tingkat_pendidikan_id' => '10',
                    'fase' => 'E',
                    'kurikulum' => 'Kurikulum Merdeka',
                    'ptk_id' => $guru1->ptk_id,
                    'wali_kelas_gtk_id' => $guru1->id,
                ]
            );

            $siswaList = [
                ['id' => 'demo-pd-001', 'nisn' => '0091234501', 'nipd' => '26001', 'nama' => 'Alya Putri Ramadhani', 'jk' => 'P'],
                ['id' => 'demo-pd-002', 'nisn' => '0091234502', 'nipd' => '26002', 'nama' => 'Dimas Pratama Wijaya', 'jk' => 'L'],
                ['id' => 'demo-pd-003', 'nisn' => '0091234503', 'nipd' => '26003', 'nama' => 'Nadia Khairunnisa', 'jk' => 'P'],
            ];

            foreach ($siswaList as $idx => $s) {
                $siswa = Siswa::updateOrCreate(
                    ['peserta_didik_id' => $s['id']],
                    [
                        'nisn' => $s['nisn'],
                        'nipd' => $s['nipd'],
                        'nama' => $s['nama'],
                        'jenis_kelamin' => $s['jk'],
                        'tempat_lahir' => 'Jakarta',
                        'tanggal_lahir' => '2010-05-1'.($idx + 1),
                        'agama' => 'Islam',
                    ]
                );

                AnggotaRombel::updateOrCreate(
                    ['anggota_rombel_id' => "demo-ar-{$s['nisn']}"],
                    ['rombel_id' => $rombel->id, 'siswa_id' => $siswa->id]
                );
            }

            $mapels = [
                ['id' => '4010', 'nama' => 'Matematika (Umum)', 'kelompok' => 'Umum', 'gtk' => $guru1],
                ['id' => '3010', 'nama' => 'Bahasa Indonesia', 'kelompok' => 'Umum', 'gtk' => $guru2],
                ['id' => '9901', 'nama' => 'Pendidikan Karakter Yayasan', 'kelompok' => 'Khas Yayasan', 'gtk' => $guru2],
            ];

            foreach ($mapels as $idx => $m) {
                $mapel = MataPelajaran::updateOrCreate(
                    ['mata_pelajaran_id' => $m['id']],
                    ['nama' => $m['nama'], 'kelompok' => $m['kelompok'], 'urutan' => $idx + 1]
                );

                $pemb = Pembelajaran::updateOrCreate(
                    ['pembelajaran_id' => "demo-pemb-{$m['id']}"],
                    [
                        'rombel_id' => $rombel->id,
                        'mata_pelajaran_id' => $mapel->id,
                        'gtk_id' => $m['gtk']->id,
                        'ptk_id_dapodik' => $m['gtk']->ptk_id,
                        'nama_mapel_dapodik' => $m['nama'],
                        'kkp' => 75,
                    ]
                );

                if ($pemb->tujuanPembelajarans()->count() === 0) {
                    TujuanPembelajaran::create([
                        'pembelajaran_id' => $pemb->id,
                        'kode_tp' => 'TP.1',
                        'deskripsi' => "Memahami konsep dasar {$m['nama']} pada Fase E secara analitis.",
                        'urutan' => 1,
                    ]);
                    TujuanPembelajaran::create([
                        'pembelajaran_id' => $pemb->id,
                        'kode_tp' => 'TP.2',
                        'deskripsi' => "Menerapkan keterampilan pemecahan masalah pada materi {$m['nama']} dalam kehidupan sehari-hari.",
                        'urutan' => 2,
                    ]);
                }
            }

            Ekstrakurikuler::firstOrCreate(['nama' => 'Pramuka'], ['pembina_gtk_id' => $guru1->id]);
            Ekstrakurikuler::firstOrCreate(['nama' => 'KIR / Karya Ilmiah Remaja'], ['pembina_gtk_id' => $guru2->id]);

            if (! $setting->npsn) {
                $setting->npsn = $sekolah->npsn;
            }
            $setting->last_synced_at = now();
            $setting->save();
        });

        $provisioned = $this->provisionUsersFromDapodik(true);
        $this->logSync($userId, 'simulasi:full', 'success', 3, 'Sinkronisasi data simulasi berhasil.', 50);

        return [
            'mode' => 'simulasi',
            'provisioned_users' => $provisioned,
        ];
    }

    protected function detectJenisRombel(array $row): string
    {
        $code = (string) ($row['jenis_rombel'] ?? $row['jenis_rombel_id'] ?? '');
        $str = strtolower((string) ($row['jenis_rombel_str'] ?? $row['jenis_rombel_id_str'] ?? $row['deskripsi_jenis_rombel'] ?? ''));

        if ($code === '51' || str_contains($str, 'ekstra')) {
            return 'ekskul';
        }

        if ($code === '16' || str_contains($str, 'pilihan')) {
            return 'matpel_pilihan';
        }

        return 'reguler';
    }

    protected function resolveTahunAjaran(string $kodeSemester): TahunAjaran
    {
        $tahun = (int) substr($kodeSemester, 0, 4);
        $semCode = substr($kodeSemester, 4, 1);
        $semester = $semCode === '2' ? 'Genap' : 'Ganjil';
        $label = $tahun.'/'.($tahun + 1);

        TahunAjaran::where('kode_semester', '!=', $kodeSemester)->update(['is_active' => false]);

        return TahunAjaran::updateOrCreate(
            ['kode_semester' => $kodeSemester],
            [
                'tahun_ajaran' => $label,
                'semester' => $semester,
                'is_active' => true,
            ]
        );
    }

    protected function parseDate(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        $ts = strtotime($value);

        return $ts ? date('Y-m-d', $ts) : null;
    }

    protected function ensureUniqueUsername(string $base): string
    {
        $clean = Str::lower(preg_replace('/[^A-Za-z0-9._-]/', '', $base)) ?: 'user';
        $candidate = $clean;
        $i = 1;
        while (User::where('username', $candidate)->exists()) {
            $candidate = $clean.$i;
            $i++;
        }

        return $candidate;
    }

    protected function uniqueEmailOrNull(?string $email): ?string
    {
        if (! $email || User::where('email', $email)->exists()) {
            return null;
        }

        return $email;
    }

    protected function logSync(?int $userId, string $endpoint, string $status, int $count, string $message, int $ms): void
    {
        DapodikSyncLog::create([
            'user_id' => $userId,
            'endpoint' => $endpoint,
            'status' => $status,
            'records_processed' => $count,
            'message' => Str::limit($message, 1000),
            'duration_ms' => $ms,
        ]);
    }
}
