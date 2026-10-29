<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_analisis_dampak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_konteks_id')->constrained('mkb_konteks')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->text('potensi_insiden');
            $table->string('modul_terkait')->nullable();

            // Target Utama Kelangsungan Bisnis
            $table->string('mtpd', 100)->nullable();
            $table->string('rto', 100)->nullable();
            $table->string('rpo', 100)->nullable();
            $table->text('mbco')->nullable();

            $table->enum('kategori_dampak', [
                'Sangat Tinggi',
                'Tinggi',
                'Menengah',
                'Rendah',
            ])->nullable();
            $table->unsignedSmallInteger('prioritas_pemulihan')->nullable();

            // Ketergantungan (8 Dimensi)
            $table->text('dep_manusia')->nullable();
            $table->text('dep_informasi_data')->nullable();
            $table->text('dep_bangunan_lingkungan')->nullable();
            $table->text('dep_fasilitas_peralatan')->nullable();
            $table->text('dep_sistem_tik')->nullable();
            $table->text('dep_transportasi')->nullable();
            $table->text('dep_pembiayaan_anggaran')->nullable();
            $table->text('dep_mitra_pemasok')->nullable();

            $table->enum('kategori_keberlangsungan', ['BCP', 'DRP', 'Hybrid'])->nullable();

            // Strategi Pemulihan Bertahap
            $table->text('skenario_1')->nullable();
            $table->text('skenario_2')->nullable();
            $table->text('skenario_3')->nullable();

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_analisis_dampak');
    }
};
