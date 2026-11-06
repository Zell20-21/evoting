<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Candidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'village_id',
        'ballot_number',
        'bupati_name',
        'vice_bupati_name',
        'photo_path',
        'vision',
        'mission',
        'votes_count',
        'vote_percentage',
        'is_active',
    ];

    protected $casts = [
        'village_id' => 'integer',
        'ballot_number' => 'integer',
        'votes_count' => 'integer',
        'vote_percentage' => 'float',
        'is_active' => 'boolean',
    ];

    /**
     * Village this candidate belongs to (if village-level election).
     */
    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    /**
     * Cast votes for this candidate.
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Calon Kepala Desa name alias.
     */
    public function getKadesNameAttribute(): string
    {
        return $this->bupati_name ?? '';
    }

    public function setKadesNameAttribute($value): void
    {
        $this->attributes['bupati_name'] = $value;
    }

    /**
     * Calon Wakil Kepala Desa name alias.
     */
    public function getWakadesNameAttribute(): string
    {
        return $this->vice_bupati_name ?? '';
    }

    public function setWakadesNameAttribute($value): void
    {
        $this->attributes['vice_bupati_name'] = $value;
    }

    /**
     * Scope query to candidates of a specific village.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeForVillage(Builder $query, ?int $villageId): Builder
    {
        if ($villageId) {
            return $query->where('village_id', $villageId);
        }

        return $query->whereNull('village_id');
    }

    /**
     * Scope query to order by ballot number ascending.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('ballot_number', 'asc');
    }

    /**
     * Scope query to only active candidates.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Get paired title of candidates.
     */
    protected function pairTitle(): Attribute
    {
        return Attribute::make(
            get: fn () => "{$this->bupati_name} & {$this->vice_bupati_name}"
        );
    }

    /**
     * Get accessible photo URL or institutional fallback avatar.
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->photo_path) {
                    if (str_starts_with($this->photo_path, 'http://') || str_starts_with($this->photo_path, 'https://')) {
                        return $this->photo_path;
                    }

                    if (Storage::disk('public')->exists($this->photo_path)) {
                        return asset('storage/'.$this->photo_path);
                    }

                    if (file_exists(public_path($this->photo_path))) {
                        return asset($this->photo_path);
                    }

                    if (file_exists(public_path('images/'.$this->photo_path))) {
                        return asset('images/'.$this->photo_path);
                    }
                }

                // Fallback to dedicated candidate ballot SVG crest if available
                $ballotSvg = "images/candidates/paslon-{$this->ballot_number}.svg";
                if (file_exists(public_path($ballotSvg))) {
                    return asset($ballotSvg);
                }

                return asset('images/logo-diskominfo-small.png');
            }
        );
    }
}
