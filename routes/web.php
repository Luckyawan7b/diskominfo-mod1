<?php

use App\Http\Controllers\ExportController;
use App\Http\Controllers\LogoutController;
use App\Livewire\Admin\ReviewIndex;
use App\Livewire\Admin\TrashIndex;
use App\Livewire\Admin\User\UserIndex;
use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use App\Livewire\Konteks\KonteksForm;
use App\Livewire\Konteks\KonteksIndex;
use App\Livewire\Konteks\KonteksMrHub;
use App\Livewire\Layanan\LayananForm;
use App\Livewire\Layanan\LayananIndex;
use App\Livewire\Layanan\LayananPengaturan;
use App\Livewire\LayananDigital\LayananDigitalIndex;
use App\Livewire\Mkb\Bia\AnalisisDampakForm;
use App\Livewire\Mkb\Bia\AnalisisDampakIndex;
use App\Livewire\Mkb\Bia\KritikalitasForm;
use App\Livewire\Mkb\Konteks\KonteksMkbHub;
use App\Livewire\Mkb\Konteks\KonteksMkbIndex;
use App\Livewire\Mkb\PenetapanKonteks\PenetapanKonteksForm;
use App\Livewire\Mkb\Strategi\StrategiPemulihanForm;
use App\Livewire\Mkb\UjiCoba\UjiCobaForm;
use App\Livewire\Mkb\UjiCoba\UjiCobaIndex;
use App\Livewire\Mpn\AlihPengetahuan\AlihPengetahuanForm;
use App\Livewire\Mpn\IndikatorCapaian\IndikatorCapaianForm;
use App\Livewire\Mpn\Konteks\KonteksMpnForm;
use App\Livewire\Mpn\Konteks\KonteksMpnIndex;
use App\Livewire\Mpn\Pemanfaatan\PemanfaatanForm;
use App\Livewire\Mpn\Pengetahuan\PengetahuanForm;
use App\Livewire\Mpn\Pengetahuan\PengetahuanIndex;
use App\Livewire\Mpn\Pengumpulan\PengumpulanForm;
use App\Livewire\Mpn\Pengumpulan\PengumpulanIndex;
use App\Livewire\Mpr\AnalisisOrganisasi\AnalisisOrganisasiForm;
use App\Livewire\Mpr\AnalisisPrioritas\AnalisisPrioritasForm;
use App\Livewire\Mpr\AnalisisRisiko\AnalisisRisikoForm;
use App\Livewire\Mpr\Evaluasi\EvaluasiForm;
use App\Livewire\Mpr\Konteks\KonteksMprForm;
use App\Livewire\Mpr\Konteks\KonteksMprIndex;
use App\Livewire\Mpr\Logbook\LogbookForm;
use App\Livewire\Mpr\Perencanaan\PerencanaanForm;
use App\Livewire\Mpr\Persetujuan\PersetujuanForm;
use App\Livewire\Mpr\Perubahan\PerubahanForm;
use App\Livewire\Mpr\Perubahan\PerubahanHub;
use App\Livewire\Mpr\Perubahan\PerubahanIndex;
use App\Livewire\Mrp\Insiden\InsidenForm;
use App\Livewire\Mrp\Insiden\InsidenIndex;
use App\Livewire\Mrp\Konteks\KonteksMrpHub;
use App\Livewire\Mrp\Konteks\KonteksMrpIndex;
use App\Livewire\Mrp\Kueri\KueriForm;
use App\Livewire\Mrp\Kueri\KueriIndex;
use App\Livewire\Mrp\Masalah\MasalahForm;
use App\Livewire\Mrp\Masalah\MasalahIndex;
use App\Livewire\Mrp\PermintaanLayanan\PermintaanLayananForm;
use App\Livewire\Mrp\PermintaanLayanan\PermintaanLayananIndex;
use App\Livewire\Pemantauan\PemantauanForm;
use App\Livewire\Risiko\PetaRisiko;
use App\Livewire\Risiko\RisikoForm;
use App\Livewire\Risiko\RisikoIndex;
use App\Livewire\Sasaran\SasaranForm;
use App\Livewire\StrukturPelaksana\StrukturPelaksanaForm;
use Illuminate\Support\Facades\Route;

// ─── Guest Routes ─────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

// ─── Authenticated Routes ─────────────────────────────────────────────────────
Route::middleware('auth')->group(function () {
    // Dashboard Utama: Daftar Layanan
    Route::get('/', LayananIndex::class)->name('layanan.index');
    Route::get('/layanan', LayananIndex::class)->name('layanan.index_alias');

    Route::get('/layanan/baru', LayananForm::class)->name('layanan.create');
    Route::get('/layanan/{layanan}/edit', LayananForm::class)->name('layanan.edit');

    Route::post('/logout', [LogoutController::class, 'destroy'])->name('logout');

    // ─── Export Dokumen Excel (.xlsx) & Bundel Layanan (.zip) ─────────────────
    Route::prefix('export')->name('export.')->group(function () {
        Route::get('/layanan/{layanan}/bundle', [ExportController::class, 'layananBundle'])
            ->name('layanan.bundle');

        Route::get('/mr/{konteks}', [ExportController::class, 'mr'])
            ->middleware('konteks.access:App\Models\MrKonteks')
            ->name('mr');

        Route::get('/mpn/{konteks}', [ExportController::class, 'mpn'])
            ->middleware('konteks.access:App\Models\MpnKonteks')
            ->name('mpn');

        Route::get('/mpr/{konteks}', [ExportController::class, 'mpr'])
            ->middleware('konteks.access:App\Models\MprKonteks')
            ->name('mpr');

        Route::get('/mkb/{konteks}', [ExportController::class, 'mkb'])
            ->middleware('konteks.access:App\Models\MkbKonteks')
            ->name('mkb');

        Route::get('/mrp/{konteks}', [ExportController::class, 'mrp'])
            ->middleware('konteks.access:App\Models\MrpKonteks')
            ->name('mrp');
    });

    Route::middleware('has.layanan')->group(function () {
        // Dashboard Hub (Launcher 5 Modul per Layanan) & Pengaturan Layanan
        Route::get('/layanan/{layanan}/manajemen', Dashboard::class)->name('layanan.dashboard');
        Route::get('/layanan/{layanan}/pengaturan', LayananPengaturan::class)
            ->middleware('role:operator')
            ->name('layanan.pengaturan');

        // Modul Manajemen Risiko (Konteks & Formulir)
        Route::prefix('manajemen-risiko')->group(function () {
            Route::get('/', KonteksIndex::class)->name('konteks.index');

            Route::prefix('konteks/{konteks}')->middleware('konteks.access')->group(function () {
                Route::get('/', KonteksMrHub::class)->name('konteks.form');
                Route::get('/penetapan-konteks', KonteksForm::class)->name('mr.penetapan-konteks.form');
                Route::get('/sasaran', SasaranForm::class)->name('sasaran.form');
                Route::get('/struktur', StrukturPelaksanaForm::class)->name('struktur.form');
                Route::get('/risiko', RisikoIndex::class)->name('risiko.index');
                Route::get('/layanan-digital', LayananDigitalIndex::class)->name('layanan-digital.index');
                Route::get('/risiko/{risiko}', RisikoForm::class)->name('risiko.form');
                Route::get('/peta-risiko', PetaRisiko::class)->name('risiko.peta');
                Route::get('/pemantauan', PemantauanForm::class)->name('pemantauan.form');
            });
        });
        // Modul Manajemen Pengetahuan
        Route::prefix('manajemen-pengetahuan')->group(function () {
            Route::get('/', KonteksMpnIndex::class)->name('konteks-mpn.index');

            Route::prefix('konteks/{konteks}')
                ->middleware('konteks.access:App\Models\MpnKonteks')
                ->group(function () {
                    Route::get('/', KonteksMpnForm::class)->name('konteks-mpn.form');
                    Route::get('/indikator-capaian', IndikatorCapaianForm::class)->name('mpn.indikator-capaian.form');

                    Route::get('/pengetahuan', PengetahuanIndex::class)->name('mpn.pengetahuan.index');
                    Route::get('/pengetahuan/{pengetahuan}', PengetahuanForm::class)->name('mpn.pengetahuan.form');

                    Route::get('/pengetahuan/{pengetahuan}/pengumpulan', PengumpulanIndex::class)->name('mpn.pengumpulan.index');
                    Route::get('/pengetahuan/{pengetahuan}/pengumpulan/{pengumpulan}', PengumpulanForm::class)->name('mpn.pengumpulan.form');

                    Route::get('/pengetahuan/{pengetahuan}/pengumpulan/{pengumpulan}/pemanfaatan', PemanfaatanForm::class)->name('mpn.pemanfaatan.form');
                    Route::get('/pengetahuan/{pengetahuan}/pengumpulan/{pengumpulan}/alih-pengetahuan', AlihPengetahuanForm::class)->name('mpn.alih-pengetahuan.form');
                });
        });
        // Modul Manajemen Perubahan
        Route::prefix('manajemen-perubahan')->group(function () {
            Route::get('/', KonteksMprIndex::class)->name('konteks-mpr.index');

            Route::prefix('konteks/{konteks}')
                ->middleware('konteks.access:App\Models\MprKonteks')
                ->group(function () {
                    Route::get('/', KonteksMprForm::class)->name('konteks-mpr.form');
                    Route::get('/analisis-prioritas', AnalisisPrioritasForm::class)->name('mpr.analisis-prioritas.form');

                    Route::get('/perubahan', PerubahanIndex::class)->name('mpr.perubahan.index');
                    Route::get('/perubahan/baru', PerubahanForm::class)->name('mpr.perubahan.create');
                    Route::get('/perubahan/{perubahan}', PerubahanForm::class)->name('mpr.perubahan.form');
                    Route::get('/perubahan/{perubahan}/hub', PerubahanHub::class)->name('mpr.perubahan.hub');
                    Route::get('/perubahan/{perubahan}/analisis-risiko', AnalisisRisikoForm::class)->name('mpr.analisis-risiko.form');
                    Route::get('/perubahan/{perubahan}/analisis-organisasi', AnalisisOrganisasiForm::class)->name('mpr.analisis-organisasi.form');
                    Route::get('/perubahan/{perubahan}/persetujuan', PersetujuanForm::class)->name('mpr.persetujuan.form');
                    Route::get('/perubahan/{perubahan}/perencanaan', PerencanaanForm::class)->name('mpr.perencanaan.form');
                    Route::get('/perubahan/{perubahan}/logbook', LogbookForm::class)->name('mpr.logbook.form');
                    Route::get('/perubahan/{perubahan}/evaluasi', EvaluasiForm::class)->name('mpr.evaluasi.form');
                });
        });

        // Modul Manajemen Keberlangsungan Bisnis (MKB — BCP/DRP)
        Route::prefix('manajemen-keberlangsungan')->group(function () {
            Route::get('/', KonteksMkbIndex::class)->name('konteks-mkb.index');

            Route::prefix('konteks/{konteks}')
                ->middleware('konteks.access:App\Models\MkbKonteks')
                ->group(function () {
                    Route::get('/', KonteksMkbHub::class)->name('konteks-mkb.form');
                    Route::get('/penetapan-konteks', PenetapanKonteksForm::class)->name('mkb.penetapan-konteks.form');

                    Route::get('/kritikalitas', KritikalitasForm::class)->name('mkb.kritikalitas.form');

                    Route::get('/analisis-dampak', AnalisisDampakIndex::class)->name('mkb.dampak.index');
                    Route::get('/analisis-dampak/baru', AnalisisDampakForm::class)->name('mkb.dampak.create');
                    Route::get('/analisis-dampak/{dampak}', AnalisisDampakForm::class)->name('mkb.dampak.form');

                    Route::get('/strategi-pemulihan', StrategiPemulihanForm::class)->name('mkb.strategi.form');

                    Route::get('/uji-coba', UjiCobaIndex::class)->name('mkb.uji-coba.index');
                    Route::get('/uji-coba/baru', UjiCobaForm::class)->name('mkb.uji-coba.create');
                    Route::get('/uji-coba/{ujiCoba}', UjiCobaForm::class)->name('mkb.uji-coba.form');
                });
        });

        // Modul Manajemen Relasi Pengguna (MRP)
        Route::prefix('manajemen-relasi')->group(function () {
            Route::get('/', KonteksMrpIndex::class)->name('konteks-mrp.index');

            Route::prefix('konteks/{konteks}')
                ->middleware('konteks.access:App\Models\MrpKonteks')
                ->group(function () {
                    Route::get('/', KonteksMrpHub::class)->name('konteks-mrp.form');

                    Route::get('/permintaan-layanan', PermintaanLayananIndex::class)->name('mrp.permintaan.index');
                    Route::get('/permintaan-layanan/baru', PermintaanLayananForm::class)->name('mrp.permintaan.create');
                    Route::get('/permintaan-layanan/{permintaan}', PermintaanLayananForm::class)->name('mrp.permintaan.form');

                    Route::get('/kueri', KueriIndex::class)->name('mrp.kueri.index');
                    Route::get('/kueri/baru', KueriForm::class)->name('mrp.kueri.create');
                    Route::get('/kueri/{kueri}', KueriForm::class)->name('mrp.kueri.form');

                    Route::get('/insiden', InsidenIndex::class)->name('mrp.insiden.index');
                    Route::get('/insiden/baru', InsidenForm::class)->name('mrp.insiden.create');
                    Route::get('/insiden/{insiden}', InsidenForm::class)->name('mrp.insiden.form');

                    Route::get('/masalah', MasalahIndex::class)->name('mrp.masalah.index');
                    Route::get('/masalah/baru', MasalahForm::class)->name('mrp.masalah.create');
                    Route::get('/masalah/{masalah}', MasalahForm::class)->name('mrp.masalah.form');
                });
        });
    });

    // ─── Admin Only Routes ────────────────────────────────────────────────────
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/review', ReviewIndex::class)->name('review.index');
        Route::get('/review/layanan/{layanan}', KonteksIndex::class)->name('review.konteks');
        Route::get('/review/mpn/layanan/{layanan}', KonteksMpnIndex::class)->name('review.mpn.konteks');
        Route::get('/review/mpr/layanan/{layanan}', KonteksMprIndex::class)->name('review.mpr.konteks');
        Route::get('/review/mkb/layanan/{layanan}', KonteksMkbIndex::class)->name('review.mkb.konteks');
        Route::get('/review/mrp/layanan/{layanan}', KonteksMrpIndex::class)->name('review.mrp.konteks');
        Route::get('/user', UserIndex::class)->name('user.index');
        Route::get('/trash', TrashIndex::class)->name('trash.index');
    });
});
