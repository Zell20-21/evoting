<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voter extends Model
{
    use HasFactory;

    protected $fillable = [
        'district_id',
        'village_id',
        'polling_station_id',
        'nik',
        'name',
        'has_voted',
        'voted_at',
    ];

    protected $casts = [
        'district_id' => 'integer',
        'village_id' => 'integer',
        'polling_station_id' => 'integer',
        'has_voted' => 'boolean',
        'voted_at' => 'datetime',
    ];

    /**
     * District that this voter belongs to.
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    /**
     * Village that this voter belongs to.
     */
    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    /**
     * Polling station that this voter belongs to.
     */
    public function pollingStation(): BelongsTo
    {
        return $this->belongsTo(PollingStation::class);
    }

    /**
     * Masked NIK for privacy compliance (UU PDP No. 27/2022).
     */
    protected function maskedNik(): Attribute
    {
        return Attribute::make(
            get: function () {
                $len = strlen($this->nik);
                if ($len < 8) {
                    return str_repeat('*', $len);
                }

                $prefix = substr($this->nik, 0, 4);
                $suffix = substr($this->nik, -4);
                $stars = str_repeat('*', max(0, $len - 8));

                return "{$prefix}{$stars}{$suffix}";
            }
        );
    }

    /**
     * Masked citizen name (e.g. "B*** S***").
     */
    protected function maskedName(): Attribute
    {
        return Attribute::make(
            get: function () {
                $words = explode(' ', trim($this->name));
                $maskedWords = array_map(function ($word) {
                    $wLen = mb_strlen($word);
                    if ($wLen <= 2) {
                        return $word;
                    }

                    $first = mb_substr($word, 0, 1);

                    return $first.str_repeat('*', $wLen - 1);
                }, $words);

                return implode(' ', $maskedWords);
            }
        );
    }
}
