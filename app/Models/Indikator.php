<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Indikator extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nama',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function programs()
    {
        return $this->belongsToMany(Program::class, 'program_indikator', 'indikator_id', 'program_id')->withTimestamps();
    }

    public function kegiatans()
    {
        return $this->belongsToMany(Kegiatan::class, 'kegiatan_indikator', 'indikator_id', 'kegiatan_id')->withTimestamps();
    }

    public function subkegiatans()
    {
        return $this->belongsToMany(Subkegiatan::class, 'subkegiatan_indikator', 'indikator_id', 'subkegiatan_id')->withTimestamps();
    }

    public function realisasis()
    {
        return $this->hasMany(Realisasi::class);
    }
}
