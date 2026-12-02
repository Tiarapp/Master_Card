<?php

namespace Tests\Unit;

use App\Services\CorrPlanPdfParser;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class CorrPlanPdfParserTest extends TestCase
{
    private function f(float $x, float $y, string $t): array
    {
        return ['x' => $x, 'y' => $y, 't' => $t];
    }

    private function header(): array
    {
        $fragments = [];
        foreach (str_split('02/12/2026') as $i => $char) {
            $fragments[] = $this->f(44.4 + $i * 3, 777.5, $char);
        }

        return array_merge($fragments, [
            $this->f(311.7, 777.8, '1'),
            $this->f(363.5, 777.5, '1-3'),
            $this->f(718.3, 777.8, '148.593'),
            $this->f(748.3, 777.8, '114.719'),
        ]);
    }

    private function row(int $no, float $topY, float $mcY, string $order, string $opi, string $mc): array
    {
        return [
            $this->f(51, $mcY, '0'), $this->f(56, $mcY, (string) $no),
            $this->f(110, $topY, substr($opi, 0, 3)), $this->f(124, $topY, substr($opi, 3)),
            $this->f(111, $mcY, 'M'), $this->f(118, $mcY, substr($mc, 1)),
            $this->f(148, $topY + 1, 'PT. MANOHARA ASRI'),
            $this->f(148, $mcY, 'BOX MAYASI'),
            $this->f(274, $topY - 11, '409'), $this->f(303, $topY - 11, '1.679'),
            $this->f(333, $topY - 2, 'B'), $this->f(340, $topY - 2, 'F'),
            $this->f(335, $mcY, 'B1'),
            $this->f(355, $mcY, $order), $this->f(365, $topY, '1'),
            $this->f(387, $topY, '6.060'), $this->f(387, $mcY, '6.000'),
            $this->f(422, $topY - 11, '5'),
            $this->f(438, $topY - 11, '2'), $this->f(444, $topY - 11, '.1'), $this->f(453, $topY - 11, '0'), $this->f(459, $topY - 11, '0'),
            $this->f(475, $topY - 11, '55'),
            $this->f(495, $topY, '1.212'), $this->f(495, $mcY, '1.200'),
            $this->f(524, $topY, 'TL'), $this->f(548, $topY, '200'), $this->f(536, $mcY, '855'),
            $this->f(562, $topY, 'M'), $this->f(568, $topY, 'F'), $this->f(584, $topY, '150'), $this->f(573, $mcY, '872'),
            $this->f(610, $mcY, '0'), $this->f(641, $mcY, '0'),
            $this->f(659, $topY, 'K'), $this->f(678, $topY, '200'), $this->f(668, $mcY, '855'),
            $this->f(698, $topY - 8, '0,41'),
            $this->f(718, $topY, '2.035'), $this->f(748, $topY, '2.485'),
            $this->f(820, $topY - 9, 'SPM'), $this->f(831, $topY - 9, '-SPM'),
        ];
    }

    public function test_maps_columns_by_position(): void
    {
        $result = (new CorrPlanPdfParser())->parsePages([
            array_merge($this->header(), $this->row(1, 724, 702, '20.000', '12099F', 'MC3723'), $this->row(2, 683, 661, '6.000', '12177F', 'MC6145-R1')),
        ]);

        $this->assertSame('2026-12-02', $result['tanggal']);
        $this->assertSame('1-3', $result['shift']);
        $this->assertSame(148593, $result['total_rm']);
        $this->assertCount(2, $result['rows']);

        $row = $result['rows'][0];
        $this->assertSame(['12099F', 'MC3723'], [$row['opi_no'], $row['mc_kode']]);
        $this->assertSame('PT. MANOHARA ASRI', $row['customer']);
        $this->assertSame('BOX MAYASI', $row['bentuk']);
        $this->assertSame(['BF', 'B1'], [$row['flute'], $row['tipebox']]);
        $this->assertSame([409, 1679], [$row['sheet_l'], $row['sheet_p']]);
        $this->assertSame([20000, 1, 6060, 6000], [$row['order_qty'], $row['out_flx'], $row['plan_plus'], $row['plan_min']]);
        $this->assertSame([5, 2100, 55, 1212, 1200], [$row['out_corr'], $row['lebar_roll'], $row['trim_waste'], $row['cop_plus'], $row['cop_min']]);
        $this->assertSame(['jenis' => 'TL', 'gram' => 200, 'kebutuhan' => 855], $row['layers']['atas']);
        $this->assertSame(['jenis' => 'MF', 'gram' => 150, 'kebutuhan' => 872], $row['layers']['flute1']);
        $this->assertSame(['jenis' => '', 'gram' => 0, 'kebutuhan' => 0], $row['layers']['tengah']);
        $this->assertSame('K', $row['layers']['bawah']['jenis']);
        $this->assertSame(0.41, $row['berat_per_pcs']);
        $this->assertSame([2035, 2485], [$row['rm_order'], $row['berat_order']]);
        $this->assertSame('SPM-SPM', $row['keterangan']);

        $this->assertSame('MC6145-R1', $result['rows'][1]['mc_kode']);
        $this->assertSame(6000, $result['rows'][1]['order_qty']);
    }

    public function test_rejects_pdf_without_plan_rows(): void
    {
        $this->expectException(RuntimeException::class);

        (new CorrPlanPdfParser())->parsePages([$this->header()]);
    }
}
