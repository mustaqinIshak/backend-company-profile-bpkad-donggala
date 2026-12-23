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

    protected $appends = [
        'program_nama',
        'kegiatan_nama',
        'sub_kegiatan_nama',
        'indikator_nama',
        'bidang_nama',
        'pagu_akhir',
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

    // Accessors for relation names
    public function getProgramNamaAttribute()
    {
        return $this->program?->nama;
    }

    public function getKegiatanNamaAttribute()
    {
        return $this->kegiatan?->nama;
    }

    public function getSubKegiatanNamaAttribute()
    {
        return $this->subKegiatan?->nama;
    }

    public function getIndikatorNamaAttribute()
    {
        return $this->indikator?->nama;
    }

    public function getBidangNamaAttribute()
    {
        return $this->bidang?->nama;
    }

    /**
     * Riwayat pagu dari tahapan anggaran dengan urutan tertinggi.
     * Tidak bergantung pada urutan insert/ID baris di database.
     */
    public function latestRiwayatPagu(): ?RiwayatPaguKinerja
    {
        return $this->riwayatPaguKinerjas
            ->sortBy(fn ($r) => $r->tahapanAnggaran?->urutan ?? 0)
            ->last();
    }

    // Get pagu_akhir from riwayatPaguKinerjas
    public function getPaguAkhirAttribute()
    {
        return $this->latestRiwayatPagu()?->pagu_anggaran ?? $this->pagu_indikatif;
    }
}

