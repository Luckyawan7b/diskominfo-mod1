<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_evaluasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_uji_coba_id')->constrained('mkb_uji_coba')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('kode_referensi_uji', 100);
            $table->text('hasil_uji_ringkasan');
            $table->text('pembelajaran');
            $table->text('kendala_hambatan')->nullable();
            $table->text('rekomendasi_perbaikan');
            $table->string('jenis_perbaikan');
            $table->string('penanggung_jawab');
            $table->string('target_waktu');
            $table->string('status_tindak_lanjut', 50)->default('Direncanakan');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_evaluasi');
    }
};
