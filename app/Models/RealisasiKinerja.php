<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RealisasiKinerja extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kerangka_kinerja_id',
        'triwulan',
        'realisasi_capaian',
        'realisasi_anggaran',
        'keterangan',
        'created_by_id',
    ];

    protected $casts = [
        'triwulan' => 'integer',
        'realisasi_capaian' => 'decimal:2',
        'realisasi_anggaran' => 'decimal:2',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function kerangkaKinerja()
    {
        return $this->belongsTo(KerangkaKinerja::class);
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by_id');
    }
}
