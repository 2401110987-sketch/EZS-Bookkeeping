<?php
/**
 * SimpleXLSXReader — minimal self-contained .xlsx reader for EZS financial scanner.
 * Uses only PHP built-ins: ZipArchive + SimpleXML. No composer needed.
 *
 * Usage:
 *   $reader = new SimpleXLSXReader($filePath);
 *   $value  = $reader->cell('L', 21);   // string|null
 *   $number = $reader->numCell('L', 21); // float|null
 */
class SimpleXLSXReader
{
    /** @var array<int,array<int,string>> $grid  [1-based row][1-based col] => raw string */
    private array $grid   = [];
    /** @var array<int,string> $sharedStrings */
    private array $shared = [];
    private bool  $loaded = false;
    private string $error = '';

    public function __construct(string $filePath)
    {
        $this->load($filePath);
    }

    public static function parseError(): string
    {
        return 'Could not open file (not a valid .xlsx or file is corrupt)';
    }

    public function isLoaded(): bool { return $this->loaded; }
    public function getError(): string { return $this->error; }

    // ── Public cell accessors ─────────────────────────────────

    /** Return raw string value of a cell, or null if empty. */
    public function cell(string $colLetter, int $row): ?string
    {
        $col = $this->colNum($colLetter);
        $v   = $this->grid[$row][$col] ?? null;
        return ($v === null || trim($v) === '') ? null : trim($v);
    }

    /** Return numeric value of a cell, or null if not numeric. */
    public function numCell(string $colLetter, int $row): ?float
    {
        $v = $this->cell($colLetter, $row);
        if ($v === null) return null;
        // Strip currency symbols, commas, spaces
        $c = preg_replace('/[^\d.\-]/', '', str_replace([',', ' '], '', $v));
        if ($c === '' || $c === '-') return null;
        return (float)$c;
    }

    // ── Loader ────────────────────────────────────────────────

    private function load(string $filePath): void
    {
        if (!file_exists($filePath)) {
            $this->error = "File not found: $filePath";
            return;
        }

        // .xlsx is a ZIP archive
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            $this->error = 'Cannot open file as ZIP — not a valid .xlsx file.';
            return;
        }

        // 1. Load shared strings (all text values live here)
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $this->shared = $this->parseSharedStrings($ssXml);
        }

        // 2. Find the first worksheet
        $sheetXml = null;
        // Try sheet1 directly
        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            // Walk workbook.xml.rels to find real name
            $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
            if ($relsXml !== false) {
                $rels = @simplexml_load_string($relsXml);
                if ($rels) {
                    foreach ($rels->Relationship as $rel) {
                        $type = (string)$rel['Type'];
                        if (strpos($type, 'worksheet') !== false) {
                            $target = 'xl/' . ltrim((string)$rel['Target'], '/');
                            $sheetXml = $zip->getFromName($target);
                            if ($sheetXml !== false) break;
                        }
                    }
                }
            }
        }

        $zip->close();

        if ($sheetXml === false || $sheetXml === null) {
            $this->error = 'Could not locate worksheet data inside the .xlsx file.';
            return;
        }

        // 3. Parse the sheet
        $this->parseSheet($sheetXml);
        $this->loaded = true;
    }

    private function parseSharedStrings(string $xml): array
    {
        $strings = [];
        $sx = @simplexml_load_string($xml);
        if (!$sx) return $strings;

        foreach ($sx->si as $si) {
            // <t> direct text
            if (isset($si->t)) {
                $strings[] = (string)$si->t;
            } else {
                // Rich text: concatenate all <r><t> segments
                $text = '';
                foreach ($si->r as $r) {
                    $text .= (string)$r->t;
                }
                $strings[] = $text;
            }
        }
        return $strings;
    }

    private function parseSheet(string $xml): void
    {
        $sx = @simplexml_load_string($xml);
        if (!$sx) return;

        // Register spreadsheetml namespace
        $ns = $sx->getNamespaces(true);
        $defaultNs = $ns[''] ?? '';

        foreach ($sx->sheetData->row as $rowEl) {
            $rowNum = (int)$rowEl['r'];
            foreach ($rowEl->c as $cell) {
                $ref  = (string)$cell['r'];           // e.g. "L21"
                $type = (string)($cell['t'] ?? '');    // 's'=shared string, 'n'=number, ''=number
                $v    = isset($cell->v) ? trim((string)$cell->v) : '';

                if ($type === 's') {
                    // Shared string index
                    $idx   = (int)$v;
                    $value = $this->shared[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = isset($cell->is->t) ? (string)$cell->is->t : '';
                } else {
                    $value = $v;
                }

                [$col, $row] = $this->parseRef($ref);
                if ($col > 0 && $row > 0) {
                    $this->grid[$row][$col] = $value;
                }
            }
        }
    }

    // ── Helpers ───────────────────────────────────────────────

    /** Parse "AB12" → [col_number, row_number] (1-based) */
    private function parseRef(string $ref): array
    {
        if (!preg_match('/^([A-Z]+)(\d+)$/', strtoupper($ref), $m)) return [0, 0];
        return [$this->colNum($m[1]), (int)$m[2]];
    }

    /** "AB" → 28 */
    private function colNum(string $col): int
    {
        $col = strtoupper(trim($col));
        $n   = 0;
        for ($i = 0; $i < strlen($col); $i++) {
            $n = $n * 26 + (ord($col[$i]) - 64);
        }
        return $n;
    }
}
