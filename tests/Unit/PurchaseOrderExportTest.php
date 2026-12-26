<?php

namespace Tests\Unit;

use App\Exports\PurchaseOrderExport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class PurchaseOrderExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.fbteknik' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]]);
        DB::purge('fbteknik');
        $db = DB::connection('fbteknik');
        $schema = $db->getSchemaBuilder();
        $schema->create('TOPTK', function (Blueprint $table) {
            $table->string('NoOP');
            $table->string('TglPesan');
            $table->string('NamaSupp');
            $table->string('Periode');
        });
        $schema->create('TDetOPTK', function (Blueprint $table) {
            $table->string('NoOP');
            $table->string('NoOPB')->nullable();
            $table->string('KodeBrg');
            $table->integer('QtyS');
            $table->integer('HargaRp');
        });
        $schema->create('TBarang', function (Blueprint $table) {
            $table->string('KodeBrg');
            $table->string('SatuanS');
        });
        $schema->create('TDetOPBTK', function (Blueprint $table) {
            $table->string('NoBukti');
            $table->string('KodeBrg');
            $table->string('CetakSbg');
        });
        $schema->create('TOPBTK', function (Blueprint $table) {
            $table->string('NoBukti');
            $table->string('TglMasuk');
        });
        $schema->create('TBBMTK', function (Blueprint $table) {
            $table->string('NoBukti');
            $table->string('TglMasuk');
        });
        $schema->create('TDetBBMTK', function (Blueprint $table) {
            $table->string('NoBukti');
            $table->string('NoOP');
            $table->string('KodeBrg');
        });

        $db->table('TOPTK')->insert([
            ['NoOP' => 'PO-1', 'TglPesan' => '2026-11-01', 'NamaSupp' => 'Supplier A', 'Periode' => '11/2026'],
            ['NoOP' => 'PO-2', 'TglPesan' => '2026-12-01', 'NamaSupp' => 'Supplier A', 'Periode' => '12/2026'],
            ['NoOP' => 'PO-3', 'TglPesan' => '2026-11-03', 'NamaSupp' => 'Supplier B', 'Periode' => '11/2026'],
        ]);
        $db->table('TDetOPTK')->insert([
            ['NoOP' => 'PO-1', 'NoOPB' => 'OPB-1', 'KodeBrg' => 'A', 'QtyS' => 1, 'HargaRp' => 100],
            ['NoOP' => 'PO-1', 'NoOPB' => 'OPB-1', 'KodeBrg' => 'B', 'QtyS' => 2, 'HargaRp' => 200],
            ['NoOP' => 'PO-2', 'NoOPB' => 'OPB-1', 'KodeBrg' => 'A', 'QtyS' => 3, 'HargaRp' => 300],
            ['NoOP' => 'PO-3', 'NoOPB' => 'OPB-2', 'KodeBrg' => 'C', 'QtyS' => 4, 'HargaRp' => 400],
        ]);
        $db->table('TBarang')->insert([
            ['KodeBrg' => 'A', 'SatuanS' => 'PCS'],
            ['KodeBrg' => 'B', 'SatuanS' => 'BOX'],
        ]);
        $db->table('TDetOPBTK')->insert([
            ['NoBukti' => 'OPB-1', 'KodeBrg' => 'A', 'CetakSbg' => 'Barang A'],
            ['NoBukti' => 'OPB-1', 'KodeBrg' => 'B', 'CetakSbg' => 'Barang B'],
        ]);
        $db->table('TOPBTK')->insert([
            ['NoBukti' => 'OPB-1', 'TglMasuk' => '2026-10-28'],
            ['NoBukti' => 'OPB-2', 'TglMasuk' => '2026-10-29'],
        ]);
        $db->table('TBBMTK')->insert([
            ['NoBukti' => 'BBM-1', 'TglMasuk' => '2026-11-10'],
            ['NoBukti' => 'BBM-2', 'TglMasuk' => '2026-11-05'],
        ]);
        $db->table('TDetBBMTK')->insert([
            ['NoBukti' => 'BBM-1', 'NoOP' => 'PO-1', 'KodeBrg' => 'A'],
            ['NoBukti' => 'BBM-2', 'NoOP' => 'PO-1', 'KodeBrg' => 'A'],
        ]);
    }

    protected function tearDown(): void
    {
        DB::purge('fbteknik');
        parent::tearDown();
    }

    public function test_export_filters_po_details_and_matches_opb_items(): void
    {
        $rows = (new PurchaseOrderExport('11/2026', 'Supplier A'))->collection();
        $this->assertInstanceOf(Collection::class, $rows);
        $this->assertCount(2, $rows);
        $items = $rows->keyBy('KodeBrg');
        $this->assertSame('Barang A', $items['A']->CetakSbg);
        $this->assertSame('Barang B', $items['B']->CetakSbg);
        $this->assertSame('2026-11-05', $items['A']->TglMasukBBM);
        $this->assertSame('Ada BBM', $items['A']->STATUS_BBM);
        $this->assertSame('Belum BBM', $items['B']->STATUS_BBM);

        $empty = (new PurchaseOrderExport('11/2026', 'tidak ada'))->collection();
        $this->assertInstanceOf(Collection::class, $empty);
        $this->assertTrue($empty->isEmpty());
        $this->assertSame(['PO-2'], (new PurchaseOrderExport('12/2026', 'PO-2'))->collection()->pluck('NoOP')->all());
    }

    public function test_missing_optional_data_does_not_exclude_a_detail(): void
    {
        $export = new PurchaseOrderExport('11/2026', 'PO-3');
        $rows = $export->collection();
        $this->assertCount(1, $rows);
        $this->assertSame('2026-10-29', $rows[0]->TglMasuk);
        $this->assertSame(['2026-10-29', '2026-11-03', 'PO-3', 'Supplier B', '', '', 4, 400, null, 'Belum BBM'], $export->map($rows[0]));
    }

    public function test_export_is_not_limited_to_the_first_page(): void
    {
        $db = DB::connection('fbteknik');
        for ($i = 10; $i < 25; $i++) {
            $db->table('TOPTK')->insert([
                'NoOP' => 'PO-' . $i, 'TglPesan' => '2026-11-10',
                'NamaSupp' => 'Supplier C', 'Periode' => '11/2026',
            ]);
            $db->table('TDetOPTK')->insert([
                'NoOP' => 'PO-' . $i, 'NoOPB' => null, 'KodeBrg' => 'A',
                'QtyS' => 1, 'HargaRp' => 100,
            ]);
        }

        $rows = (new PurchaseOrderExport('11/2026', 'Supplier C'))->collection();
        $this->assertCount(15, $rows);
    }

    public function test_filtered_details_can_be_written_to_excel(): void
    {
        $file = Excel::raw(new PurchaseOrderExport('11/2026', 'PO-3'), ExcelFormat::XLSX);
        $this->assertStringStartsWith("PK\x03\x04", $file);
    }
}
