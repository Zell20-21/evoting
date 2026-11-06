<?php

namespace App\Models;

use Database\Factories\CitizenReportFactory;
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
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'district_id' => 'integer',
        'village_id' => 'integer',
    ];

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(Village::class);
    }
}
