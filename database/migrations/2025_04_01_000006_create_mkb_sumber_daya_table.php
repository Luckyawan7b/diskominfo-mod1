<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_sumber_daya', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_konteks_id')->constrained('mkb_konteks')->cascadeOnDelete();
            $table->enum('kategori', [
                'sdm',
                'fasilitas_operasional',
                'tik',
                'eksternal_ti',
            ]);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('nama_sumber_daya');
            $table->string('kuantitas');
            $table->string('sumber_penyedia');
            $table->text('strategi_mitigasi')->nullable();
            $table->timestamps();

            $table->index(['mkb_konteks_id', 'kategori'], 'idx_mkb_sd_konteks_kat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_sumber_daya');
    }
};
