<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ref_kriteria_bia', function (Blueprint $table) {
            $table->id();
            $table->enum('kategori', [
                'dampak_operasional',
                'ketergantungan_pengguna',
                'solusi_alternatif',
                'ketergantungan_sistem',
            ]);
            $table->unsignedTinyInteger('no_urut');
            $table->unsignedTinyInteger('urutan_global')->unique('uq_ref_kriteria_bia_urut');
            $table->text('kriteria');
            $table->unsignedTinyInteger('bobot');
            $table->json('opsi_pilihan');
            $table->timestamps();

            $table->unique(['kategori', 'no_urut'], 'uq_ref_kriteria_bia_kat_no');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ref_kriteria_bia');
    }
};
