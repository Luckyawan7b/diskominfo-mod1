<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_tim', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_konteks_id')->constrained('mkb_konteks')->cascadeOnDelete();
            $table->enum('jenis_tim', [
                'tim_mkb',
                'tanggap_insiden',
                'pemulihan_layanan',
                'operasional',
            ]);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('nama');
            $table->string('jabatan_tanggung_jawab');
            $table->text('wewenang');
            $table->text('uraian_tugas')->nullable();
            $table->timestamps();

            $table->index(['mkb_konteks_id', 'jenis_tim'], 'idx_mkb_tim_konteks_jenis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_tim');
    }
};
