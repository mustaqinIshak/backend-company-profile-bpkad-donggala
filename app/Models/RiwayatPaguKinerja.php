<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RiwayatPaguKinerja extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kerangka_kinerja_id',
        'tahapan_anggaran_id',
        'target_capaian',
        'pagu_anggaran',
        'dasar_perubahan',
    ];

    protected $casts = [
        'target_capaian' => 'decimal:2',
        'pagu_anggaran' => 'decimal:2',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function kerangkaKinerja()
    {
        return $this->belongsTo(KerangkaKinerja::class);
    }

    public function tahapanAnggaran()
    {
        return $this->belongsTo(TahapanAnggaran::class);
    }
}
