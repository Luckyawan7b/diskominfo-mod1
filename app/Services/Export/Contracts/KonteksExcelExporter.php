<?php

namespace App\Services\Export\Contracts;

use PhpOffice\PhpSpreadsheet\Spreadsheet;

interface KonteksExcelExporter
{
    /**
     * Bangun objek Spreadsheet lengkap untuk konteks modul terkait.
     */
    public function buildSpreadsheet(): Spreadsheet;

    /**
     * Kembalikan nama file .xlsx hasil export.
     */
    public function filename(): string;
}
