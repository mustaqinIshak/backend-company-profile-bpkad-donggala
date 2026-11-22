<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KerangkaKinerja extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'tahun_anggaran',
        'bidang_id',
        'program_id',
        'kegiatan_id',
        'sub_kegiatan_id',
        'jenis_level',
        'indikator_id',
        'sifat_indikator',
        'target_capaian',
        'satuan',
        'pagu_indikatif',
    ];

    protected $casts = [
        'tahun_anggaran' => 'integer',
        'target_capaian' => 'decimal:2',
        'pagu_indikatif' => 'decimal:2',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function bidang()
    {
        return $this->belongsTo(Bidang::class);
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function subKegiatan()
    {
        return $this->belongsTo(Subkegiatan::class, 'sub_kegiatan_id');
    }

    public function indikator()
    {
        return $this->belongsTo(Indikator::class);
    }

    public function riwayatPaguKinerjas()
    {
        return $this->hasMany(RiwayatPaguKinerja::class);
    }

    public function realisasiKinerjas()
    {
        return $this->hasMany(RealisasiKinerja::class);
    }
}
