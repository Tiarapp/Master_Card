<?php

namespace Tests\Unit;

use App\Exports\PurchaseOrderExport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PurchaseOrderExportTest extends TestCase
{
    public function test_collection_returns_matching_rows_and_empty_results(): void
    {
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
            $table->string('KodeBrg');
            $table->integer('QtyS');
            $table->integer('HargaRp');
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
        ]);
        $db->table('TDetOPTK')->insert([
            ['NoOP' => 'PO-1', 'KodeBrg' => 'A', 'QtyS' => 1, 'HargaRp' => 100],
            ['NoOP' => 'PO-2', 'KodeBrg' => 'B', 'QtyS' => 2, 'HargaRp' => 200],
        ]);

        $rows = (new PurchaseOrderExport('11/2026', 'Supplier A'))->collection();
        $this->assertInstanceOf(Collection::class, $rows);
        $this->assertSame(['PO-1'], $rows->pluck('NoOP')->all());

        $empty = (new PurchaseOrderExport('11/2026', 'tidak ada'))->collection();
        $this->assertInstanceOf(Collection::class, $empty);
        $this->assertTrue($empty->isEmpty());

        DB::purge('fbteknik');
    }
}
