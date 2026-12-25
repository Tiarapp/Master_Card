<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\FinishGoodController;
use HarryGulliford\Firebird\Query\Grammars\FirebirdGrammar;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Http\JsonResponse;
use Mockery;
use PDO;
use Tests\TestCase;

class FinishGoodControllerTest extends TestCase
{
    public function test_latest_inventory_search_and_pagination(): void
    {
        $responses = Mockery::mock(ResponseFactory::class);
        $responses->shouldReceive('json')->andReturnUsing(function ($data, $status = 200) {
            return new JsonResponse($data, $status);
        });
        $this->app->instance(ResponseFactory::class, $responses);

        DB::extend('finish_good_test', function ($config) {
            $connection = new class(new PDO('sqlite::memory:'), '', '', $config) extends SQLiteConnection {
                public function select($query, $bindings = [], $useReadPdo = true)
                {
                    if ($this->pretending()) {
                        return parent::select($query, $bindings, $useReadPdo);
                    }

                    $query = str_replace(
                        ['SUBSTRING("P2"."Periode" FROM 4 FOR 4)', 'SUBSTRING("P2"."Periode" FROM 1 FOR 2)'],
                        ['SUBSTR("P2"."Periode", 4, 4)', 'SUBSTR("P2"."Periode", 1, 2)'],
                        $query
                    );
                    if (strpos($query, ' CONTAINING ?') !== false) {
                        $query = str_replace(' CONTAINING ?', ' LIKE ?', $query);
                        $bindings = array_map(fn ($value) => '%' . $value . '%', $bindings);
                    }

                    return parent::select($query, $bindings, $useReadPdo);
                }
            };
            $connection->setQueryGrammar(new class extends SQLiteGrammar {
                public function getOperators()
                {
                    return array_merge(parent::getOperators(), ['containing']);
                }
            });

            return $connection;
        });
        config(['database.connections.firebird2' => ['driver' => 'finish_good_test']]);
        DB::purge('firebird2');
        $db = DB::connection('firebird2');
        $schema = $db->getSchemaBuilder();
        $schema->create('TBarangConv', function (Blueprint $table) {
            $table->string('KodeBrg');
            $table->string('NamaBrg');
            $table->integer('BeratStandart');
        });
        $schema->create('PERSEDIAAN', function (Blueprint $table) {
            $table->string('RDB$DB_KEY');
            $table->string('KodeBrg');
            $table->integer('NoUrut');
            $table->string('Periode');
            $table->integer('SaldoAwalCrt');
            $table->integer('SaldoAkhirCrt');
            $table->integer('SaldoAkhirKg');
        });
        $db->table('TBarangConv')->insert([
            ['KodeBrg' => 'A', 'NamaBrg' => 'Box A', 'BeratStandart' => 1],
            ['KodeBrg' => 'B', 'NamaBrg' => 'Box B', 'BeratStandart' => 2],
            ['KodeBrg' => 'C', 'NamaBrg' => 'Other', 'BeratStandart' => 3],
        ]);
        foreach ([
            ['old', 'A', 9, '12/2025', 9],
            ['earlier', 'A', 1, '01/2026', 1],
            ['latest', 'A', 2, '01/2026', 2],
            ['b', 'B', 1, '11/2026', 3],
        ] as [$key, $code, $sequence, $period, $balance]) {
            $db->table('PERSEDIAAN')->insert([
                'RDB$DB_KEY' => $key, 'KodeBrg' => $code, 'NoUrut' => $sequence,
                'Periode' => $period, 'SaldoAwalCrt' => 0,
                'SaldoAkhirCrt' => $balance, 'SaldoAkhirKg' => $balance,
            ]);
        }

        $controller = new FinishGoodController();
        $result = $controller->get_finish_goods(new Request(['search' => 'box', 'per_page' => 1]))
            ->getData(true);
        $this->assertArrayHasKey('data', $result, json_encode($result));
        $this->assertSame(2, $result['data']['total']);
        $this->assertSame('A', $result['data']['data'][0]['KodeBrg']);
        $this->assertSame('01/2026', $result['data']['data'][0]['Periode']);
        $this->assertSame(2, $result['data']['data'][0]['SaldoAkhirCrt']);

        $result = $controller->get_finish_goods(new Request(['search' => 'Other']))
            ->getData(true);
        $this->assertSame(1, $result['data']['total']);
        $this->assertNull($result['data']['data'][0]['Periode']);

        $db->setQueryGrammar(new FirebirdGrammar());
        $queries = $db->pretend(function () use ($controller) {
            $controller->get_finish_goods(new Request(['search' => 'box']));
        });
        $sql = $queries[0]['query'];
        $this->assertStringContainsString('select first 1 "P2".RDB$DB_KEY', $sql);
        $this->assertStringContainsString('SUBSTRING("P2"."Periode" FROM 4 FOR 4)', $sql);
        $this->assertStringContainsString('"B"."KodeBrg" CONTAINING ?', $sql);
        $this->assertStringNotContainsString('ROW_NUMBER()', $sql);
        $this->assertSame(['box', 'box'], $queries[0]['bindings']);
        DB::purge('firebird2');
    }
}
