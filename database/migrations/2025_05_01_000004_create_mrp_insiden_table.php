<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mrp_insiden', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mrp_konteks_id')->constrained('mrp_konteks')->cascadeOnDelete();
            $table->foreignId('mrp_masalah_id')
                ->nullable()
                ->constrained('mrp_masalah')
                ->nullOnDelete();

            // ─── Formulir 3b: Manajemen Insiden ────────────────────────────────
            $table->string('id_insiden', 50)->unique();
            $table->dateTime('waktu_terdeteksi');
            $table->text('deskripsi_insiden');
            $table->enum('prioritas', [
                'Rendah',
                'Sedang',
                'Tinggi',
            ]);
            $table->text('diagnosa_awal')->nullable();
            $table->string('eskalasi')->nullable();
            $table->text('tindakan')->nullable();
            $table->dateTime('target_waktu_selesai')->nullable();
            $table->enum('status', [
                'Dilaporkan',
                'Dalam Penanganan',
                'Selesai',
            ])->default('Dilaporkan');
            $table->dateTime('waktu_selesai')->nullable();
            $table->string('realisasi_penyelesaian', 100)->nullable();
            $table->boolean('apakah_berulang')->default(false);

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
        Schema::dropIfExists('mrp_insiden');
    }
};
