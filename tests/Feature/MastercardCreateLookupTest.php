<?php

namespace Tests\Feature;

use App\Http\Controllers\MastercardController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MastercardCreateLookupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.connections.lookup_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'database.connections.firebird' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'database.default' => 'lookup_test',
        ]);
        DB::setDefaultConnection('lookup_test');
        DB::purge('firebird');

        Schema::connection('firebird')->create('TCustomer', function (Blueprint $table) {
            foreach (['Kode', 'Nama', 'AlamatKantor', 'TelpKantor', 'FaxKantor', 'AlamatKirim'] as $column) {
                $table->string($column)->nullable();
            }
        });
        DB::connection('firebird')->table('TCustomer')->insert([
            ['Kode' => 'C1', 'Nama' => 'Alpha', 'AlamatKantor' => 'Office', 'TelpKantor' => '123', 'FaxKantor' => null, 'AlamatKirim' => 'Jakarta'],
            ['Kode' => 'C2', 'Nama' => 'Beta', 'AlamatKantor' => 'Office', 'TelpKantor' => '456', 'FaxKantor' => null, 'AlamatKirim' => 'Bandung'],
            ['Kode' => 'C3', 'Nama' => 'Gamma', 'AlamatKantor' => 'Office', 'TelpKantor' => '789', 'FaxKantor' => null, 'AlamatKirim' => 'Jakarta'],
        ]);

        Schema::create('jenis_gram', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->integer('gramKertas');
        });
        Schema::create('substance', function (Blueprint $table) {
            $table->integer('id')->primary();
            $table->string('kode');
            $table->string('namaMc');
            $table->string('namaLog');
            foreach (['jenisGramLinerAtas_id', 'jenisGramFlute1_id', 'jenisGramLinerTengah_id', 'jenisGramFlute2_id', 'jenisGramLinerBawah_id'] as $column) {
                $table->integer($column)->nullable();
            }
        });
        DB::table('jenis_gram')->insert([['id' => 1, 'gramKertas' => 125], ['id' => 2, 'gramKertas' => 150]]);
        DB::table('substance')->insert([
            ['id' => 1, 'kode' => 'S1', 'namaMc' => 'Kraft', 'namaLog' => 'A', 'jenisGramLinerAtas_id' => 1, 'jenisGramFlute1_id' => 2],
            ['id' => 2, 'kode' => 'S2', 'namaMc' => 'Medium', 'namaLog' => 'B', 'jenisGramLinerAtas_id' => 2, 'jenisGramFlute1_id' => null],
        ]);
    }

    public function test_create_only_queries_the_joint_table(): void
    {
        Schema::create('joint', function (Blueprint $table) {
            $table->string('nama');
        });
        DB::table('joint')->insert(['nama' => 'Glue']);
        DB::enableQueryLog();
        DB::connection('firebird')->enableQueryLog();

        $view = app(MastercardController::class)->create();

        $this->assertSame('admin.mastercard.create', $view->name());
        $this->assertSame('Glue', $view->getData()['joint'][0]->nama);
        $this->assertCount(1, DB::getQueryLog());
        $this->assertCount(0, DB::connection('firebird')->getQueryLog());
    }

    public function test_customer_lookup_filters_orders_and_pages(): void
    {
        $controller = app(MastercardController::class);
        $response = $controller->createCustomers(new Request([
            'draw' => 3, 'start' => 1, 'length' => 1,
            'search' => ['value' => 'jakarta'],
            'order' => [['column' => 1, 'dir' => 'desc']],
        ]))->getData(true);

        $this->assertSame(3, $response['draw']);
        $this->assertSame(3, $response['recordsTotal']);
        $this->assertSame(2, $response['recordsFiltered']);
        $this->assertCount(1, $response['data']);
        $this->assertSame('Alpha', $response['data'][0]['Nama']);
        $this->assertSame('123', $response['data'][0]['TelpKantor']);

        $noMatch = $controller->createCustomers(new Request([
            'search' => ['value' => '%_'],
        ]))->getData(true);
        $this->assertSame(0, $noMatch['recordsFiltered']);
    }

    public function test_substance_lookup_returns_gram_values_and_handles_missing_joins(): void
    {
        $controller = app(MastercardController::class);
        $response = $controller->createSubstances(new Request([
            'search' => ['value' => '125'], 'length' => 10,
        ]))->getData(true);

        $this->assertSame(2, $response['recordsTotal']);
        $this->assertSame(1, $response['recordsFiltered']);
        $this->assertSame(1, $response['data'][0]['id']);
        $this->assertSame(125, $response['data'][0]['linerAtas']);
        $this->assertSame(150, $response['data'][0]['bf']);
        $this->assertNull($response['data'][0]['linerTengah']);

        $all = $controller->createSubstances(new Request([
            'order' => [['column' => 999, 'dir' => 'invalid']], 'length' => 1000,
        ]))->getData(true);
        $this->assertCount(2, $all['data']);
        $this->assertSame(1, $all['data'][0]['id']);
    }

    public function test_lookup_routes_return_datatables_json(): void
    {
        $this->withoutMiddleware();

        $this->getJson(route('mastercard.create.customers', ['draw' => 4, 'length' => 1]))
            ->assertOk()->assertJsonPath('draw', 4)->assertJsonPath('data.0.Nama', 'Alpha');
        $this->getJson(route('mastercard.create.substances', ['draw' => 5, 'length' => 1]))
            ->assertOk()->assertJsonPath('draw', 5)->assertJsonPath('data.0.linerAtas', 125);
    }
}
