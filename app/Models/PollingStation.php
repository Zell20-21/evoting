<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PollingStation extends Model
{
    use HasFactory;

    protected $fillable = [
        'district_id',
        'tps_code',
        'tps_number',
        'village_name',
        'total_dpt',
        'votes_count',
        'status',
    ];

    protected $casts = [
        'district_id' => 'integer',
        'tps_number' => 'integer',
        'total_dpt' => 'integer',
        'votes_count' => 'integer',
    ];

    /**
     * District that this polling station belongs to.
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * Voters registered at this polling station.
     */
    public function voters(): HasMany
    {
        return $this->hasMany(Voter::class);
    }
}
