<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bidang extends Model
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
        return $this->belongsToMany(Program::class, 'bidang_program', 'bidang_id', 'program_id')->withTimestamps();
    }

    public function kerangkaKinerjas()
    {
        return $this->hasMany(KerangkaKinerja::class);
    }
}
