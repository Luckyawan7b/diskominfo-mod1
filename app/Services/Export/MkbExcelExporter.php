<?php

namespace App\Services\Export;

use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use App\Models\MkbSumberDaya;
use App\Models\MkbTim;
use App\Models\RefKriteriaBia;
use App\Services\Export\Contracts\KonteksExcelExporter;
use App\Services\Export\Support\ExcelStyleHelper;
use App\Services\Export\Support\ExportFilenameGenerator;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MkbExcelExporter implements KonteksExcelExporter
{
    private MkbKonteks $konteks;

    /** @var Collection<int, MkbKonteks> */
    private Collection $siblingKonteks;

    public function __construct(MkbKonteks $konteks)
    {
        $relations = [
            'layanan.creator',
            'tim',
            'rencanaKomunikasi',
            'kontak',
            'sumberDaya',
            'aksesTik',
            'kritikalitas.details.kriteriaBia',
            'analisisDampak.strategiPemulihan',
            'ujiCoba.strategiPemulihan',
            'ujiCoba.langkah',
            'ujiCoba.evaluasi',
        ];

        $this->konteks = $konteks->load($relations);

        $this->siblingKonteks = $this->konteks->layanan_id
            ? MkbKonteks::with($relations)
                ->where('layanan_id', $this->konteks->layanan_id)
                ->where('id', '!=', $this->konteks->id)
                ->orderByDesc('tahun_penilaian')
                ->get()
            : collect();
    }

    private function resolveField(string $field): mixed
    {
        if (filled($this->konteks->{$field})) {
            return $this->konteks->{$field};
        }

        foreach ($this->siblingKonteks as $sibling) {
            if (filled($sibling->{$field})) {
                return $sibling->{$field};
            }
        }

        return null;
    }

    private function resolveCollection(string $relation): Collection
    {
        $items = $this->konteks->{$relation};
        if ($items instanceof Collection && $items->isNotEmpty()) {
            return $items;
        }

        foreach ($this->siblingKonteks as $sibling) {
            $sibItems = $sibling->{$relation};
            if ($sibItems instanceof Collection && $sibItems->isNotEmpty()) {
                return $sibItems;
            }
        }

        return collect();
    }

    public function filename(): string
    {
        return ExportFilenameGenerator::untukKonteksModul(
            'MKB',
            $this->konteks->layanan,
            $this->konteks->tahun_penilaian,
            $this->konteks->nama_instansi
        );
    }

    public function buildSpreadsheet(): Spreadsheet
    {
        $instansi = $this->konteks->nama_instansi ?: ($this->konteks->layanan?->creator?->nama_dinas ?: 'Perangkat Daerah');
        $spreadsheet = ExcelStyleHelper::siapkanSpreadsheet(
            new Spreadsheet,
            "Kertas Kerja Manajemen Keberlangsungan Bisnis (BCP/DRP) — {$instansi} ({$this->konteks->tahun_penilaian})"
        );

        // Sheet 1: Form 1-5 Konteks & Tim
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle(ExcelStyleHelper::bersihkanJudulSheet('1. Form 1-5 Konteks & Tim'));
        $this->bangunSheetForm1Sampai5($sheet1);

        // Sheet 2: Form 6-7 Kom & Kontak
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle(ExcelStyleHelper::bersihkanJudulSheet('2. Form 6-7 Kom & Kontak'));
        $this->bangunSheetForm6Dan7($sheet2);

        // Sheet 3: Form 8 Sumber Daya & TIK
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle(ExcelStyleHelper::bersihkanJudulSheet('3. Form 8 Sumber Daya & TIK'));
        $this->bangunSheetForm8SumberDayaDanTik($sheet3);

        // Sheet 4: Form 9 Kritikalitas BIA 1.0
        $sheet4 = $spreadsheet->createSheet();
        $sheet4->setTitle(ExcelStyleHelper::bersihkanJudulSheet('4. Form 9 Kritikalitas BIA 1.0'));
        $this->bangunSheetForm9KritikalitasBia($sheet4);

        // Sheet 5: Form 10-11 BIA & Strategi
        $sheet5 = $spreadsheet->createSheet();
        $sheet5->setTitle(ExcelStyleHelper::bersihkanJudulSheet('5. Form 10-11 BIA & Strategi'));
        $this->bangunSheetForm10Dan11($sheet5);

        // Sheet 6: Form 12-13 Uji & Evaluasi
        $sheet6 = $spreadsheet->createSheet();
        $sheet6->setTitle(ExcelStyleHelper::bersihkanJudulSheet('6. Form 12-13 Uji & Evaluasi'));
        $this->bangunSheetForm12Dan13($sheet6);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Sheet 1: Formulir 1 (Penetapan Konteks) & Formulir 2–5 (Struktur Tim MKB)
     */
    private function bangunSheetForm1Sampai5(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 4: MANAJEMEN KEBERLANGSUNGAN BISNIS (MKB — BCP/DRP)',
            'Formulir 1: Penetapan Ruang Lingkup & Konteks MKB serta Formulir 2–5: Struktur Tim Pelaksana',
            [
                'Nama Instansi / Perangkat Daerah' => $this->resolveField('nama_instansi') ?: ($this->konteks->layanan?->creator?->nama_dinas ?: '-'),
                'Tahun Penilaian' => $this->konteks->tahun_penilaian,
                'ID Layanan Prioritas' => $this->resolveField('id_layanan_prioritas') ?: '-',
                'Nama Layanan Prioritas' => $this->resolveField('nama_layanan_prioritas') ?: ($this->konteks->layanan?->nama_layanan ?: '-'),
                'Deskripsi Layanan' => $this->resolveField('deskripsi_layanan') ?: ($this->konteks->layanan?->deskripsi_layanan ?: '-'),
                'Ruang Lingkup Layanan' => $this->resolveField('ruang_lingkup_layanan') ?: '-',
                'Jenis Layanan' => $this->resolveField('jenis_layanan') ?: '-',
                'Kategori Kekritisan Layanan' => $this->resolveField('kategori_layanan') ?: '-',
                'Pengguna Utama Layanan' => $this->resolveField('pengguna_utama') ?: '-',
                'Estimasi Jumlah Pengguna' => $this->resolveField('jumlah_pengguna') ?: '-',
                'Target OLA / SLA' => $this->resolveField('target_ola') ?: '-',
                'Keterkaitan Ekosistem PemDi' => $this->resolveField('keterkaitan_ekosistem_pemdi') ?: '-',
                'Nama Ekosistem PemDi' => $this->resolveField('ekosistem_pemdi') ?: '-',
                'Deskripsi Keterkaitan Ekosistem' => $this->resolveField('deskripsi_ekosistem_pemdi') ?: ($this->konteks->layanan?->tujuan_integrasi ?: '-'),
            ],
            6
        );

        $headersTim = [
            'No',
            'Kategori Tim (Formulir 2–5)',
            'Nama Personel / Pejabat',
            'Jabatan / Tanggung Jawab',
            'Fungsi / Wewenang',
            'Uraian Tugas',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi(
            $sheet,
            $baris,
            'Formulir 2, 3, 4 & 5 — Struktur Wewenang, Tanggung Jawab, dan Pelaksana Tim MKB',
            count($headersTim)
        );
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersTim);

        $timList = $this->resolveCollection('tim');
        if ($timList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersTim), 'Belum ada data Struktur Tim MKB (Formulir 2–5).');
            ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headersTim));

            return;
        }

        $barisAwal = $baris;
        foreach ($timList->values() as $idx => $anggota) {
            $labelTim = MkbTim::JENIS_TIM_LABELS[$anggota->jenis_tim] ?? $anggota->jenis_tim;

            $sheet->setCellValue("A{$baris}", $idx + 1);
            $sheet->setCellValue("B{$baris}", $labelTim);
            $sheet->setCellValue("C{$baris}", $anggota->nama ?: '-');
            $sheet->setCellValue("D{$baris}", $anggota->jabatan_tanggung_jawab ?: '-');
            $sheet->setCellValue("E{$baris}", $anggota->wewenang ?: '-');
            $sheet->setCellValue("F{$baris}", $anggota->uraian_tugas ?: '-');
            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:F".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headersTim), 12, 48);
    }

    /**
     * Sheet 2: Formulir 6 (Rencana Komunikasi) & Formulir 7 (Daftar Kontak)
     */
    private function bangunSheetForm6Dan7(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 4: MANAJEMEN KEBERLANGSUNGAN BISNIS — FORMULIR 6 & 7',
            'Formulir 6: Rencana Komunikasi Darurat & Formulir 7: Daftar Kontak Internal dan Eksternal',
            $this->metadataRingkas(),
            9
        );

        // Formulir 6: Rencana Komunikasi
        $headersKom = [
            'No',
            'Informasi yang Disampaikan',
            'Kategori Komunikasi',
            'Pengirim',
            'Penerima',
            'Media Komunikasi',
            'Waktu / Frekuensi',
            'Aktivitas',
            'Tujuan Komunikasi',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 6 — Rencana Komunikasi Internal, Eksternal, Regulator & Publik', count($headersKom));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersKom);

        $komList = $this->resolveCollection('rencanaKomunikasi');
        if ($komList->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersKom), 'Belum ada data Rencana Komunikasi (Formulir 6).');
        } else {
            $barisAwalKom = $baris;
            foreach ($komList->values() as $idx => $kom) {
                $nilai = [
                    $idx + 1,
                    $kom->informasi_disampaikan ?: '-',
                    $kom->kategori_komunikasi ?: '-',
                    $kom->pengirim ?: '-',
                    $kom->penerima ?: '-',
                    $kom->media_komunikasi ?: '-',
                    $kom->waktu_frekuensi ?: '-',
                    $kom->aktivitas ?: '-',
                    $kom->tujuan ?: '-',
                ];
                foreach ($nilai as $colIdx => $val) {
                    $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }
                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalKom}:I".($baris - 1));
        }

        $baris++;

        // Formulir 7: Daftar Kontak Internal & Eksternal
        $headersKontak = [
            'No',
            'Jenis Kontak',
            'Nama Lengkap',
            'Jabatan',
            'Organisasi / Unit',
            'Alamat',
            'Nomor Telepon',
            'Email',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 7 — Daftar Kontak Internal dan Eksternal', count($headersKontak));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersKontak);

        $kontakList = $this->resolveCollection('kontak');
        if ($kontakList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersKontak), 'Belum ada data Daftar Kontak (Formulir 7).');
        } else {
            $barisAwalK = $baris;
            foreach ($kontakList->values() as $idx => $k) {
                $nilai = [
                    $idx + 1,
                    ucfirst((string) $k->jenis_kontak),
                    $k->nama ?: '-',
                    $k->jabatan ?: '-',
                    $k->organisasi ?: '-',
                    $k->alamat ?: '-',
                    $k->telepon ?: '-',
                    $k->email ?: '-',
                ];
                foreach ($nilai as $colIdx => $val) {
                    $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }
                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalK}:H".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 9, 12, 42);
    }

    /**
     * Sheet 3: Formulir 8.1–8.5 (Kebutuhan Sumber Daya & Akses TIK)
     */
    private function bangunSheetForm8SumberDayaDanTik(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 4: MANAJEMEN KEBERLANGSUNGAN BISNIS — FORMULIR 8.1 s/d 8.5',
            'Formulir 8: Rencana Persyaratan Sumber Daya (SDM, Fasilitas Operasional, TIK, Eksternal TI) dan Akses TIK',
            $this->metadataRingkas(),
            6
        );

        $headersSd = [
            'No',
            'Kategori Sumber Daya (Formulir)',
            'Nama Sumber Daya',
            'Kuantitas',
            'Sumber Penyedia',
            'Strategi Mitigasi / Cadangan',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 8.1, 8.2, 8.3 & 8.5 — Daftar Kebutuhan Sumber Daya MKB', count($headersSd));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersSd);

        $sdList = $this->resolveCollection('sumberDaya');
        if ($sdList->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersSd), 'Belum ada data Sumber Daya (Formulir 8.1–8.5).');
        } else {
            $barisAwalSd = $baris;
            foreach ($sdList->values() as $idx => $sd) {
                $labelKat = MkbSumberDaya::KATEGORI_LABELS[$sd->kategori] ?? $sd->kategori;
                $sheet->setCellValue("A{$baris}", $idx + 1);
                $sheet->setCellValue("B{$baris}", $labelKat);
                $sheet->setCellValue("C{$baris}", $sd->nama_sumber_daya ?: '-');
                $sheet->setCellValue("D{$baris}", $sd->kuantitas ?: '-');
                $sheet->setCellValue("E{$baris}", $sd->sumber_penyedia ?: '-');
                $sheet->setCellValue("F{$baris}", $sd->strategi_mitigasi ?: '-');
                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalSd}:F".($baris - 1));
        }

        $baris++;

        // Formulir 8.4: Keperluan Akses ke Sistem TIK
        $headersAkses = [
            'No',
            'Nama Sistem / Aplikasi TIK',
            'Tipe / Level Akses yang Dibutuhkan',
            'Komentar / Keterangan Tambahan',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 8.4 — Keperluan Akses ke Sistem TIK', count($headersAkses));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headersAkses);

        $aksesList = $this->resolveCollection('aksesTik');
        if ($aksesList->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headersAkses), 'Belum ada data Keperluan Akses TIK (Formulir 8.4).');
        } else {
            $barisAwalAkses = $baris;
            foreach ($aksesList->values() as $idx => $ak) {
                $sheet->setCellValue("A{$baris}", $idx + 1);
                $sheet->setCellValue("B{$baris}", $ak->sistem_tik ?: '-');
                $sheet->setCellValue("C{$baris}", $ak->tipe_akses ?: '-');
                $sheet->setCellValue("D{$baris}", $ak->komentar ?: '-');
                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwalAkses}:D".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 6, 12, 48);
    }

    /**
     * Sheet 4: Formulir 9 (Penilaian Kritikalitas Layanan — BIA 1.0)
     */
    private function bangunSheetForm9KritikalitasBia(Worksheet $sheet): void
    {
        $krit = $this->konteks->kritikalitas;
        if (! $krit || $krit->details->isEmpty()) {
            foreach ($this->siblingKonteks as $sibling) {
                if ($sibling->kritikalitas && $sibling->kritikalitas->details->isNotEmpty()) {
                    $krit = $sibling->kritikalitas;
                    break;
                }
            }
        }

        $metaKrit = array_merge($this->metadataRingkas(), [
            'Skor Dampak Operasional (Maks 56)' => $krit ? number_format((float) $krit->skor_dampak_operasional, 2) : '0.00',
            'Skor Ketergantungan Pengguna (Maks 40)' => $krit ? number_format((float) $krit->skor_ketergantungan_pengguna, 2) : '0.00',
            'Skor Solusi Alternatif (Maks 24)' => $krit ? number_format((float) $krit->skor_solusi_alternatif, 2) : '0.00',
            'Skor Ketergantungan Sistem (Maks 24)' => $krit ? number_format((float) $krit->skor_ketergantungan_sistem, 2) : '0.00',
            'Total Nilai BIA 1.0 (Maks 144)' => $krit ? number_format((float) $krit->total_nilai, 2) : '0.00',
            'Persentase Kritikalitas (%)' => $krit ? number_format((float) $krit->persentase_nilai, 2).'%' : '0.00%',
            'Kesimpulan Dokumen Wajib' => $krit?->kesimpulan ?: 'Belum Dinilai',
        ]);

        $headers = [
            'No',
            'Kategori Kriteria BIA',
            'Kriteria Penilaian',
            'Bobot',
            'Pilihan Jawaban',
            'Skor Pilihan',
            'Nilai Tertimbang',
            'Keterangan',
        ];

        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 4: MANAJEMEN KEBERLANGSUNGAN BISNIS — FORMULIR 9 (BIA 1.0)',
            'Formulir 9: Penilaian Kritikalitas Layanan Digital (Business Impact Analysis 1.0 — 30 Kriteria)',
            $metaKrit,
            count($headers)
        );

        // Warnai baris Kesimpulan di blok metadata
        if ($krit?->kesimpulan) {
            ExcelStyleHelper::warnaiSelRisiko($sheet, 'B'.($baris - 2), $krit->kesimpulan);
        }

        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers);

        $details = $krit
            ? $krit->details->sortBy(fn ($d) => $d->kriteriaBia?->urutan_global ?? $d->id)->values()
            : collect();

        if ($details->isEmpty()) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers), 'Belum ada data rincian penilaian Kritikalitas BIA 1.0 (Formulir 9).');
            ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers));

            return;
        }

        $barisAwal = $baris;
        foreach ($details as $idx => $det) {
            $ref = $det->kriteriaBia;
            $katLabel = $ref ? (RefKriteriaBia::KATEGORI_LABELS[$ref->kategori] ?? $ref->kategori) : '-';

            $sheet->setCellValue("A{$baris}", $ref?->urutan_global ?: ($idx + 1));
            $sheet->setCellValue("B{$baris}", $katLabel);
            $sheet->setCellValue("C{$baris}", $ref?->kriteria ?: '-');
            $sheet->setCellValue("D{$baris}", $det->bobot ?? '-');
            $sheet->setCellValue("E{$baris}", $det->pilihan ?: '-');
            $sheet->setCellValue("F{$baris}", $det->skor_pilihan ?? '-');
            $sheet->setCellValue("G{$baris}", $det->nilai_tertimbang !== null ? (float) $det->nilai_tertimbang : '-');
            $sheet->setCellValue("H{$baris}", $det->keterangan ?: '-');

            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("D{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$baris}:G{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal}:H".($baris - 1));
        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers), 12, 48);
    }

    /**
     * Sheet 5: Formulir 10 (Analisis Dampak Bisnis BIA 1.1) & Formulir 11 (Strategi Pemulihan BCS)
     */
    private function bangunSheetForm10Dan11(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 4: MANAJEMEN KEBERLANGSUNGAN BISNIS — FORMULIR 10 & 11',
            'Formulir 10: Analisis Dampak Bisnis (BIA 1.1) & Formulir 11: Strategi / Langkah Pemulihan (BCS)',
            $this->metadataRingkas(),
            12
        );

        // Formulir 10: Analisis Dampak Bisnis (BIA 1.1)
        $headers10 = [
            'No',
            'Potensi Insiden / Gangguan',
            'Modul / Sub-Layanan Terkait',
            'MTPD',
            'RTO',
            'RPO',
            'MBCO',
            'Kategori Dampak',
            'Prioritas Pemulihan',
            'Dep. Manusia',
            'Dep. Informasi & Data',
            'Dep. Bangunan & Lingkungan',
            'Dep. Fasilitas & Peralatan',
            'Dep. Sistem TIK',
            'Dep. Transportasi',
            'Dep. Pembiayaan & Anggaran',
            'Dep. Mitra & Pemasok',
            'Kategori Keberlangsungan',
            'Skenario 1',
            'Skenario 2',
            'Skenario 3',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 10 — Analisis Dampak Bisnis (BIA 1.1)', count($headers10));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers10);

        $dampakList = $this->resolveCollection('analisisDampak');
        if ($dampakList->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers10), 'Belum ada data Analisis Dampak Bisnis (Formulir 10).');
        } else {
            $barisAwal10 = $baris;
            foreach ($dampakList->values() as $idx => $d) {
                $nilai = [
                    $idx + 1,
                    $d->potensi_insiden ?: '-',
                    $d->modul_terkait ?: '-',
                    $d->mtpd ?: '-',
                    $d->rto ?: '-',
                    $d->rpo ?: '-',
                    $d->mbco ?: '-',
                    $d->kategori_dampak ?: '-',
                    $d->prioritas_pemulihan ?? '-',
                    $d->dep_manusia ?: '-',
                    $d->dep_informasi_data ?: '-',
                    $d->dep_bangunan_lingkungan ?: '-',
                    $d->dep_fasilitas_peralatan ?: '-',
                    $d->dep_sistem_tik ?: '-',
                    $d->dep_transportasi ?: '-',
                    $d->dep_pembiayaan_anggaran ?: '-',
                    $d->dep_mitra_pemasok ?: '-',
                    $d->kategori_keberlangsungan ?: '-',
                    $d->skenario_1 ?: '-',
                    $d->skenario_2 ?: '-',
                    $d->skenario_3 ?: '-',
                ];

                foreach ($nilai as $colIdx => $val) {
                    $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }

                if ($d->kategori_dampak) {
                    ExcelStyleHelper::warnaiSelRisiko($sheet, "H{$baris}", $d->kategori_dampak);
                }
                if ($d->kategori_keberlangsungan) {
                    ExcelStyleHelper::warnaiSelRisiko($sheet, "R{$baris}", $d->kategori_keberlangsungan);
                }

                $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("D{$baris}:F{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
            $kolomAkhir10 = Coordinate::stringFromColumnIndex(count($headers10));
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal10}:{$kolomAkhir10}".($baris - 1));
        }

        $baris++;

        // Formulir 11: Strategi / Langkah Pemulihan (BCS)
        $headers11 = [
            'No',
            'Acuan Potensi Insiden (Formulir 10)',
            'Jenis Kejadian',
            'Kategori Pemulihan (BCP/DRP/Hybrid)',
            'Metode Pemulihan',
            'Langkah-Langkah Pemulihan Berurutan',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 11 — Strategi dan Langkah Pemulihan Keberlangsungan Bisnis (BCS)', count($headers11));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers11);
        $barisAwal11 = $baris;
        $no11 = 1;

        foreach ($dampakList as $d) {
            $strat = $d->strategiPemulihan;
            $jenisKejadian = $strat?->jenis_kejadian ?: $this->deriveJenisKejadian($d);
            $kategoriPemulihan = $strat?->kategori_pemulihan ?: ($d->kategori_keberlangsungan ?: 'BCP');
            $metodePemulihan = $strat?->metode_pemulihan ?: $this->deriveMetodePemulihan($d, $kategoriPemulihan);
            $langkahPemulihan = $strat?->langkah_pemulihan ?: $this->deriveLangkahPemulihan($d);

            $sheet->setCellValue("A{$baris}", $no11++);
            $sheet->setCellValue("B{$baris}", $d->potensi_insiden ?: '-');
            $sheet->setCellValue("C{$baris}", $jenisKejadian ?: '-');
            $sheet->setCellValue("D{$baris}", $kategoriPemulihan ?: '-');
            $sheet->setCellValue("E{$baris}", $metodePemulihan ?: '-');
            $sheet->setCellValue("F{$baris}", $langkahPemulihan ?: '-');

            if ($kategoriPemulihan) {
                ExcelStyleHelper::warnaiSelRisiko($sheet, "D{$baris}", $kategoriPemulihan);
            }
            $sheet->getStyle("A{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $baris++;
        }

        if ($no11 === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers11), 'Belum ada data Strategi Pemulihan (Formulir 11).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal11}:F".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, count($headers10), 12, 42);
    }

    /**
     * Sheet 6: Formulir 12 (Uji Coba & Langkah Uji Coba) & Formulir 13 (Evaluasi Pembelajaran MKB)
     */
    private function bangunSheetForm12Dan13(Worksheet $sheet): void
    {
        $baris = ExcelStyleHelper::tulisBlokIdentitas(
            $sheet,
            'MODUL 4: MANAJEMEN KEBERLANGSUNGAN BISNIS — FORMULIR 12 & 13',
            'Formulir 12: Skenario & Pelaksanaan Uji Coba serta Formulir 13: Evaluasi Pembelajaran MKB',
            $this->metadataRingkas(),
            11
        );

        $ujiCobaList = $this->resolveCollection('ujiCoba');

        // --- FORMULIR 12A: Header Skenario Uji Coba ---
        $headers12A = [
            'No',
            'Kode Referensi Uji',
            'Judul Skenario Uji Coba',
            'Acuan Strategi Pemulihan',
            'Daftar Insiden yang Diuji',
            'Jenis Kejadian',
            'Tujuan Uji Coba',
            'Jenis / Metode Uji Coba',
            'Tanggal Uji Coba',
            'Target RTO',
            'Kriteria Keberhasilan',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 12 (Bagian A) — Daftar Skenario Uji Coba Keberlangsungan', count($headers12A));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers12A);

        if ($ujiCobaList->isEmpty()) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers12A), 'Belum ada data Skenario Uji Coba (Formulir 12).');
        } else {
            $barisAwal12A = $baris;
            foreach ($ujiCobaList->values() as $idx => $u) {
                $nilai = [
                    $idx + 1,
                    $u->kode_referensi ?: '-',
                    $u->judul_skenario ?: '-',
                    $u->strategiPemulihan?->jenis_kejadian ?: '-',
                    $u->daftar_insiden ?: '-',
                    $u->jenis_kejadian ?: '-',
                    $u->tujuan_uji ?: '-',
                    $u->jenis_uji ?: '-',
                    $u->tanggal_uji?->format('Y-m-d') ?: '-',
                    $u->target_rto ?: '-',
                    $u->kriteria_keberhasilan ?: '-',
                ];
                foreach ($nilai as $colIdx => $val) {
                    $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }
                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$baris}:J{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal12A}:K".($baris - 1));
        }

        $baris++;

        // --- FORMULIR 12B: Tahapan / Langkah Uji Coba ---
        $headers12B = [
            'No',
            'Kode Referensi Uji',
            'Urutan Langkah',
            'Tujuan Langkah',
            'Waktu Target',
            'Aktivitas',
            'Aksi Detail',
            'Penanggung Jawab (PIC)',
            'Output yang Diharapkan',
            'Waktu Aktual',
            'Kondisi Aktual',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 12 (Bagian B) — Tahapan Pelaksanaan Langkah Uji Coba', count($headers12B));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers12B);
        $barisAwal12B = $baris;
        $noLangkah = 1;

        foreach ($ujiCobaList as $u) {
            foreach ($u->langkah as $l) {
                $nilai = [
                    $noLangkah++,
                    $u->kode_referensi ?: '-',
                    $l->urutan ?? '-',
                    $l->tujuan_langkah ?: '-',
                    $l->waktu_target ?: '-',
                    $l->aktivitas ?: '-',
                    $l->aksi_detail ?: '-',
                    $l->pic ?: '-',
                    $l->output_diharapkan ?: '-',
                    $l->waktu_aktual ?: '-',
                    $l->kondisi_aktual ?: '-',
                ];
                foreach ($nilai as $colIdx => $val) {
                    $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }
                $sheet->getStyle("A{$baris}:C{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }

        if ($noLangkah === 1) {
            $baris = ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers12B), 'Belum ada data Langkah Uji Coba.');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal12B}:K".($baris - 1));
        }

        $baris++;

        // --- FORMULIR 13: Pembelajaran & Evaluasi MKB ---
        $headers13 = [
            'No',
            'Kode Referensi Uji',
            'Ringkasan Hasil Uji Coba',
            'Pembelajaran yang Didapat (Lesson Learned)',
            'Kendala / Hambatan',
            'Rekomendasi Perbaikan',
            'Jenis Perbaikan',
            'Penanggung Jawab',
            'Target Waktu Penyelesaian',
            'Status Tindak Lanjut',
            'Catatan',
        ];

        $baris = ExcelStyleHelper::tulisJudulSeksi($sheet, $baris, 'Formulir 13 — Pembelajaran yang Didapat dan Evaluasi Tindak Lanjut MKB', count($headers13));
        $baris = ExcelStyleHelper::tulisHeaderTabel($sheet, $baris, $headers13);
        $barisAwal13 = $baris;
        $noEval = 1;

        foreach ($ujiCobaList as $u) {
            foreach ($u->evaluasi as $ev) {
                $nilai = [
                    $noEval++,
                    $ev->kode_referensi_uji ?: ($u->kode_referensi ?: '-'),
                    $ev->hasil_uji_ringkasan ?: '-',
                    $ev->pembelajaran ?: '-',
                    $ev->kendala_hambatan ?: '-',
                    $ev->rekomendasi_perbaikan ?: '-',
                    $ev->jenis_perbaikan ?: '-',
                    $ev->penanggung_jawab ?: '-',
                    $ev->target_waktu ?: '-',
                    $ev->status_tindak_lanjut ?: '-',
                    $ev->catatan ?: '-',
                ];
                foreach ($nilai as $colIdx => $val) {
                    $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                    $sheet->setCellValue("{$col}{$baris}", $val);
                }
                if ($ev->status_tindak_lanjut) {
                    ExcelStyleHelper::warnaiSelRisiko($sheet, "J{$baris}", $ev->status_tindak_lanjut);
                }
                $sheet->getStyle("A{$baris}:B{$baris}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $baris++;
            }
        }

        if ($noEval === 1) {
            ExcelStyleHelper::tulisBarisKosong($sheet, $baris, count($headers13), 'Belum ada data Evaluasi Pembelajaran MKB (Formulir 13).');
        } else {
            ExcelStyleHelper::terapkanBorderTabel($sheet, "A{$barisAwal13}:K".($baris - 1));
        }

        ExcelStyleHelper::sesuaikanLebarKolom($sheet, 11, 12, 42);
    }

    /**
     * @return array<string, scalar|null>
     */
    private function metadataRingkas(): array
    {
        return [
            'Nama Instansi / Perangkat Daerah' => $this->resolveField('nama_instansi') ?: ($this->konteks->layanan?->creator?->nama_dinas ?: '-'),
            'Nama Layanan Prioritas' => $this->resolveField('nama_layanan_prioritas') ?: ($this->konteks->layanan?->nama_layanan ?: '-'),
            'ID Layanan Prioritas' => $this->resolveField('id_layanan_prioritas') ?: '-',
            'Tahun Penilaian' => $this->konteks->tahun_penilaian,
        ];
    }

    private function deriveJenisKejadian(MkbAnalisisDampak $d): string
    {
        $text = strtolower($d->potensi_insiden ?? '');
        if (str_contains($text, 'pusat data') || str_contains($text, 'data center')) {
            return 'Gangguan Total Pusat Data (Data Center Utama)';
        }
        if (str_contains($text, 'basis data') || str_contains($text, 'database')) {
            return 'Kegagalan / Kerusakan Basis Data (Database)';
        }
        if (str_contains($text, 'siber') || str_contains($text, 'ransomware') || str_contains($text, 'malware')) {
            return 'Insiden Keamanan Siber (Malware / Ransomware)';
        }
        if (str_contains($text, 'penyimpanan') || str_contains($text, 'storage')) {
            return 'Gangguan Media Penyimpanan Dokumen (Storage)';
        }
        if (str_contains($text, 'server')) {
            return 'Kegagalan Server Aplikasi Utama';
        }
        if (str_contains($text, 'integrasi') || str_contains($text, 'tte') || str_contains($text, 'eksternal')) {
            return 'Gangguan Layanan Integrasi Pihak Ketiga';
        }
        if (str_contains($text, 'internet') || str_contains($text, 'jaringan')) {
            return 'Gangguan Koneksi Jaringan / Internet Operasional';
        }
        if (str_contains($text, 'komputer') || str_contains($text, 'listrik') || str_contains($text, 'loket')) {
            return 'Gangguan Perangkat Kerja / Fasilitas Ruang Pelayanan';
        }

        return 'Gangguan Operasional & Teknis Layanan';
    }

    private function deriveMetodePemulihan(MkbAnalisisDampak $d, string $kat): string
    {
        return match ($kat) {
            'DRP' => 'Pemulihan teknis pada server/database cadangan (restore backup / failover ke DRC) sesuai target RTO ('.($d->rto ?: '2 jam').') dan RPO ('.($d->rpo ?: '1 jam').'), disertai pengamanan antrean layanan.',
            'Hybrid' => 'Kombinasi isolasi/perbaikan teknis sistem (DRP) secara paralel dengan pengalihan pelayanan masyarakat ke prosedur alternatif/manual sementara (BCP).',
            default => 'Pengalihan proses penerimaan dan pemeriksaan layanan ke prosedur alternatif/manual (workaround) agar kapasitas minimum (MBCO) tetap terpenuhi selama gangguan diperbaiki.',
        };
    }

    private function deriveLangkahPemulihan(MkbAnalisisDampak $d): string
    {
        $s1 = trim($d->skenario_1 ?? '') ?: 'Melakukan pemeriksaan awal sumber gangguan dan menerapkan penanganan cepat pada fasilitas/sistem utama.';
        $s2 = trim($d->skenario_2 ?? '') ?: 'Mengaktifkan mekanisme cadangan (layanan alternatif manual atau server/database cadangan) apabila gangguan belum pulih.';
        $s3 = trim($d->skenario_3 ?? '') ?: 'Memvalidasi fungsi layanan utama setelah perbaikan selesai dan merekonsiliasi data sementara ke dalam aplikasi.';

        return implode("\n", [
            '1. Deteksi & Pelaporan Awal: Petugas melaporkan gangguan kepada Tim Tanggap Insiden dan memverifikasi dampak pada '.($d->modul_terkait ?: 'layanan').'.',
            '2. Tahap Respons Cepat (Skenario 1): '.$s1,
            '3. Tahap Pengalihan / Pemulihan Cadangan (Skenario 2): '.$s2,
            '4. Pemantauan Target Waktu: Memastikan pemulihan berjalan dalam batas RTO ('.($d->rto ?: '-').') sebelum melewati MTPD ('.($d->mtpd ?: '-').').',
            '5. Tahap Normalisasi & Rekonsiliasi (Skenario 3): '.$s3,
        ]);
    }
}
