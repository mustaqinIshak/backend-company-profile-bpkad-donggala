<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Realisasi extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'subkegiatan_id',
        'indikator_id',
        'satuan_id',
        'target',
        'realisasi',
        'persentase',
        'keterangan',
    ];

    protected $casts = [
        'target' => 'decimal:2',
        'realisasi' => 'decimal:2',
        'persentase' => 'decimal:2',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function subkegiatan()
    {
        return $this->belongsTo(Subkegiatan::class);
    }

    public function indikator()
    {
        return $this->belongsTo(Indikator::class);
    }

    public function satuan()
    {
        return $this->belongsTo(Satuan::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if ($model->target && $model->realisasi) {
                $model->persentase = ($model->realisasi / $model->target) * 100;
            }
        });
    }
}
