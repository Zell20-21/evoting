<?php

namespace App\Models;

use Database\Factories\CitizenReportFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenReport extends Model
{
    /** @use HasFactory<CitizenReportFactory> */
    use HasFactory;

    protected $fillable = [
        'nik',
        'name',
        'address',
        'district_id',
        'village_id',
        'origin_region',
        'status',
        'decision_reason',
        'decided_by',
        'decided_at',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'district_id' => 'integer',
        'village_id' => 'integer',
        'decided_at' => 'datetime',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }

    /**
     * Masked NIK for privacy (first 6 + last 4 digits visible).
     */
    protected function maskedNik(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->nik
                ? substr((string) $this->nik, 0, 6).'******'.substr((string) $this->nik, -4)
                : '-',
        );
    }
}
