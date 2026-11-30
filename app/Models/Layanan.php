<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Layanan extends Model
{
    use HasFactory, \Illuminate\Database\Eloquent\SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'interoperabilitas' => 'boolean',
        'is_prioritas' => 'boolean',
        'tahun_pembuatan' => 'integer',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    protected static function booted(): void
    {
        static::deleting(function (self $model) {
            if ($model->isForceDeleting()) {
                app(\App\Services\LampiranCleaner::class)->untukLayanan($model);
                return;
            }

            if (auth()->check()) {
                $model->deleted_by = auth()->id();
                $model->saveQuietly();
            }
        });
    }

    public function mrKonteks()
    {
        return $this->hasOne(MrKonteks::class, 'layanan_id');
    }

    public function mpnKonteks()
    {
        return $this->hasOne(MpnKonteks::class, 'layanan_id');
    }

    public function mprKonteks()
    {
        return $this->hasOne(MprKonteks::class, 'layanan_id');
    }

    public function mkbKonteks()
    {
        return $this->hasOne(MkbKonteks::class, 'layanan_id');
    }

    public function mrpKonteks()
    {
        return $this->hasOne(MrpKonteks::class, 'layanan_id');
    }

    public function mrKonteksHistory()
    {
        return $this->hasMany(MrKonteks::class, 'layanan_id');
    }

    public function mpnKonteksHistory()
    {
        return $this->hasMany(MpnKonteks::class, 'layanan_id');
    }

    public function mprKonteksHistory()
    {
        return $this->hasMany(MprKonteks::class, 'layanan_id');
    }

    public function mkbKonteksHistory()
    {
        return $this->hasMany(MkbKonteks::class, 'layanan_id');
    }

    public function mrpKonteksHistory()
    {
        return $this->hasMany(MrpKonteks::class, 'layanan_id');
    }
}
