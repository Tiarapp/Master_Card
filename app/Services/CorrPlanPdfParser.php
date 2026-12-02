<?php

namespace App\Services;

use RuntimeException;
use Smalot\PdfParser\Parser;

/**
 * Parses the "FR-PPIC-04 Planning Produksi Corrugating" PDF form into structured rows.
 *
 * Text is read with its page coordinates and mapped to columns by x position, because the
 * plain text order of this form is scrambled. Each plan row is anchored by its row number
 * (01, 02, ...) in the left-most column.
 */
class CorrPlanPdfParser
{
    // Vertical window (PDF points) around a row-number anchor that belongs to the same row.
    private const ROW_ABOVE = 28;
    private const ROW_BELOW = 12;

    // Layer cells: [name, x from, x to]. L1/BF/LT/CF/L2 = atas/flute1/tengah/flute2/bawah.
    private const LAYERS = [
        'atas' => [520, 560],
        'flute1' => [560, 598],
        'tengah' => [598, 628],
        'flute2' => [628, 656],
        'bawah' => [656, 692],
    ];

    public function parseFile(string $path): array
    {
        // Standalone install resolved for PHP 7.4; the root composer.lock cannot be installed there.
        if (! class_exists(Parser::class)) {
            require_once dirname(__DIR__, 2) . '/third_party/pdfparser/vendor/autoload.php';
        }

        try {
            $pdf = (new Parser())->parseFile($path);
            $pages = [];
            foreach ($pdf->getPages() as $page) {
                $fragments = [];
                foreach ($page->getDataTm() as $item) {
                    $fragments[] = [
                        'x' => round((float) $item[0][4], 1),
                        'y' => round((float) $item[0][5], 1),
                        't' => (string) $item[1],
                    ];
                }
                $pages[] = $fragments;
            }
        } catch (\Throwable $e) {
            throw new RuntimeException('File PDF tidak dapat dibaca: ' . $e->getMessage(), 0, $e);
        }

        return $this->parsePages($pages);
    }

    /**
     * @param array<int, array<int, array{x: float, y: float, t: string}>> $pages
     */
    public function parsePages(array $pages): array
    {
        $result = [
            'tanggal' => null,
            'revisi' => null,
            'shift' => null,
            'total_rm' => null,
            'total_kg' => null,
            'rows' => [],
        ];

        foreach ($pages as $fragments) {
            $header = $this->parseHeader($fragments);
            foreach (['tanggal', 'revisi', 'shift', 'total_rm', 'total_kg'] as $key) {
                $result[$key] ??= $header[$key];
            }
            foreach ($this->parseRows($fragments) as $row) {
                $result['rows'][] = $row;
            }
        }

        if ($result['rows'] === []) {
            throw new RuntimeException('Tidak ada baris planning yang terbaca. Pastikan file adalah form FR-PPIC-04 Planning Produksi Corrugating.');
        }

        return $result;
    }

    private function parseHeader(array $fragments): array
    {
        $line = fn (float $y, float $xMin, float $xMax) => $this->join(array_filter(
            $fragments,
            fn ($f) => abs($f['y'] - $y) <= 1 && $f['x'] >= $xMin && $f['x'] < $xMax
        ));

        $dateY = null;
        foreach ($fragments as $f) {
            if ($f['x'] < 100 && preg_match('#^\d{2}/\d{2}/\d{4}$#', $line($f['y'], 0, 100))) {
                $dateY = $f['y'];
                break;
            }
        }

        $date = $dateY !== null ? $line($dateY, 0, 100) : null;
        $tanggal = null;
        if ($date) {
            [$d, $m, $y] = explode('/', $date);
            $tanggal = checkdate((int) $m, (int) $d, (int) $y) ? sprintf('%04d-%02d-%02d', $y, $m, $d) : null;
        }

        return [
            'tanggal' => $tanggal,
            'revisi' => $dateY !== null ? ($line($dateY, 300, 320) ?: null) : null,
            'shift' => $dateY !== null ? ($line($dateY, 355, 380) ?: null) : null,
            'total_rm' => $dateY !== null ? $this->int($line($dateY, 700, 745)) : null,
            'total_kg' => $dateY !== null ? $this->int($line($dateY, 745, 790)) : null,
        ];
    }

    private function parseRows(array $fragments): array
    {
        $anchors = $this->rowAnchors($fragments);
        if ($anchors === []) {
            return [];
        }

        $bands = array_fill_keys(array_keys($anchors), []);
        foreach ($fragments as $f) {
            $match = null;
            foreach ($anchors as $no => $anchorY) {
                if ($anchorY >= $f['y'] - self::ROW_ABOVE && $anchorY - self::ROW_BELOW <= $f['y']) {
                    if ($match === null || $anchorY < $anchors[$match]) {
                        $match = $no;
                    }
                }
            }
            if ($match !== null && $f['x'] >= 62) {
                $bands[$match][] = $f;
            }
        }

        $rows = [];
        foreach ($bands as $no => $band) {
            $row = $this->parseRow($band, (int) $no);
            if ($row !== null) {
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private function rowAnchors(array $fragments): array
    {
        $byY = [];
        foreach ($fragments as $f) {
            if ($f['x'] < 62) {
                $byY[(string) $f['y']][] = $f;
            }
        }

        $anchors = [];
        foreach ($byY as $y => $items) {
            $text = $this->join($items);
            if (preg_match('/^\d{1,3}$/', $text) && (int) $text > 0 && ! isset($anchors[(int) $text])) {
                $anchors[(int) $text] = (float) $y;
            }
        }

        return $anchors;
    }

    private function parseRow(array $band, int $no): ?array
    {
        $codeFragments = $this->inX($band, 105, 146);
        $mcY = null;
        $topY = null;
        foreach ($this->groupByY($codeFragments) as $y => $items) {
            $text = $this->join($items);
            if (preg_match('/^MC\S+$/i', $text)) {
                $mcY = $y;
            } elseif (preg_match('/^\d+[A-Za-z]?$/', $text)) {
                $topY = $y;
            }
        }

        if ($mcY === null || $topY === null) {
            return null;
        }

        $top = fn (float $min, float $max) => $this->join(array_filter(
            $this->inX($band, $min, $max),
            fn ($f) => abs($f['y'] - $topY) <= 2
        ));
        $mc = fn (float $min, float $max) => $this->join(array_filter(
            $this->inX($band, $min, $max),
            fn ($f) => abs($f['y'] - $mcY) <= 2
        ));
        $any = fn (float $min, float $max) => $this->join($this->inX($band, $min, $max));

        $nameFragments = $this->inX($band, 146, 270);
        $customer = $this->joinLines(array_filter($nameFragments, fn ($f) => $f['y'] > $mcY + 6));
        $bentuk = $this->joinLines(array_filter($nameFragments, fn ($f) => $f['y'] <= $mcY + 6));

        $flutes = $this->inX($band, 328, 350);
        $flute = $this->join(array_filter($flutes, fn ($f) => $f['y'] > $mcY + 9));
        $tipeBox = $this->join(array_filter($flutes, fn ($f) => $f['y'] <= $mcY + 9));

        $layers = [];
        foreach (self::LAYERS as $name => [$from, $to]) {
            $type = '';
            $gram = 0;
            if (preg_match('/^([A-Za-z]+)\s*(\d+)$/', $top($from, $to), $m)) {
                $type = strtoupper($m[1]);
                $gram = (int) $m[2];
            }
            $layers[$name] = [
                'jenis' => $type,
                'gram' => $gram,
                'kebutuhan' => $this->int($mc($from, $to)),
            ];
        }

        $keterangan = trim(preg_replace('/\s+/', ' ', $this->joinLines($this->inX($band, 800, 2000))));

        return [
            'no' => $no,
            'opi_no' => $top(105, 146),
            'mc_kode' => $mc(105, 146),
            'customer' => $customer,
            'bentuk' => $bentuk,
            'flute' => $flute,
            'tipebox' => $tipeBox,
            'sheet_l' => $this->int($any(270, 300)),
            'sheet_p' => $this->int($any(300, 328)),
            'order_qty' => $this->int($mc(350, 380)),
            'out_flx' => $this->int($top(350, 380)),
            'plan_plus' => $this->int($top(380, 415)),
            'plan_min' => $this->int($mc(380, 415)),
            'out_corr' => $this->int($any(415, 436)),
            'lebar_roll' => $this->int($any(436, 472)),
            'trim_waste' => $this->int($any(472, 488)),
            'cop_plus' => $this->int($top(488, 520)),
            'cop_min' => $this->int($mc(488, 520)),
            'layers' => $layers,
            'berat_per_pcs' => $this->decimal($any(692, 712)),
            'rm_order' => $this->int($top(712, 742)),
            'berat_order' => $this->int($top(742, 790)),
            'keterangan' => $keterangan,
        ];
    }

    private function inX(array $fragments, float $min, float $max): array
    {
        return array_filter($fragments, fn ($f) => $f['x'] >= $min && $f['x'] < $max);
    }

    private function groupByY(array $fragments): array
    {
        $groups = [];
        foreach ($fragments as $f) {
            $key = null;
            foreach (array_keys($groups) as $y) {
                if (abs($y - $f['y']) <= 1) {
                    $key = $y;
                    break;
                }
            }
            $groups[$key ?? $f['y']][] = $f;
        }

        return $groups;
    }

    private function join(array $fragments): string
    {
        usort($fragments, fn ($a, $b) => $a['x'] <=> $b['x']);

        return trim(implode('', array_column($fragments, 't')));
    }

    private function joinLines(array $fragments): string
    {
        $groups = $this->groupByY($fragments);
        krsort($groups);

        return trim(implode(' ', array_map(fn ($items) => $this->join($items), $groups)));
    }

    private function int(string $value): int
    {
        $digits = preg_replace('/[^\d]/', '', $value);

        return $digits === '' ? 0 : (int) $digits;
    }

    private function decimal(string $value): float
    {
        $value = str_replace(',', '.', preg_replace('/[^\d,]/', '', $value));

        return is_numeric($value) ? (float) $value : 0.0;
    }
}
