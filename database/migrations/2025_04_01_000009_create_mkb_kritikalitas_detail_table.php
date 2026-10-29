<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mkb_kritikalitas_detail', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mkb_kritikalitas_id')
                ->constrained('mkb_kritikalitas')
                ->cascadeOnDelete();
            $table->foreignId('ref_kriteria_bia_id')
                ->constrained('ref_kriteria_bia')
                ->cascadeOnDelete();
            $table->string('pilihan', 100);
            $table->unsignedTinyInteger('skor_pilihan');
            $table->unsignedTinyInteger('bobot');
            $table->decimal('nilai_tertimbang', 5, 2);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['mkb_kritikalitas_id', 'ref_kriteria_bia_id'], 'uq_mkb_krit_det_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mkb_kritikalitas_detail');
    }
};
