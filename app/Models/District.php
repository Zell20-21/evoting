<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class District extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'dapil',
        'total_tps',
        'total_dpt',
        'votes_count',
        'tps_completed',
        'persentase',
        'status',
        'lat',
        'lng',
    ];

    protected $casts = [
        'total_tps' => 'integer',
        'total_dpt' => 'integer',
        'votes_count' => 'integer',
        'tps_completed' => 'integer',
        'persentase' => 'float',
        'lat' => 'float',
        'lng' => 'float',
    ];

    /**
     * Polling stations in this district.
     */
    public function pollingStations(): HasMany
    {
        return $this->hasMany(PollingStation::class);
    }

    /**
     * Villages in this district.
     */
    public function villages(): HasMany
    {
        return $this->hasMany(Village::class);
    }

    /**
     * Registered voters in this district.
     */
    public function voters(): HasMany
    {
        return $this->hasMany(Voter::class);
    }

    /**
     * Backward-compatible alias for votes_count.
     */
    protected function suaraMasuk(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->votes_count,
            set: fn ($value) => ['votes_count' => $value]
        );
    }
}
