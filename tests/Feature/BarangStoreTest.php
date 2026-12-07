<?php

namespace Tests\Feature;

use App\Http\Controllers\BarangController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BarangStoreTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.firebird2' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('firebird2');

        Schema::connection('firebird2')->create('TBarangConv', function (Blueprint $table) {
            foreach (['KodeBrg', 'NamaBrg', 'Eceran', 'Tujuan', 'JenisProd', 'Merk', 'Design', 'WeightSheet', 'Packing', 'WeightValue', 'Warna', 'Satuan', 'CustNick'] as $name) {
                $table->string($name);
            }
            foreach (['IsiPerKarton', 'BeratStandart', 'HargaJualRp', 'HargaJualUSD', 'BeratCRT'] as $name) {
                $table->double($name)->nullable();
            }
        });
        Schema::connection('firebird2')->create('TPersediaan', function (Blueprint $table) {
            $table->string('KodeBrg');
            $table->string('Periode');
            foreach (['SaldoAwalCrt', 'SaldoAwalKg', 'SaldoAkhirCrt', 'SaldoAkhirKg'] as $name) {
                $table->integer($name);
            }
        });
    }

    public function test_store_converts_numeric_bindings_and_preserves_null_prices(): void
    {
        $connection = DB::connection('firebird2');
        $connection->enableQueryLog();

        app(BarangController::class)->store(new Request([
            'kodeBarang' => 'LDE.01.01.S25.64351.002',
            'namaBarang' => 'Box Porcelain',
            'ecer' => 'E', 'tujuan' => 'L', 'tipebox' => 'D',
            'flute' => '01', 'design' => '01', 'weight' => 'S',
            'koli' => '25', 'mcnumb' => '6435', 'rev' => '1',
            'satuan' => 'PCS', 'isi' => '1', 'berat' => '0.3',
            'hargajual' => '0', 'hargausd' => null, 'beratcrt' => '0.3',
            'golongan' => '002',
        ]));

        $insert = collect($connection->getQueryLog())->first(function ($query) {
            return strpos($query['query'], 'INSERT INTO "TBarangConv"') === 0;
        });
        $this->assertNotNull($insert);
        $this->assertSame(5, substr_count($insert['query'], "CAST(NULLIF(CAST(? AS VARCHAR(100)), '') AS DOUBLE PRECISION)"));
        $this->assertSame(['1', '0.3', '0', null, '0.3'], array_slice($insert['bindings'], 12, 5));

        $item = $connection->table('TBarangConv')->first();
        $this->assertSame('BOX PORCELAIN', $item->NamaBrg);
        $this->assertEquals(1, $item->IsiPerKarton);
        $this->assertEquals(0.3, $item->BeratStandart);
        $this->assertEquals(0, $item->HargaJualRp);
        $this->assertNull($item->HargaJualUSD);
        $this->assertEquals(0.3, $item->BeratCRT);
        $balance = $connection->table('TPersediaan')->first();
        $this->assertSame($item->KodeBrg, $balance->KodeBrg);
        $this->assertSame(0, $balance->SaldoAkhirKg);
    }
}
