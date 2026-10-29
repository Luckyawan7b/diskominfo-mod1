<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_strategi_pemulihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_analisis_dampak_id')
                ->unique('uq_mkb_strat_pemulihan_bia')
                ->constrained('mkb_analisis_dampak')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('jenis_kejadian');
            $table->enum('kategori_pemulihan', ['BCP', 'DRP', 'Hybrid'])->nullable();
            $table->text('metode_pemulihan');
            $table->longText('langkah_pemulihan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_strategi_pemulihan');
    }
};
