<?php

namespace App\Services;

use App\Models\Layanan;
use App\Models\MprKonteks;
use App\Models\MprLogbook;
use App\Models\MprPerubahan;
use App\Models\MrKonteks;
use App\Models\MrLampiran;
use App\Models\MrPemantauanRisiko;
use App\Models\MrRisiko;
use Illuminate\Support\Facades\Storage;

class LampiranCleaner
{
    /**
     * Bersihkan seluruh berkas fisik (disk public) dan baris mr_lampiran
     * milik anak-anak dari Layanan sebelum Layanan di-force-delete.
     *
     * @return int Jumlah baris mr_lampiran yang dihapus permanen
     */
    public function untukLayanan(Layanan $layanan): int
    {
        $mrKonteksIds = MrKonteks::withTrashed()
            ->where('layanan_id', $layanan->id)
            ->pluck('id');

        $risikoIds = $mrKonteksIds->isNotEmpty()
            ? MrRisiko::withTrashed()->whereIn('mr_konteks_id', $mrKonteksIds)->pluck('id')
            : collect();

        $pemantauanIds = $risikoIds->isNotEmpty()
            ? MrPemantauanRisiko::withTrashed()->whereIn('mr_risiko_id', $risikoIds)->pluck('id')
            : collect();

        $mprKonteksIds = MprKonteks::withTrashed()
            ->where('layanan_id', $layanan->id)
            ->pluck('id');

        $perubahanIds = $mprKonteksIds->isNotEmpty()
            ? MprPerubahan::withTrashed()->whereIn('mpr_konteks_id', $mprKonteksIds)->pluck('id')
            : collect();

        $logbookIds = $perubahanIds->isNotEmpty()
            ? MprLogbook::whereIn('mpr_perubahan_id', $perubahanIds)->pluck('id')
            : collect();

        if ($risikoIds->isEmpty() && $pemantauanIds->isEmpty() && $logbookIds->isEmpty()) {
            return 0;
        }

        $lampiranList = MrLampiran::withTrashed()
            ->where(function ($q) use ($risikoIds, $pemantauanIds, $logbookIds) {
                if ($risikoIds->isNotEmpty()) {
                    $q->orWhere(function ($sub) use ($risikoIds) {
                        $sub->where('lampirable_type', MrRisiko::class)
                            ->whereIn('lampirable_id', $risikoIds);
                    });
                }
                if ($pemantauanIds->isNotEmpty()) {
                    $q->orWhere(function ($sub) use ($pemantauanIds) {
                        $sub->where('lampirable_type', MrPemantauanRisiko::class)
                            ->whereIn('lampirable_id', $pemantauanIds);
                    });
                }
                if ($logbookIds->isNotEmpty()) {
                    $q->orWhere(function ($sub) use ($logbookIds) {
                        $sub->where('lampirable_type', MprLogbook::class)
                            ->whereIn('lampirable_id', $logbookIds);
                    });
                }
            })
            ->get();

        $disk = Storage::disk('public');
        $dihapus = 0;

        foreach ($lampiranList as $lampiran) {
            if ($lampiran->path_file) {
                $disk->delete($lampiran->path_file);
            }
            $lampiran->forceDelete();
            $dihapus++;
        }

        return $dihapus;
    }
}
