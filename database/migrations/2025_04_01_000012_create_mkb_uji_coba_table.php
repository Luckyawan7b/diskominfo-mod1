<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_uji_coba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_konteks_id')->constrained('mkb_konteks')->cascadeOnDelete();
            $table->foreignId('mkb_strategi_pemulihan_id')
                ->nullable()
                ->constrained('mkb_strategi_pemulihan')
                ->nullOnDelete();
            $table->string('kode_referensi', 100);
            $table->string('judul_skenario');
            $table->text('daftar_insiden');
            $table->string('jenis_kejadian')->nullable();
            $table->text('tujuan_uji')->nullable();
            $table->string('jenis_uji')->nullable();
            $table->date('tanggal_uji')->nullable();
            $table->string('target_rto', 100)->nullable();
            $table->text('kriteria_keberhasilan')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['mkb_konteks_id', 'kode_referensi'], 'idx_mkb_uji_coba_kode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_uji_coba');
    }
};
