<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DapodikSetting;
use App\Models\Gtk;
use App\Models\Role;
use App\Models\Sekolah;
use App\Models\User;
use App\Services\DapodikSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = $request->string('role')->toString();
        $search = $request->string('q')->toString();

        $query = User::with(['roles', 'gtk.rombelPerwalian'])
            ->when($roleFilter, fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('slug', $roleFilter)))
            ->when($search, fn ($q) => $q->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")));

        $perPage = $this->resolvePerPage($request, (clone $query)->count());
        $users = $query->orderBy('name')->paginate($perPage)->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => Role::orderBy('id')->get(),
            'roleFilter' => $roleFilter,
            'search' => $search,
            'setting' => DapodikSetting::current(),
            'sekolah' => Sekolah::first(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:80', 'unique:users,username'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['exists:roles,slug'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            $user->syncRoleSlugs($validated['roles']);
            Gtk::ensureForUser($user, $validated['roles']);

            return $user;
        });

        return back()->with('success', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function updateKepsek(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gelar_depan_kepsek' => ['nullable', 'string', 'max:50'],
            'nama_kepsek' => ['required', 'string', 'max:150'],
            'gelar_belakang_kepsek' => ['nullable', 'string', 'max:100'],
            'nip_kepsek' => ['nullable', 'string', 'max:40'],
        ]);

        $setting = DapodikSetting::current();
        $setting->update([
            'gelar_depan_kepsek' => filled($validated['gelar_depan_kepsek'] ?? null) ? trim($validated['gelar_depan_kepsek']) : null,
            'nama_kepsek' => trim($validated['nama_kepsek']),
            'gelar_belakang_kepsek' => filled($validated['gelar_belakang_kepsek'] ?? null) ? trim($validated['gelar_belakang_kepsek']) : null,
            'nip_kepsek' => filled($validated['nip_kepsek'] ?? null) ? trim($validated['nip_kepsek']) : null,
        ]);

        $setting->refresh();
        if ($sekolah = Sekolah::first()) {
            $sekolah->update([
                'kepala_sekolah' => $setting->nama_kepsek_lengkap ?: $setting->nama_kepsek,
                'nip_kepsek' => $setting->nip_kepsek,
            ]);
        }

        return back()->with('success', 'Data Kepala Sekolah (nama, gelar, dan NIP) berhasil diperbarui.');
    }

    public function updateGelar(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'gelar_depan' => ['nullable', 'string', 'max:50'],
            'gelar_belakang' => ['nullable', 'string', 'max:100'],
        ]);

        $gelarDepan = filled($validated['gelar_depan'] ?? null) ? trim($validated['gelar_depan']) : null;
        $gelarBelakang = filled($validated['gelar_belakang'] ?? null) ? trim($validated['gelar_belakang']) : null;

        DB::transaction(function () use ($user, $gelarDepan, $gelarBelakang) {
            $user->update([
                'gelar_depan' => $gelarDepan,
                'gelar_belakang' => $gelarBelakang,
            ]);

            if (! $user->ptk_id) {
                Gtk::ensureForUser($user);
                $user->refresh();
            }

            if ($user->gtk) {
                $user->gtk->update([
                    'gelar_depan' => $gelarDepan,
                    'gelar_belakang' => $gelarBelakang,
                ]);
            }
        });

        $user->refresh()->load('gtk');

        return back()->with('success', "Gelar untuk {$user->nama_lengkap} berhasil diperbarui.");
    }

    public function updateRoles(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['exists:roles,slug'],
        ]);

        DB::transaction(function () use ($user, $validated) {
            $user->syncRoleSlugs($validated['roles']);
            Gtk::ensureForUser($user, $validated['roles']);
        });

        return back()->with('success', "Hak akses untuk {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang dipakai.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', "Status akun {$user->name} berhasil diubah.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $newPass = $request->input('password', 'erapor123');
        $user->update(['password' => Hash::make($newPass)]);

        return back()->with('success', "Password {$user->name} berhasil direset menjadi: {$newPass}");
    }

    public function generateFromDapodik(Request $request, DapodikSyncService $service): RedirectResponse
    {
        $includeSiswa = $request->boolean('include_siswa');
        $count = $service->provisionUsersFromDapodik($includeSiswa);

        return back()->with('success', "Generate akun dari data Dapodik selesai ({$count} akun baru dibuat, role wali kelas diperbarui).");
    }
}
