<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBidang extends Model
{
    use SoftDeletes;

    protected $table = 'user_bidangs';

    protected $fillable = [
        'user_id',
        'bidang_id',
        'is_primary',
    ];

    protected $casts = [
        'is_primary' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    protected $dates = [
        'deleted_at',
    ];

    /**
     * Relationships
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'user_id');
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->whereNull('deleted_at');
    }

    public function scopePrimary($query)
    {
        return $query->where('is_primary', true)->active();
    }

    /**
     * Methods
     */
    public function markAsPrimary()
    {
        // Set other bidangs to non-primary
        UserBidang::where('user_id', $this->user_id)
            ->where('id', '!=', $this->id)
            ->update(['is_primary' => false]);

        // Set this as primary
        $this->update(['is_primary' => true]);

        return $this;
    }
}
