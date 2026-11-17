<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mrp_kueri', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mrp_konteks_id')->constrained('mrp_konteks')->cascadeOnDelete();
            $table->foreignId('mrp_insiden_id')
                ->nullable()
                ->constrained('mrp_insiden')
                ->nullOnDelete();

            // ─── Bagian 1: Kueri (Pertanyaan, Pelaporan, Masukan, dan Keluhan) ─
            $table->string('id_kueri', 50)->unique();
            $table->dateTime('waktu_masuk');
            $table->string('cakupan_layanan');
            $table->string('id_pengguna', 100);
            $table->string('email')->nullable();
            $table->string('no_hp', 50)->nullable();
            $table->string('kanal_masuk', 100)->default('Website');
            $table->string('judul');
            $table->enum('jenis', [
                'Pertanyaan',
                'Keluhan',
                'Pelaporan',
                'Masukan',
            ]);
            $table->text('deskripsi');
            $table->string('bukti_tambahan')->nullable();
            $table->string('url_bukti', 500)->nullable();
            $table->enum('urgensi', [
                'Rendah',
                'Sedang',
                'Tinggi',
            ])->nullable();
            $table->enum('status', [
                'Diajukan',
                'Diterima',
                'Diproses',
                'Dikembalikan',
                'Ditolak',
                'Selesai',
                'Ditutup',
            ])->default('Diajukan');

            // ─── Bagian 2: Tanggapan Kueri ─────────────────────────────────────
            $table->string('pic')->nullable();
            $table->text('respon')->nullable();
            $table->dateTime('waktu_update')->nullable();
            $table->dateTime('waktu_selesai')->nullable();
            $table->string('realisasi_penyelesaian', 100)->nullable();
            $table->boolean('apakah_insiden')->default(false);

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
        Schema::dropIfExists('mrp_kueri');
    }
};
