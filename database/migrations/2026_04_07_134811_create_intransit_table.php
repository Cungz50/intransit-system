<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('intransit', function (Blueprint $table) {
            $table->id();
            $table->string('kdcab', 20);
            $table->string('kdtk', 20)->nullable();
            $table->string('nama_toko')->nullable();
            $table->string('nonota', 50)->unique();
            $table->string('jenis_masalah', 50)->nullable();
            $table->date('tgl_kirim')->nullable();
            $table->integer('qty_sj')->default(0);
            $table->bigInteger('nilai_sj')->default(0);
            $table->string('no_btb', 50)->nullable();
            $table->integer('qty_bpb')->default(0);
            $table->bigInteger('nilai_btb')->default(0);
            $table->integer('qty_selisih')->default(0);
            $table->bigInteger('nilai_selisih')->default(0);
            $table->text('nama_item')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('intransit');
    }
};
