<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_kritikalitas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_konteks_id')
                ->unique('uq_mkb_kritikalitas_konteks')
                ->constrained('mkb_konteks')
                ->cascadeOnDelete();
            $table->string('nama_layanan_tik')->nullable();
            $table->string('instansi')->nullable();
            $table->string('layanan_pendukung')->nullable();

            $table->decimal('skor_dampak_operasional', 6, 2)->default(0);
            $table->decimal('skor_ketergantungan_pengguna', 6, 2)->default(0);
            $table->decimal('skor_solusi_alternatif', 6, 2)->default(0);
            $table->decimal('skor_ketergantungan_sistem', 6, 2)->default(0);
            $table->decimal('total_nilai', 6, 2)->default(0);
            $table->decimal('persentase_nilai', 5, 2)->default(0);
            $table->enum('kesimpulan', ['DRP', 'BCP', 'NON BCP/DRP'])->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_kritikalitas');
    }
};
