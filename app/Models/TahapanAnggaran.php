<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TahapanAnggaran extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tahun_anggaran',
        'nama_tahapan',
        'urutan',
        'berlaku_mulai_triwulan',
        'is_active',
    ];

    protected $casts = [
        'tahun_anggaran' => 'integer',
        'urutan' => 'integer',
        'berlaku_mulai_triwulan' => 'integer',
        'is_active' => 'boolean',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function kerangkaKinerjas()
    {
        return $this->hasMany(KerangkaKinerja::class);
    }

    public function riwayatPaguKinerjas()
    {
        return $this->hasMany(RiwayatPaguKinerja::class);
    }
}
