<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('hasil_corr_palet', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('corr_detail_id');
            $table->integer('nomor_palet');
            $table->integer('tonase')->nullable();
            $table->integer('lebar')->nullable();
            $table->integer('tinggi')->nullable();
            $table->enum('status', ['Proses', 'Selesai'])->default('Proses');
            $table->text('keterangan')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->foreign('corr_detail_id')->references('id')->on('corr_details')->cascadeOnDelete();
            $table->unique(['corr_detail_id', 'nomor_palet']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('hasil_corr_palet');
    }
};
