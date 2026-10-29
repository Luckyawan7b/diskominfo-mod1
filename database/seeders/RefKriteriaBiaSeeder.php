<?php

namespace Database\Seeders;

use App\Models\RefKriteriaBia;
use Illuminate\Database\Seeder;

class RefKriteriaBiaSeeder extends Seeder
{
    public function run(): void
    {
        $opsiWaktu = [
            ['kode' => 't_le_3', 'label' => 't ≤ 3', 'skor' => 100],
            ['kode' => '3_lt_t_le_8', 'label' => '3<t≤8', 'skor' => 80],
            ['kode' => '8_lt_t_le_16', 'label' => '8<t≤16', 'skor' => 60],
            ['kode' => '16_lt_t_le_24', 'label' => '16<t≤24', 'skor' => 40],
            ['kode' => '24_lt_t_le_48', 'label' => '24<t≤48', 'skor' => 20],
            ['kode' => 't_gt_48', 'label' => 't >48', 'skor' => 0],
        ];

        $opsiPengguna = [
            ['kode' => 'tinggi', 'label' => 'Tinggi / Sering', 'skor' => 100],
            ['kode' => 'sedang', 'label' => 'Sedang / Kadang', 'skor' => 60],
            ['kode' => 'rendah', 'label' => 'Rendah / Jarang', 'skor' => 20],
        ];

        $opsiAlternatif = [
            ['kode' => 'tinggi', 'label' => 'Tinggi / Tidak Tergantikan / Tidak Tersedia', 'skor' => 100],
            ['kode' => 'sedang', 'label' => 'Sedang / Sebagian Tergantikan / Sebagian Tersedia', 'skor' => 60],
            ['kode' => 'rendah', 'label' => 'Rendah / Tergantikan / Tersedia', 'skor' => 20],
        ];

        $opsiSistem = [
            ['kode' => 'tinggi', 'label' => 'Tinggi', 'skor' => 100],
            ['kode' => 'sedang', 'label' => 'Sedang', 'skor' => 60],
            ['kode' => 'rendah', 'label' => 'Rendah', 'skor' => 20],
        ];

        $items = [
            // ── 1. Dampak Operasional Instansi (12 Kriteria, Total Bobot = 56) ──
            [
                'urutan_global' => 1,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 1,
                'kriteria' => 'Menimbulkan potensi kegagalan tugas dan fungsi utama instansi',
                'bobot' => 6,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 2,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 2,
                'kriteria' => 'Mengakibatkan kesalahan pengambilan keputusan dan pembuatan kebijakan',
                'bobot' => 6,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 3,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 3,
                'kriteria' => 'Mengakibatkan timbulnya sengketa atau permasalahan hukum lainnya',
                'bobot' => 4,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 4,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 4,
                'kriteria' => 'Unit Kerja Pengguna tidak dapat melaksanakan kewajibannya',
                'bobot' => 6,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 5,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 5,
                'kriteria' => 'Unit Kerja Pengguna tidak dapat melaksanakan kewajibannya terhadap pemangku kepentingan eksternal',
                'bobot' => 6,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 6,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 6,
                'kriteria' => 'Menghilangkan kemampuan pengendalian dan pengawasan internal Unit Kerja Pengguna yang mengakibatkan kerugian langsung maupun tidak langsung bagi Unit Kerja Pengguna dan/atau Instansi',
                'bobot' => 4,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 7,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 7,
                'kriteria' => 'Menghilangkan kemampuan pengendalian dan pengawasan kepada pihak eksternal yang mengakibatkan kerugian langsung maupun tidak langsung bagi pihak eksternal',
                'bobot' => 4,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 8,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 8,
                'kriteria' => 'Memberikan peluang bagi pegawai Unit Kerja Pengguna untuk melakukan penyalahgunaan wewenang, fraud dan tindakan tidak terpuji lainnya yang mengakibatkan kerugian langsung maupun tidak langsung bagi Unit Kerja Pengguna dan/atau Instansi',
                'bobot' => 4,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 9,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 9,
                'kriteria' => 'Memberikan peluang bagi pihak eksternal untuk melakukan fraud dan tindakan tidak terpuji lainnya yang mengakibatkan kerugian langsung maupun tidak langsung bagi Unit Kerja Pengguna dan/atau Instansi',
                'bobot' => 4,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 10,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 10,
                'kriteria' => 'Memberikan peluang bagi pemangku kepentingan eksternal Unit Kerja Pengguna untuk melakukan penyalahgunaan wewenang, fraud dan tindakan tidak terpuji lainnya yang mengakibatkan kerugian langsung maupun tidak langsung bagi Unit Kerja Pengguna dan/atau Instansi',
                'bobot' => 4,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 11,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 11,
                'kriteria' => 'Unit Kerja Pengguna tidak dapat memenuhi sasaran kinerja harian/mingguan/bulanan berjalan',
                'bobot' => 2,
                'opsi_pilihan' => $opsiWaktu,
            ],
            [
                'urutan_global' => 12,
                'kategori' => RefKriteriaBia::KATEGORI_DAMPAK_OPERASIONAL,
                'no_urut' => 12,
                'kriteria' => 'Langsung merusak citra Unit Kerja Pengguna dan/atau Instansi akibat pemberitaan yang negatif di media massa',
                'bobot' => 6,
                'opsi_pilihan' => $opsiWaktu,
            ],

            // ── 2. Ketergantungan Pengguna Terhadap Layanan (8 Kriteria, Total Bobot = 40) ──
            [
                'urutan_global' => 13,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'no_urut' => 1,
                'kriteria' => 'Digunakan rutin untuk memberikan masukan pengambilan keputusan, pengawasan, evaluasi atau hal lainnya oleh Pimpinan Unit Kerja Eselon I dan/atau Pimpinan Instansi',
                'bobot' => 6,
                'opsi_pilihan' => $opsiPengguna,
            ],
            [
                'urutan_global' => 14,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'no_urut' => 2,
                'kriteria' => 'Digunakan rutin oleh jajaran manajemen Unit Kerja Pengguna dan/atau unit kerja lainnya di lingkungan Instansi',
                'bobot' => 4,
                'opsi_pilihan' => $opsiPengguna,
            ],
            [
                'urutan_global' => 15,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'no_urut' => 3,
                'kriteria' => 'Digunakan rutin oleh Unit Kerja Pengguna untuk melaksanakan kewajibannya terhadap pemangku kepentingan lain baik eksternal maupun internal Instansi',
                'bobot' => 6,
                'opsi_pilihan' => $opsiPengguna,
            ],
            [
                'urutan_global' => 16,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'no_urut' => 4,
                'kriteria' => 'Digunakan setiap hari oleh lebih dari 30% pengguna komputer di lingkungan Unit Kerja Pengguna dan/atau unit kerja lainnya di lingkungan Instansi',
                'bobot' => 4,
                'opsi_pilihan' => $opsiPengguna,
            ],
            [
                'urutan_global' => 17,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'no_urut' => 5,
                'kriteria' => 'Digunakan setiap hari oleh lebih dari 50% Instansi Unit Kerja Pengguna berdampak pada pemerintah daerah atau instansi vertikal di daerah',
                'bobot' => 4,
                'opsi_pilihan' => $opsiPengguna,
            ],
            [
                'urutan_global' => 18,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'no_urut' => 6,
                'kriteria' => 'Digunakan setiap hari oleh Unit Kerja Pengguna untuk memberikan pelayanan kepada masyarakat luas',
                'bobot' => 6,
                'opsi_pilihan' => $opsiPengguna,
            ],
            [
                'urutan_global' => 19,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'no_urut' => 7,
                'kriteria' => 'Digunakan setiap hari oleh pemangku kepentingan eksternal untuk menyelenggarakan kegiatan usaha atau kewajibannya secara langsung maupun tidak langsung',
                'bobot' => 4,
                'opsi_pilihan' => $opsiPengguna,
            ],
            [
                'urutan_global' => 20,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_PENGGUNA,
                'no_urut' => 8,
                'kriteria' => 'Digunakan diluar jam dan hari kerja normal (Senin-Jumat) oleh pemangku kepentingan lain baik eksternal maupun internal Instansi',
                'bobot' => 6,
                'opsi_pilihan' => $opsiPengguna,
            ],

            // ── 3. Solusi Alternatif (6 Kriteria, Total Bobot = 24) ──
            [
                'urutan_global' => 21,
                'kategori' => RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF,
                'no_urut' => 1,
                'kriteria' => 'Fungsi layanan tidak dapat digantikan oleh proses semi-manual',
                'bobot' => 4,
                'opsi_pilihan' => $opsiAlternatif,
            ],
            [
                'urutan_global' => 22,
                'kategori' => RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF,
                'no_urut' => 2,
                'kriteria' => 'Tidak tersedia prosedur kerja semi-manual yang telah disahkan dan dapat dilaksanakan dengan baik untuk menggantikan fungsi layanan',
                'bobot' => 4,
                'opsi_pilihan' => $opsiAlternatif,
            ],
            [
                'urutan_global' => 23,
                'kategori' => RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF,
                'no_urut' => 3,
                'kriteria' => 'Fungsi layanan tidak dapat digantikan oleh proses manual',
                'bobot' => 4,
                'opsi_pilihan' => $opsiAlternatif,
            ],
            [
                'urutan_global' => 24,
                'kategori' => RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF,
                'no_urut' => 4,
                'kriteria' => 'Tidak tersedia prosedur kerja manual yang telah disahkan dan dapat dilaksanakan dengan baik untuk menggantikan fungsi layanan',
                'bobot' => 4,
                'opsi_pilihan' => $opsiAlternatif,
            ],
            [
                'urutan_global' => 25,
                'kategori' => RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF,
                'no_urut' => 5,
                'kriteria' => 'Tidak tersedia alternatif layanan lain untuk menggantikan sementara fungsi layanan utama jika mengalami gangguan',
                'bobot' => 4,
                'opsi_pilihan' => $opsiAlternatif,
            ],
            [
                'urutan_global' => 26,
                'kategori' => RefKriteriaBia::KATEGORI_SOLUSI_ALTERNATIF,
                'no_urut' => 6,
                'kriteria' => 'Tidak tersedia perangkat pengganti sejenis untuk menggantikan sementara perangkat layanan utama jika mengalami gangguan',
                'bobot' => 4,
                'opsi_pilihan' => $opsiAlternatif,
            ],

            // ── 4. Ketergantungan Antar Sistem (4 Kriteria, Total Bobot = 24) ──
            [
                'urutan_global' => 27,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_SISTEM,
                'no_urut' => 1,
                'kriteria' => 'Layanan merupakan bagian atau digunakan langsung secara terus menerus oleh layanan lain',
                'bobot' => 6,
                'opsi_pilihan' => $opsiSistem,
            ],
            [
                'urutan_global' => 28,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_SISTEM,
                'no_urut' => 2,
                'kriteria' => 'Layanan menyimpan atau menghasilkan informasi dengan klasifikasi rahasia atau sangat rahasia',
                'bobot' => 6,
                'opsi_pilihan' => $opsiSistem,
            ],
            [
                'urutan_global' => 29,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_SISTEM,
                'no_urut' => 3,
                'kriteria' => 'Layanan merupakan tulang punggung infrastruktur Unit Kerja Pengguna',
                'bobot' => 6,
                'opsi_pilihan' => $opsiSistem,
            ],
            [
                'urutan_global' => 30,
                'kategori' => RefKriteriaBia::KATEGORI_KETERGANTUNGAN_SISTEM,
                'no_urut' => 4,
                'kriteria' => 'Layanan merupakan tulang punggung infrastruktur Instansi',
                'bobot' => 6,
                'opsi_pilihan' => $opsiSistem,
            ],
        ];

        foreach ($items as $item) {
            RefKriteriaBia::updateOrCreate(
                ['urutan_global' => $item['urutan_global']],
                $item
            );
        }
    }
}
