<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'bidang_id',
        'kode',
        'nama',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function bidang()
    {
        return $this->belongsTo(Bidang::class);
    }

    public function kegiatans()
    {
        return $this->hasMany(Kegiatan::class);
    }

    public function indikators()
    {
        return $this->belongsToMany(Indikator::class, 'program_indikator', 'program_id', 'indikator_id')->withTimestamps();
    }
}
