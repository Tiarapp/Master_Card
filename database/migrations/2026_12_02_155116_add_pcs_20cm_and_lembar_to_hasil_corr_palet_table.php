<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPcs20cmAndLembarToHasilCorrPaletTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('hasil_corr_palet', function (Blueprint $table) {
            $table->decimal('pcs_20cm', 10, 2)->nullable()->after('tinggi');
            $table->decimal('lembar', 10, 2)->nullable()->after('pcs_20cm');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('hasil_corr_palet', function (Blueprint $table) {
            $table->dropColumn(['pcs_20cm', 'lembar']);
        });
    }
}
