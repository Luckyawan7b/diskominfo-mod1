<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_uji_coba_langkah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_uji_coba_id')->constrained('mkb_uji_coba')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->text('tujuan_langkah');
            $table->string('waktu_target', 100)->nullable();
            $table->string('aktivitas');
            $table->text('aksi_detail');
            $table->string('pic')->nullable();
            $table->text('output_diharapkan');
            $table->string('waktu_aktual', 100)->nullable();
            $table->text('kondisi_aktual')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_uji_coba_langkah');
    }
};
