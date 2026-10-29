<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_rencana_komunikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_konteks_id')->constrained('mkb_konteks')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->text('informasi_disampaikan');
            $table->string('kategori_komunikasi', 50);
            $table->string('pengirim');
            $table->string('penerima');
            $table->string('media_komunikasi');
            $table->string('waktu_frekuensi');
            $table->string('aktivitas');
            $table->text('tujuan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_rencana_komunikasi');
    }
};
