<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stok_gudang', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bahan')->primary();
            $table->decimal('jumlah_stok', 12, 2)->default(0);
            $table->dateTime('diperbarui_pada');
            $table->timestamps();

            $table->foreign('id_bahan')->references('id_bahan')->on('bahan_baku')->onDelete('cascade');
        });

        Schema::create('mutasi_gudang', function (Blueprint $table) {
            $table->id('id_mutasi');
            $table->unsignedBigInteger('id_bahan');
            $table->unsignedBigInteger('id_cabang')->nullable();
            $table->unsignedBigInteger('id_user');
            $table->enum('jenis', ['masuk', 'distribusi']);
            $table->decimal('jumlah', 12, 2);
            $table->dateTime('waktu');
            $table->timestamps();

            $table->foreign('id_bahan')->references('id_bahan')->on('bahan_baku')->onDelete('cascade');
            $table->foreign('id_cabang')->references('id_cabang')->on('cabang')->onDelete('set null');
            $table->foreign('id_user')->references('id_user')->on('pengguna')->onDelete('cascade');
            $table->index(['id_bahan', 'waktu']);
        });

        $waktu = now();
        $stokAwal = DB::table('bahan_baku')->get(['id_bahan'])->map(fn ($bahan) => [
            'id_bahan' => $bahan->id_bahan,
            'jumlah_stok' => 0,
            'diperbarui_pada' => $waktu,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ])->all();

        if ($stokAwal !== []) {
            DB::table('stok_gudang')->insert($stokAwal);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_gudang');
        Schema::dropIfExists('stok_gudang');
    }
};
