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
        return $this->hasMany(Program::class);
    }
}
