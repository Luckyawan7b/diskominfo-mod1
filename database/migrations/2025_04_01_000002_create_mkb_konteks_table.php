<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_konteks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('layanan_id')->constrained('layanans')->cascadeOnDelete();
            $table->foreignId('mr_layanan_digital_id')
                ->nullable()
                ->constrained('mr_layanan_digital')
                ->nullOnDelete();
            $table->smallInteger('tahun_penilaian');

            // Formulir 1. Penetapan Ruang Lingkup (13 baris aktif)
            $table->string('nama_instansi');
            $table->string('id_layanan_prioritas', 100)->nullable();
            $table->string('nama_layanan_prioritas')->nullable();
            $table->text('deskripsi_layanan')->nullable();
            $table->text('ruang_lingkup_layanan')->nullable();
            $table->enum('jenis_layanan', [
                'Publik',
                'Administrasi Pemerintahan',
                'Pendukung',
            ])->nullable();
            $table->enum('kategori_layanan', [
                'Sangat Kritis',
                'Kritis',
                'Menengah',
                'Rendah',
                'Tidak Kritis',
            ])->nullable();
            $table->enum('pengguna_utama', [
                'Masyarakat Umum',
                'Internal Pemda / OPD Lain',
                'Internal OPD',
                'Eksternal / KLDI Lain',
            ])->nullable();
            $table->string('jumlah_pengguna')->nullable();
            $table->text('target_ola')->nullable();
            $table->enum('keterkaitan_ekosistem_pemdi', ['Ya', 'Tidak'])->nullable();
            $table->string('ekosistem_pemdi')->nullable();
            $table->text('deskripsi_ekosistem_pemdi')->nullable();

            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['layanan_id', 'tahun_penilaian'], 'uq_mkb_konteks_lay_tahun');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_konteks');
    }
};
