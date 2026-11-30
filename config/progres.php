<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas Waktu (Tenggat) Pengisian Modul Tahunan
    |--------------------------------------------------------------------------
    |
    | Tenggat default adalah 31 Desember pada tahun penilaian berjalan.
    | Fase urgensi notifikasi:
    | - Jan s/d (fase_peringatan_bulan - 1) : Info
    | - fase_peringatan_bulan s/d (fase_mendesak_bulan - 1) : Peringatan
    | - fase_mendesak_bulan ke atas atau lewat tenggat : Mendesak
    |
    */
    'tenggat_bulan' => (int) env('PROGRES_TENGGAT_BULAN', 12),
    'tenggat_hari' => (int) env('PROGRES_TENGGAT_HARI', 31),
    'fase_peringatan_bulan' => (int) env('PROGRES_FASE_PERINGATAN_BULAN', 10),
    'fase_mendesak_bulan' => (int) env('PROGRES_FASE_MENDESAK_BULAN', 12),
];
