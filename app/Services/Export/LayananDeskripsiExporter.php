<?php

namespace App\Services\Export;

use App\Models\Layanan;
use App\Models\MkbKonteks;
use App\Models\MpnKonteks;
use App\Models\MprKonteks;
use App\Models\MrKonteks;
use App\Services\Export\Contracts\KonteksExcelExporter;
use App\Services\Export\Support\ExcelStyleHelper;
use App\Services\Export\Support\ExportFilenameGenerator;
use App\Services\LayananRingkasanData;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LayananDeskripsiExporter implements KonteksExcelExporter
{
    public function __construct(
        private readonly Layanan $layanan
    ) {
        $this->layanan->loadMissing('creator');
    }

    public static function untuk(Layanan $layanan): self
    {
        return new self($layanan);
    }

    public function filename(): string
    {
        return ExportFilenameGenerator::untukDeskripsiLayanan($this->layanan);
    }

    public function buildSpreadsheet(): Spreadsheet
    {
        $spreadsheet = ExcelStyleHelper::siapkanSpreadsheet(
            new Spreadsheet,
            "Profil & Deskripsi Layanan — {$this->layanan->nama_layanan}"
        );

        // Sheet 1: 1. Profil Layanan
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('1. Profil Layanan');
        $this->bangunSheetProfilLayanan($sheet1);

        // Sheet 2: 2. Ringkasan Modul
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('2. Ringkasan Modul');
        $this->bangunSheetRingkasanModul($sheet2);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Sheet 1: 28 Kolom Atribut Layanan dalam 4 Seksi Terstruktur
     */
    private function bangunSheetProfilLayanan(Worksheet $sheet): void
    {
        $l = $this->layanan;
        $namaDinas = $l->unit_pelaksana ?: ($l->creator?->nama_dinas ?? '-');

        $meta = [
            'Nama Layanan Digital' => $l->nama_layanan ?? '-',
            'Perangkat Daerah / OPD' => $namaDinas,
            'Bidang / Bagian Pengampu' => $l->bidang_bagian ?: '-',
            'Status Operasional' => ucfirst($l->status_layanan ?: '-'),
            'Status Layanan Prioritas' => $l->is_prioritas ? 'Ya (Layanan Prioritas)' : 'Tidak',
            'Tanggal Unduh Dokumen' => now()->format('d/m/Y H:i'),
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'PROFIL & DESKRIPSI LAYANAN DIGITAL SPBE',
            'Inventarisasi Identitas Layanan, Arsitektur Data, Aplikasi Pendukung, dan Dokumen Tata Kelola',
            $meta,
            2
        );

        // Seksi A: Identitas & Cakupan Layanan Digital
        $seksiA = [
            ['Nama Layanan Digital', $l->nama_layanan ?: '-', false],
            ['Unit Pelaksana (Perangkat Daerah)', $namaDinas, false],
            ['Bidang / Bagian Pengampu', $l->bidang_bagian ?: '-', false],
            ['Status Operasional Layanan', ucfirst($l->status_layanan ?: '-'), false],
            ['Layanan Prioritas SPBE', $l->is_prioritas ? 'Ya' : 'Tidak', false],
            ['Deskripsi Layanan', $l->deskripsi_layanan ?: '-', false],
            ['Target Pengguna Layanan', $l->target_pengguna ? ucwords($l->target_pengguna) : '-', false],
            ['Kementerian / Lembaga / Instansi Terkait', $l->kl_terkait ?: '-', false],
            ['Kanal Helpdesk / Pengaduan', $l->helpdesk ?: '-', false],
        ];
        $baris = $this->tulisTabelAtribut($sheet, $baris, 'A. Identitas & Cakupan Layanan Digital', $seksiA);

        // Seksi B: Profil Data & Interoperabilitas
        $seksiB = [
            ['Supplier / Penyedia Data', $l->supplier_data ?: '-', false],
            ['Nama Data Input', $l->nama_data_input ?: '-', false],
            ['Nama Data Output', $l->nama_data_output ?: '-', false],
            ['Sifat Data', $l->sifat_data ? ucfirst($l->sifat_data) : '-', false],
            ['Jenis Data', $l->jenis_data ?: '-', false],
            ['Validitas / Periode Pemutakhiran Data', $l->validitas_data ?: '-', false],
            ['Interoperabilitas / Integrasi Data', $l->interoperabilitas ? 'Ya (Terintegrasi)' : 'Tidak', false],
            ['Tujuan Integrasi', $l->tujuan_integrasi ?: '-', false],
            ['Metode Integrasi', $l->metode_integrasi ?: '-', false],
            ['Tautan Dokumen Integrasi', $l->link_dokumen_integrasi ?: '-', true],
        ];
        $baris = $this->tulisTabelAtribut($sheet, $baris + 1, 'B. Profil Data & Interoperabilitas', $seksiB);

        // Seksi C: Aplikasi & Infrastruktur Pendukung
        $seksiC = [
            ['Nama Aplikasi Pendukung', $l->nama_aplikasi ?: '-', false],
            ['Tipe Aplikasi', $l->tipe_aplikasi ?: '-', false],
            ['Tautan Aplikasi', $l->link_aplikasi ?: '-', true],
            ['Keluaran Aplikasi', $l->keluaran_aplikasi ?: '-', false],
            ['Lokasi / Letak Server', $l->letak_server ?: '-', false],
            ['Tahun Pembuatan Aplikasi', $l->tahun_pembuatan ? (string) $l->tahun_pembuatan : '-', false],
        ];
        $baris = $this->tulisTabelAtribut($sheet, $baris + 1, 'C. Aplikasi & Infrastruktur Pendukung', $seksiC);

        // Seksi D: Dokumen Tata Kelola & Pendukung
        $seksiD = [
            ['Tautan Dokumen Pelaksanaan Anggaran (DPA)', $l->link_dpa ?: '-', true],
            ['Tautan Service Level Agreement (SLA)', $l->link_sla ?: '-', true],
            ['Tautan Standar Operasional Prosedur (SOP)', $l->link_sop ?: '-', true],
        ];
        $this->tulisTabelAtribut($sheet, $baris + 1, 'D. Dokumen Tata Kelola & Pendukung', $seksiD);

        $sheet->getColumnDimension('A')->setWidth(42);
        $sheet->getColumnDimension('B')->setWidth(68);
    }

    /**
     * Helper penulisan seksi pasangan Atribut -> Nilai beserta dukungan hyperlink.
     *
     * @param  array<int, array{0: string, 1: string, 2: bool}>  $barisAtribut
     */
    private function tulisTabelAtribut(Worksheet $sheet, int $baris, string $judulSeksi, array $barisAtribut): int
    {
        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, $judulSeksi, 2);
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, ['Atribut Layanan', 'Nilai / Keterangan']);

        $barisAwal = $baris;
        foreach ($barisAtribut as [$label, $nilai, $isLink]) {
            $sheet->setCellValue("A{$baris}", $label);
            $sheet->getStyle("A{$baris}")->getFont()->setBold(true);
            $sheet->getStyle("A{$baris}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

            if ($isLink && $nilai !== '-') {
                ExcelStyleHelper::setSelHyperlink($sheet, "B{$baris}", $nilai, $nilai);
            } else {
                $sheet->setCellValue("B{$baris}", $nilai);
                $sheet->getStyle("B{$baris}")->getAlignment()
                    ->setVertical(Alignment::VERTICAL_TOP)
                    ->setWrapText(true);
            }

            $baris++;
        }

        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:B".($baris - 1));

        return $baris;
    }

    /**
     * Sheet 2: Ringkasan Pengisian 5 Modul & Daftar Tahun Penilaian
     */
    private function bangunSheetRingkasanModul(Worksheet $sheet): void
    {
        $ringkasan = app(LayananRingkasanData::class)->untuk($this->layanan);
        $namaDinas = $this->layanan->unit_pelaksana ?: ($this->layanan->creator?->nama_dinas ?? '-');

        $meta = [
            'Nama Layanan Digital' => $this->layanan->nama_layanan ?? '-',
            'Perangkat Daerah / OPD' => $namaDinas,
            'Modul Terisi' => "{$ringkasan['jumlah_modul_terisi']} dari {$ringkasan['total_modul']} Modul",
            'Total Item Data Tersimpan' => (string) $ringkasan['total_item'],
        ];

        $headers1 = [
            'No',
            'Kode Modul',
            'Nama Modul Manajemen',
            'Status Modul',
            'Status Pengisian',
            'Total Rekaman',
            'Rincian Komponen Data',
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'RINGKASAN KEPATUHAN & PENGISIAN MODUL LAYANAN SPBE',
            'Rekapitulasi Kelengkapan Dokumen Manajemen Risiko, Pengetahuan, Perubahan, dan Keberlangsungan Bisnis',
            $meta,
            count($headers1)
        );

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'A. Status Kelengkapan 5 Modul Manajemen', count($headers1));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers1);

        $barisAwal1 = $baris;
        $idx = 1;
        foreach ($ringkasan['modul'] as $item) {
            $rincianParts = [];
            foreach ($item['rincian'] as $key => $jumlah) {
                $label = $item['label_rincian'][$key] ?? $key;
                $rincianParts[] = "{$label}: {$jumlah}";
            }

            $nilai = [
                $idx++,
                $item['kode'],
                $item['nama'],
                $item['aktif'] ? 'Aktif' : 'Segera Hadir',
                $item['terisi'] ? 'Sudah Terisi' : 'Belum Terisi',
                $item['total'],
                implode(' | ', $rincianParts),
            ];
            $this->tulisBarisData($sheet, $baris, $nilai, [0, 1, 3, 4, 5]);
            $baris++;
        }
        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal1}:G".($baris - 1));

        // Tabel B: Daftar Dokumen Konteks per Tahun Penilaian
        $baris += 2;
        $headers2 = [
            'No',
            'Kode Modul',
            'Nama Modul',
            'Tahun Penilaian',
            'Penanggung Jawab / Pemilik Konteks',
            'Nama File di Bundel Export',
            'Terakhir Diperbarui',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'B. Daftar Dokumen Tahun Penilaian pada Layanan Ini', count($headers2));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers2);

        $daftarKonteks = $this->kumpulkanDaftarKonteks();

        if (empty($daftarKonteks)) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers2), 'Belum ada dokumen konteks tahun penilaian pada keempat modul untuk layanan ini.');
        } else {
            $barisAwal2 = $baris;
            foreach ($daftarKonteks as $i => $row) {
                $this->tulisBarisData($sheet, $baris, [
                    $i + 1,
                    $row['kode'],
                    $row['nama_modul'],
                    $row['tahun'],
                    $row['pemilik'],
                    $row['nama_file'],
                    $row['updated_at'],
                ], [0, 1, 3, 6]);
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal2}:G".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers1), 12, 55);
    }

    /**
     * Kumpulkan daftar konteks lintas 4 modul untuk tabel ringkasan Sheet 2.
     *
     * @return array<int, array{kode: string, nama_modul: string, tahun: mixed, pemilik: string, nama_file: string, updated_at: string}>
     */
    private function kumpulkanDaftarKonteks(): array
    {
        $hasil = [];
        $layanan = $this->layanan;

        $mrList = MrKonteks::where('layanan_id', $layanan->id)->orderBy('tahun_penilaian')->get();
        foreach ($mrList as $k) {
            $hasil[] = [
                'kode' => 'MR',
                'nama_modul' => 'Manajemen Risiko',
                'tahun' => $k->tahun_penilaian,
                'pemilik' => $k->nama_upr ?: ($k->nama_instansi ?: '-'),
                'nama_file' => '01_'.ExportFilenameGenerator::untukKonteksModul('MR', $layanan, $k->tahun_penilaian, $k->nama_instansi),
                'updated_at' => $k->updated_at ? $k->updated_at->format('d/m/Y H:i') : '-',
            ];
        }

        $mpnList = MpnKonteks::where('layanan_id', $layanan->id)->orderBy('tahun_penilaian')->get();
        foreach ($mpnList as $k) {
            $hasil[] = [
                'kode' => 'MPN',
                'nama_modul' => 'Manajemen Pengetahuan',
                'tahun' => $k->tahun_penilaian,
                'pemilik' => $k->pemilik_proses_bisnis ?: ($k->pengelola_pengetahuan ?: '-'),
                'nama_file' => '02_'.ExportFilenameGenerator::untukKonteksModul('MPN', $layanan, $k->tahun_penilaian),
                'updated_at' => $k->updated_at ? $k->updated_at->format('d/m/Y H:i') : '-',
            ];
        }

        $mprList = MprKonteks::where('layanan_id', $layanan->id)->orderBy('tahun_penilaian')->get();
        foreach ($mprList as $k) {
            $hasil[] = [
                'kode' => 'MPR',
                'nama_modul' => 'Manajemen Perubahan',
                'tahun' => $k->tahun_penilaian,
                'pemilik' => $k->nama_kepala_dinas ?: ($k->nama_ketua_tim ?: '-'),
                'nama_file' => '03_'.ExportFilenameGenerator::untukKonteksModul('MPR', $layanan, $k->tahun_penilaian),
                'updated_at' => $k->updated_at ? $k->updated_at->format('d/m/Y H:i') : '-',
            ];
        }

        $mkbList = MkbKonteks::where('layanan_id', $layanan->id)->orderBy('tahun_penilaian')->get();
        foreach ($mkbList as $k) {
            $hasil[] = [
                'kode' => 'MKB',
                'nama_modul' => 'Manajemen Keberlangsungan Bisnis',
                'tahun' => $k->tahun_penilaian,
                'pemilik' => $k->nama_pemilik_risiko ?: ($k->nama_koordinator ?: '-'),
                'nama_file' => '04_'.ExportFilenameGenerator::untukKonteksModul('MKB', $layanan, $k->tahun_penilaian, $k->nama_instansi),
                'updated_at' => $k->updated_at ? $k->updated_at->format('d/m/Y H:i') : '-',
            ];
        }

        return $hasil;
    }

    /**
     * Tulis satu baris data tabel dan atur perataan tengah pada indeks kolom tertentu.
     *
     * @param  list<scalar|null>  $nilaiKolom
     * @param  list<int>  $indeksCenter
     */
    private function tulisBarisData(Worksheet $sheet, int $baris, array $nilaiKolom, array $indeksCenter = []): void
    {
        foreach ($nilaiKolom as $idx => $nilai) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$baris}", $nilai ?? '-');
            if (in_array($idx, $indeksCenter, true)) {
                $sheet->getStyle("{$col}{$baris}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }
    }
}
