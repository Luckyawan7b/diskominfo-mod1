<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mrp_permintaan_layanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mrp_konteks_id')->constrained('mrp_konteks')->cascadeOnDelete();

            // ─── Bagian 1: Permintaan Layanan (Pengajuan) ──────────────────────
            $table->string('id_request', 50)->unique();
            $table->string('id_pengguna', 100);
            $table->dateTime('waktu_masuk');
            $table->string('cakupan_layanan');
            $table->string('email')->nullable();
            $table->string('no_hp', 50)->nullable();
            $table->string('kanal_masuk', 100)->default('Website');
            $table->string('url_persyaratan', 500)->nullable();

            // ─── Bagian 2: Tanggapan Permintaan ────────────────────────────────
            $table->enum('status', [
                'Diajukan',
                'Diterima',
                'Diproses',
                'Dikembalikan',
                'Ditolak',
                'Selesai',
                'Ditutup',
            ])->default('Diajukan');
            $table->string('pic')->nullable();
            $table->enum('urgensi', [
                'Rendah',
                'Sedang',
                'Tinggi',
            ])->nullable();
            $table->text('tindakan')->nullable();
            $table->dateTime('waktu_update')->nullable();
            $table->text('catatan')->nullable();

            // ─── Bagian 3: Evaluasi (Waktu Respon & Waktu Penyelesaian) ────────
            $table->string('sla_respon', 100)->nullable();
            $table->string('realisasi_respon', 100)->nullable();
            $table->enum('pencapaian_respon', [
                'Tercapai',
                'Belum Tercapai',
            ])->nullable();

            $table->string('sla_penyelesaian', 100)->nullable();
            $table->string('realisasi_penyelesaian', 100)->nullable();
            $table->enum('pencapaian_penyelesaian', [
                'Tercapai',
                'Belum Tercapai',
            ])->nullable();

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
        Schema::dropIfExists('mrp_permintaan_layanan');
    }
};
