<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mrp_masalah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mrp_konteks_id')->constrained('mrp_konteks')->cascadeOnDelete();

            // ─── Formulir 3c: Manajemen Masalah ────────────────────────────────
            $table->string('id_masalah', 50)->unique();
            $table->text('diagnosa_akar_masalah');
            $table->text('deskripsi_akar_masalah');
            $table->enum('prioritas', [
                'Rendah',
                'Sedang',
                'Tinggi',
            ]);
            $table->text('solusi_sementara')->nullable();
            $table->text('solusi_permanen')->nullable();
            $table->date('target_waktu_selesai')->nullable();
            $table->enum('status', [
                'Teridentifikasi',
                'Dalam Analisis / Solusi Sementara',
                'Selesai/Ditutup',
            ])->default('Teridentifikasi');
            $table->boolean('apakah_memerlukan_perubahan')->default(false);
            $table->text('deskripsi_perubahan')->nullable();

            // ─── Audit Trail & Timestamps ──────────────────────────────────────
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mrp_masalah');
    }
};
