<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Village extends Model
{
    use HasFactory;

    protected $fillable = [
        'district_id',
        'name',
        'code',
        'lat',
        'lng',
        'total_dpt',
        'votes_count',
        'persentase',
        'status',
    ];

    protected $casts = [
        'district_id' => 'integer',
        'total_dpt' => 'integer',
        'votes_count' => 'integer',
        'persentase' => 'float',
        'lat' => 'float',
        'lng' => 'float',
    ];

    /**
     * District (Kecamatan) this village belongs to.
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * Polling stations in this village.
     */
    public function pollingStations(): HasMany
    {
        return $this->hasMany(PollingStation::class);
    }

    /**
     * Registered voters in this village.
     */
    public function voters(): HasMany
    {
        return $this->hasMany(Voter::class);
    }

    /**
     * Candidate pairs (Kades & Wakades) registered for this village.
     */
    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class)->orderBy('ballot_number');
    }

    /**
     * Cast votes in this village.
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Participation percentage attribute calculated dynamically or from column.
     */
    protected function participationPercentage(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->total_dpt > 0) {
                    return round(($this->votes_count / $this->total_dpt) * 100, 2);
                }

                return (float) $this->persentase;
            }
        );
    }
}

