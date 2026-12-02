<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddStatusToCorrDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('corr_details', function (Blueprint $table) {
            $table->enum('status', ['Pending', 'Proses', 'Selesai'])->default('Pending')->after('keterangan');
            $table->dateTime('waktu_mulai')->nullable()->after('status');
            $table->dateTime('waktu_selesai')->nullable()->after('waktu_mulai');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('corr_details', function (Blueprint $table) {
            $table->dropColumn(['status', 'waktu_mulai', 'waktu_selesai']);
        });
    }
}
