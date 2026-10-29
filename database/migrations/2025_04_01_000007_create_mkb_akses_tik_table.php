<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_akses_tik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_konteks_id')->constrained('mkb_konteks')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('sistem_tik');
            $table->string('tipe_akses');
            $table->text('komentar')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_akses_tik');
    }
};
