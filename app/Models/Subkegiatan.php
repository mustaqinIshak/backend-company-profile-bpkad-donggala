<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Subkegiatan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'kegiatan_id',
        'kode',
        'nama',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function kegiatan()
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function indikators()
    {
        return $this->belongsToMany(Indikator::class, 'subkegiatan_indikator', 'subkegiatan_id', 'indikator_id')->withTimestamps();
    }

    public function realisasis()
    {
        return $this->hasMany(Realisasi::class);
    }
}
