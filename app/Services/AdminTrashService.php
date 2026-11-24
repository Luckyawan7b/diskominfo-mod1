<?php

namespace App\Services;

use App\Models\Layanan;
use App\Models\MkbAnalisisDampak;
use App\Models\MkbKonteks;
use App\Models\MkbUjiCoba;
use App\Models\MpnKonteks;
use App\Models\MpnPengetahuan;
use App\Models\MprAnalisisRisiko;
use App\Models\MprKonteks;
use App\Models\MprPerubahan;
use App\Models\MrKonteks;
use App\Models\MrpInsiden;
use App\Models\MrpKonteks;
use App\Models\MrpKueri;
use App\Models\MrpMasalah;
use App\Models\MrpPermintaanLayanan;
use App\Models\MrRisiko;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class AdminTrashService
{
    /**
     * Definisi grup modul pada Tempat Sampah Admin.
     *
     * @return array<string, array{code: string, label: string}>
     */
    public function groups(): array
    {
        return [
            'umum' => [
                'code'  => 'Umum',
                'label' => 'Umum',
            ],
            'mr' => [
                'code'  => 'MR',
                'label' => 'MR — Manajemen Risiko',
            ],
            'mpn' => [
                'code'  => 'MPN',
                'label' => 'MPN — Manajemen Pengetahuan',
            ],
            'mpr' => [
                'code'  => 'MPR',
                'label' => 'MPR — Manajemen Perubahan',
            ],
            'mkb' => [
                'code'  => 'MKB',
                'label' => 'MKB — Keberlangsungan',
            ],
            'mrp' => [
                'code'  => 'MRP',
                'label' => 'MRP — Relasi Pengguna',
            ],
        ];
    }

    /**
     * Katalog whitelist 17 tipe data yang dapat dipulihkan / dihapus permanen oleh Admin.
     * JANGAN terima nama class mentah dari request.
     *
     * @return array<string, array{class: class-string<Model>, label: string, group: string, module_code: string, has_layanan: bool}>
     */
    public function catalog(): array
    {
        return [
            'layanan' => [
                'class'       => Layanan::class,
                'label'       => 'Layanan',
                'group'       => 'umum',
                'module_code' => 'Umum',
                'has_layanan' => false,
            ],
            'user' => [
                'class'       => User::class,
                'label'       => 'User',
                'group'       => 'umum',
                'module_code' => 'Umum',
                'has_layanan' => false,
            ],
            'mr_konteks' => [
                'class'       => MrKonteks::class,
                'label'       => 'Konteks MR',
                'group'       => 'mr',
                'module_code' => 'MR',
                'has_layanan' => true,
            ],
            'mr_risiko' => [
                'class'       => MrRisiko::class,
                'label'       => 'Risiko MR',
                'group'       => 'mr',
                'module_code' => 'MR',
                'has_layanan' => false,
            ],
            'mpn_konteks' => [
                'class'       => MpnKonteks::class,
                'label'       => 'Konteks MPN',
                'group'       => 'mpn',
                'module_code' => 'MPN',
                'has_layanan' => true,
            ],
            'mpn_pengetahuan' => [
                'class'       => MpnPengetahuan::class,
                'label'       => 'Pengetahuan',
                'group'       => 'mpn',
                'module_code' => 'MPN',
                'has_layanan' => false,
            ],
            'mpr_konteks' => [
                'class'       => MprKonteks::class,
                'label'       => 'Konteks MPR',
                'group'       => 'mpr',
                'module_code' => 'MPR',
                'has_layanan' => true,
            ],
            'mpr_perubahan' => [
                'class'       => MprPerubahan::class,
                'label'       => 'Perubahan',
                'group'       => 'mpr',
                'module_code' => 'MPR',
                'has_layanan' => false,
            ],
            'mpr_analisis_risiko' => [
                'class'       => MprAnalisisRisiko::class,
                'label'       => 'Risiko MPR',
                'group'       => 'mpr',
                'module_code' => 'MPR',
                'has_layanan' => false,
            ],
            'mkb_konteks' => [
                'class'       => MkbKonteks::class,
                'label'       => 'Konteks MKB',
                'group'       => 'mkb',
                'module_code' => 'MKB',
                'has_layanan' => true,
            ],
            'mkb_analisis_dampak' => [
                'class'       => MkbAnalisisDampak::class,
                'label'       => 'Dampak BIA',
                'group'       => 'mkb',
                'module_code' => 'MKB',
                'has_layanan' => false,
            ],
            'mkb_uji_coba' => [
                'class'       => MkbUjiCoba::class,
                'label'       => 'Uji Coba MKB',
                'group'       => 'mkb',
                'module_code' => 'MKB',
                'has_layanan' => false,
            ],
            'mrp_konteks' => [
                'class'       => MrpKonteks::class,
                'label'       => 'Konteks MRP',
                'group'       => 'mrp',
                'module_code' => 'MRP',
                'has_layanan' => true,
            ],
            'mrp_permintaan_layanan' => [
                'class'       => MrpPermintaanLayanan::class,
                'label'       => 'Permintaan Layanan',
                'group'       => 'mrp',
                'module_code' => 'MRP',
                'has_layanan' => false,
            ],
            'mrp_kueri' => [
                'class'       => MrpKueri::class,
                'label'       => 'Kueri & Keluhan',
                'group'       => 'mrp',
                'module_code' => 'MRP',
                'has_layanan' => false,
            ],
            'mrp_insiden' => [
                'class'       => MrpInsiden::class,
                'label'       => 'Insiden',
                'group'       => 'mrp',
                'module_code' => 'MRP',
                'has_layanan' => false,
            ],
            'mrp_masalah' => [
                'class'       => MrpMasalah::class,
                'label'       => 'Masalah',
                'group'       => 'mrp',
                'module_code' => 'MRP',
                'has_layanan' => false,
            ],
        ];
    }

    /**
     * Resolve nama class model dari whitelist tipe data.
     *
     * @return class-string<Model>
     */
    public function resolveModel(string $type): string
    {
        $catalog = $this->catalog();

        if (! array_key_exists($type, $catalog)) {
            abort(400, 'Tipe data tidak valid.');
        }

        return $catalog[$type]['class'];
    }

    /**
     * Hitung jumlah data terhapus untuk setiap tipe pada katalog.
     *
     * @return array<string, int>
     */
    public function countsByType(): array
    {
        $counts = [];

        foreach ($this->catalog() as $type => $meta) {
            /** @var class-string<Model> $modelClass */
            $modelClass = $meta['class'];
            $counts[$type] = $modelClass::onlyTrashed()->count();
        }

        return $counts;
    }

    /**
     * Hitung agregat jumlah data terhapus per grup modul.
     *
     * @param  array<string, int>  $counts
     * @return array<string, int>
     */
    public function countsByGroup(array $counts): array
    {
        $grouped = array_fill_keys(array_keys($this->groups()), 0);

        foreach ($this->catalog() as $type => $meta) {
            $groupKey = $meta['group'];
            $grouped[$groupKey] = ($grouped[$groupKey] ?? 0) + ($counts[$type] ?? 0);
        }

        return $grouped;
    }

    /**
     * Total keseluruhan item di tempat sampah.
     *
     * @param  array<string, int>|null  $counts
     */
    public function totalCount(?array $counts = null): int
    {
        return array_sum($counts ?? $this->countsByType());
    }

    /**
     * Jumlah kategori (dari 17) yang saat ini memiliki >= 1 item terhapus.
     *
     * @param  array<string, int>  $counts
     */
    public function nonEmptyCategoryCount(array $counts): int
    {
        $nonEmpty = 0;

        foreach ($counts as $count) {
            if ($count > 0) {
                $nonEmpty++;
            }
        }

        return $nonEmpty;
    }

    /**
     * Format nama tampilan item sesuai kontrak konfirmasi hapus permanen.
     */
    public function formatDisplayName(string $type, Model $item): string
    {
        return match ($type) {
            'layanan'                => $item->nama_layanan ?? 'Layanan #' . $item->id,
            'mr_konteks'             => ($item->layanan->nama_layanan ?? 'Layanan?') . ' — ' . ($item->nama_upr ?? '-') . ' (' . $item->tahun_penilaian . ')',
            'mr_risiko'              => $item->kode_risiko . ' — ' . Str::limit($item->peristiwa_risiko ?? '', 50),
            'mpn_konteks'            => ($item->layanan->nama_layanan ?? 'Layanan?') . ' (' . $item->tahun_penilaian . ')',
            'mpn_pengetahuan'        => Str::limit($item->nama_pengetahuan ?? '-', 60),
            'mpr_konteks'            => ($item->layanan->nama_layanan ?? 'Layanan?') . ' (' . $item->tahun_penilaian . ')',
            'mpr_perubahan'          => $item->id_perubahan . ' - ' . Str::limit($item->detail_perubahan ?? '', 50),
            'mpr_analisis_risiko'    => $item->kode_risiko . ' - ' . Str::limit($item->risiko ?? '', 50),
            'mkb_konteks'            => ($item->layanan->nama_layanan ?? 'Layanan?') . ' (' . $item->tahun_penilaian . ')',
            'mkb_analisis_dampak'    => Str::limit($item->potensi_insiden ?? '-', 60),
            'mkb_uji_coba'           => ($item->kode_referensi ?? '-') . ' — ' . Str::limit($item->judul_skenario ?? '', 50),
            'mrp_konteks'            => ($item->layanan->nama_layanan ?? 'Layanan?') . ' (' . $item->tahun_penilaian . ')',
            'mrp_permintaan_layanan' => ($item->id_request ?? '-') . ' — ' . Str::limit($item->cakupan_layanan ?? '', 50),
            'mrp_kueri'              => ($item->id_kueri ?? '-') . ' — ' . Str::limit($item->judul ?? '', 50),
            'mrp_insiden'            => ($item->id_insiden ?? '-') . ' — ' . Str::limit($item->deskripsi_insiden ?? '', 50),
            'mrp_masalah'            => ($item->id_masalah ?? '-') . ' — ' . Str::limit($item->diagnosa_akar_masalah ?? '', 50),
            'user'                   => $item->name . ' (' . $item->email . ')',
            default                  => 'Item #' . $item->id,
        };
    }

    /**
     * Ambil item terhapus terstandardisasi berdasarkan filter ('all', 'group:*', atau tipe spesifik)
     * dan kata kunci pencarian opsional, diurutkan terbaru lebih dulu.
     *
     * @param  array<string, int>|null  $counts
     * @return Collection<int, array{
     *     type: string,
     *     id: int,
     *     display_name: string,
     *     type_label: string,
     *     module_code: string,
     *     module_group: string,
     *     deleted_by_name: ?string,
     *     deleted_by_dinas: ?string,
     *     deleted_at: mixed
     * }>
     */
    public function fetchItems(string $filter = 'all', string $search = '', ?array $counts = null): Collection
    {
        $catalog = $this->catalog();

        if ($filter === 'all') {
            $targetTypes = array_keys($catalog);
        } elseif (str_starts_with($filter, 'group:')) {
            $groupKey = substr($filter, 6);
            $targetTypes = array_keys(array_filter($catalog, fn (array $meta) => $meta['group'] === $groupKey));
        } elseif (array_key_exists($filter, $catalog)) {
            $targetTypes = [$filter];
        } else {
            return collect();
        }

        $rows = collect();

        foreach ($targetTypes as $type) {
            if ($counts !== null && ($counts[$type] ?? 0) === 0) {
                continue;
            }

            $meta = $catalog[$type];
            /** @var class-string<Model> $modelClass */
            $modelClass = $meta['class'];

            $with = [
                'deletedBy' => fn ($query) => $query->withTrashed(),
            ];

            if ($meta['has_layanan']) {
                $with['layanan'] = fn ($query) => $query->withTrashed();
            }

            $items = $modelClass::onlyTrashed()
                ->with($with)
                ->latest('deleted_at')
                ->get();

            foreach ($items as $item) {
                $rows->push([
                    'type'             => $type,
                    'id'               => $item->id,
                    'display_name'     => $this->formatDisplayName($type, $item),
                    'type_label'       => $meta['label'],
                    'module_code'      => $meta['module_code'],
                    'module_group'     => $meta['group'],
                    'deleted_by_name'  => $item->deletedBy?->name,
                    'deleted_by_dinas' => $item->deletedBy?->nama_dinas,
                    'deleted_at'       => $item->deleted_at,
                ]);
            }
        }

        $sorted = $rows->sort(function (array $a, array $b): int {
            $timeA = $a['deleted_at']?->getTimestamp() ?? 0;
            $timeB = $b['deleted_at']?->getTimestamp() ?? 0;

            if ($timeA !== $timeB) {
                return $timeB <=> $timeA;
            }

            return $b['id'] <=> $a['id'];
        })->values();

        $needle = mb_strtolower(trim($search));
        if ($needle === '') {
            return $sorted;
        }

        return $sorted->filter(function (array $row) use ($needle): bool {
            $haystack = mb_strtolower(implode(' ', array_filter([
                $row['display_name'],
                $row['type_label'],
                $row['module_code'],
                $row['deleted_by_name'],
                $row['deleted_by_dinas'],
            ])));

            return str_contains($haystack, $needle);
        })->values();
    }
}
