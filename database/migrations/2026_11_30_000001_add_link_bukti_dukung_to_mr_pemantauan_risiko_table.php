<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mr_pemantauan_risiko', function (Blueprint $table) {
            $table->string('link_bukti_dukung', 2048)->nullable()->after('data_dukung_catatan');
        });
    }

    public function down(): void
    {
        Schema::table('mr_pemantauan_risiko', function (Blueprint $table) {
            $table->dropColumn('link_bukti_dukung');
        });
    }
};
