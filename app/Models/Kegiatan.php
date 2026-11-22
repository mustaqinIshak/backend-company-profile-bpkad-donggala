<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kegiatan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'program_id',
        'kode',
        'nama',
    ];

    protected $dates = [
        'deleted_at',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function subkegiatans()
    {
        return $this->hasMany(Subkegiatan::class);
    }

    public function indikators()
    {
        return $this->belongsToMany(Indikator::class, 'kegiatan_indikator', 'kegiatan_id', 'indikator_id')->withTimestamps();
    }
}
