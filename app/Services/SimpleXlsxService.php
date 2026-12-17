<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class SimpleXlsxService
{
    /**
     * Hasilkan dan download file Excel (.xlsx) valid sesuai standar ECMA-376 OpenXML.
     */
    public function download(string $filename, array $headers, array $rows, array $colWidths = []): BinaryFileResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip (ZipArchive) belum aktif di Laragon. Aktifkan ekstensi zip di PHP Extensions.');
        }

        $tmpDir = sys_get_temp_dir();
        $xlsxPath = $tmpDir.DIRECTORY_SEPARATOR.'erapor_'.uniqid('', true).'.xlsx';

        $zip = new ZipArchive();
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip .xlsx.');
        }

        $sharedStrings = [];
        $sharedIndexMap = [];

        $registerString = function (string $text) use (&$sharedStrings, &$sharedIndexMap): int {
            $clean = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);
            if (isset($sharedIndexMap[$clean])) {
                return $sharedIndexMap[$clean];
            }
            $idx = count($sharedStrings);
            $sharedStrings[] = $clean;
            $sharedIndexMap[$clean] = $idx;

            return $idx;
        };

        $sheetXml = $this->worksheetXml($headers, $rows, $colWidths, $registerString);
        $sharedStringsXml = $this->sharedStringsXml($sharedStrings);

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->relsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/sharedStrings.xml', $sharedStringsXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        if ($zip->close() !== true || ! file_exists($xlsxPath)) {
            throw new RuntimeException('Gagal menyimpan file .xlsx.');
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        return response()
            ->download($xlsxPath, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0',
            ])
            ->deleteFileAfterSend(true);
    }

    /**
     * Baca baris dari file .xlsx atau .csv menjadi array asosiatif berdasarkan baris header pertama.
     */
    public function readRows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if (in_array($ext, ['csv', 'txt'], true)) {
            return $this->readCsv($file->getRealPath());
        }

        if ($ext !== 'xlsx') {
            throw new RuntimeException('Format file harus .xlsx atau .csv.');
        }

        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip (ZipArchive) belum aktif untuk membaca file .xlsx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            throw new RuntimeException('File Excel (.xlsx) tidak dapat dibuka atau rusak.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sst = @simplexml_load_string($sharedXml);
            if ($sst && isset($sst->si)) {
                foreach ($sst->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $run) {
                            $text .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = $zip->getNameIndex($i);
                if (str_starts_with($name, 'xl/worksheets/sheet') && str_ends_with($name, '.xml')) {
                    $sheetXml = $zip->getFromIndex($i);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Worksheet tidak ditemukan di dalam file .xlsx.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if (! $sheet || ! isset($sheet->sheetData->row)) {
            return [];
        }

        $rawRows = [];
        foreach ($sheet->sheetData->row as $rowNode) {
            $rowValues = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string) $cell['r'];
                $colIndex = $this->colRefToIndex($ref);
                $type = (string) $cell['t'];

                if ($type === 's') {
                    $idx = (int) ((string) $cell->v);
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = isset($cell->is->t) ? (string) $cell->is->t : '';
                    if ($val === '' && isset($cell->is->r)) {
                        foreach ($cell->is->r as $run) {
                            $val .= (string) ($run->t ?? '');
                        }
                    }
                } else {
                    $val = (string) ($cell->v ?? '');
                }

                $rowValues[$colIndex] = trim($val);
            }

            if (! empty($rowValues)) {
                $maxCol = max(array_keys($rowValues));
                $normalized = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $normalized[$c] = $rowValues[$c] ?? '';
                }
                $rawRows[] = $normalized;
            }
        }

        return $this->mapHeaderRows($rawRows);
    }

    protected function readCsv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            return [];
        }

        $content = (string) preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split("/\r\n|\n|\r/", $content) ?: [];
        if (empty($lines)) {
            return [];
        }

        $firstLine = $lines[0] ?? '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rawRows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rawRows[] = array_map(fn ($v) => trim((string) $v), str_getcsv($line, $delimiter));
        }

        return $this->mapHeaderRows($rawRows);
    }

    protected function mapHeaderRows(array $rawRows): array
    {
        if (count($rawRows) < 2) {
            return [];
        }

        $headers = array_map(function ($h) {
            $clean = strtolower(trim((string) $h));
            $clean = (string) preg_replace('/[^a-z0-9]+/', '_', $clean);

            return trim($clean, '_');
        }, $rawRows[0]);

        $mapped = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $assoc = [];
            $hasValue = false;

            foreach ($headers as $idx => $key) {
                if ($key === '') {
                    continue;
                }
                $val = trim((string) ($row[$idx] ?? ''));
                if ($val !== '') {
                    $hasValue = true;
                }
                $assoc[$key] = $val;
            }

            if ($hasValue) {
                $mapped[] = $assoc;
            }
        }

        return $mapped;
    }

    protected function colRefToIndex(string $ref): int
    {
        $letters = preg_replace('/[^A-Z]/i', '', strtoupper($ref));
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }

    protected function indexToColLetters(int $index): string
    {
        $letters = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $num = intdiv($num - 1, 26);
        }

        return $letters;
    }

    protected function worksheetXml(array $headers, array $rows, array $colWidths, callable $registerString): string
    {
        $allRows = array_merge([$headers], $rows);
        $totalRows = count($allRows);
        $totalCols = max(1, count($headers));
        $lastColLetter = $this->indexToColLetters($totalCols - 1);
        $dimension = "A1:{$lastColLetter}{$totalRows}";

        $colsXml = '';
        if (! empty($headers)) {
            $colsXml .= '<cols>';
            foreach (array_values($headers) as $i => $h) {
                $w = $colWidths[$i] ?? max(14, min(42, strlen((string) $h) + 6));
                $colNum = $i + 1;
                $colsXml .= "<col min=\"{$colNum}\" max=\"{$colNum}\" width=\"{$w}\" customWidth=\"1\"/>";
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        foreach ($allRows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $style = $rIdx === 0 ? '1' : '0';
            $rowsXml .= "<row r=\"{$rowNum}\">";

            foreach (array_values($row) as $cIdx => $value) {
                $ref = $this->indexToColLetters($cIdx).$rowNum;
                if ($rIdx > 0 && (is_int($value) || is_float($value))) {
                    $rowsXml .= "<c r=\"{$ref}\" s=\"{$style}\"><v>{$value}</v></c>";
                } else {
                    $str = (string) ($value ?? '');
                    if ($str === '') {
                        $rowsXml .= "<c r=\"{$ref}\" s=\"{$style}\"/>";
                    } else {
                        $ssIdx = $registerString($str);
                        $rowsXml .= "<c r=\"{$ref}\" s=\"{$style}\" t=\"s\"><v>{$ssIdx}</v></c>";
                    }
                }
            }

            $rowsXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            ."<dimension ref=\"{$dimension}\"/>"
            .'<sheetViews><sheetView tabSelected="1" workbookViewId="0"/></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .$colsXml
            .'<sheetData>'.$rowsXml.'</sheetData>'
            .'<pageMargins left="0.7" right="0.7" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>'
            .'</worksheet>';
    }

    protected function sharedStringsXml(array $sharedStrings): string
    {
        $count = count($sharedStrings);
        $itemsXml = '';

        foreach ($sharedStrings as $str) {
            $escaped = htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $itemsXml .= "<si><t xml:space=\"preserve\">{$escaped}</t></si>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            ."<sst xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\" count=\"{$count}\" uniqueCount=\"{$count}\">"
            .$itemsXml
            .'</sst>';
    }

    protected function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="0"/>'
            .'<fonts count="2">'
            .'<font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'<dxfs count="0"/>'
            .'</styleSheet>';
    }

    protected function workbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<fileVersion appName="xl" lastEdited="5" lowestEdited="5" rupBuild="9302"/>'
            .'<bookViews><workbookView xWindow="0" yWindow="0" windowWidth="16384" windowHeight="8192"/></bookViews>'
            .'<sheets><sheet name="Template" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    protected function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>'
            .'</Relationships>';
    }

    protected function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    protected function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-officedocument.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            .'</Types>';
    }
}
