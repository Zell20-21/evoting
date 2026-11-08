<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ElectionSetting extends Model
{
    use HasFactory;

    public const PHASE_DRAFT = 'Draft';

    public const PHASE_BERLANGSUNG = 'Berlangsung';

    public const PHASE_SELESAI = 'Selesai';

    public const PHASE_HASIL_DIUMUMKAN = 'Hasil Diumumkan';

    public const PHASES = [
        self::PHASE_DRAFT,
        self::PHASE_BERLANGSUNG,
        self::PHASE_SELESAI,
        self::PHASE_HASIL_DIUMUMKAN,
    ];

    protected $fillable = [
        'title',
        'current_phase',
        'is_results_published',
        'published_at',
        'phase_updated_at',
        'total_dpt',
        'total_tps',
    ];

    protected $casts = [
        'is_results_published' => 'boolean',
        'published_at' => 'datetime',
        'phase_updated_at' => 'datetime',
        'total_dpt' => 'integer',
        'total_tps' => 'integer',
    ];

    /**
     * Get the active singleton ElectionSetting instance.
     *
     * Reads row id=1 directly instead of firstOrCreate(['id' => 1]):
     * firstOrCreate only uses its attribute array as lookup — the INSERT
     * it performs when the row is absent does not pin the id, so on a
     * database where AUTO_INCREMENT has advanced it silently created a
     * new row on every cold request (id 2, 3, 4...), duplicating settings.
     * find(1) below cannot create rows; the guarded create only ever
     * targets id=1 explicitly.
     */
    public static function current(): self
    {
        $setting = static::query()->find(1);

        if ($setting) {
            return $setting;
        }

        return static::query()->forceCreate([
            'id' => 1,
            'title' => 'Pemilihan Kepala Desa dan Wakil Kepala Desa Kabupaten Bogor',
            'current_phase' => self::PHASE_DRAFT,
            'is_results_published' => false,
            'published_at' => null,
            'phase_updated_at' => now(),
            'total_dpt' => 3889441,
            'total_tps' => 15288,
        ]);
    }

    /**
     * Determine if current phase is Draft.
     */
    public function isDraft(): bool
    {
        return strcasecmp($this->current_phase, self::PHASE_DRAFT) === 0;
    }

    /**
     * Determine if voting is currently active (Berlangsung).
     */
    public function isVotingActive(): bool
    {
        return strcasecmp($this->current_phase, self::PHASE_BERLANGSUNG) === 0;
    }

    /**
     * Determine if election is concluded (Selesai).
     */
    public function isClosed(): bool
    {
        return strcasecmp($this->current_phase, self::PHASE_SELESAI) === 0;
    }

    /**
     * Determine if election results are officially announced (Hasil Diumumkan).
     */
    public function isAnnounced(): bool
    {
        return strcasecmp($this->current_phase, self::PHASE_HASIL_DIUMUMKAN) === 0;
    }

    /**
     * Check if transitioning to target phase is allowed.
     */
    public function canTransitionTo(string $targetPhase): bool
    {
        $normalizedCurrent = $this->normalizePhase($this->current_phase);
        $normalizedTarget = $this->normalizePhase($targetPhase);

        if ($normalizedCurrent === $normalizedTarget) {
            return true;
        }

        return match ($normalizedCurrent) {
            self::PHASE_DRAFT => $normalizedTarget === self::PHASE_BERLANGSUNG,
            self::PHASE_BERLANGSUNG => in_array($normalizedTarget, [self::PHASE_SELESAI, self::PHASE_DRAFT], true),
            self::PHASE_SELESAI => in_array($normalizedTarget, [self::PHASE_HASIL_DIUMUMKAN, self::PHASE_BERLANGSUNG, self::PHASE_DRAFT], true),
            self::PHASE_HASIL_DIUMUMKAN => in_array($normalizedTarget, [self::PHASE_SELESAI, self::PHASE_DRAFT], true),
            default => true,
        };
    }

    /**
     * Normalize phase name string to standard Title Case.
     */
    public static function normalizePhase(string $phase): string
    {
        $cleaned = trim(strtolower($phase));

        return match ($cleaned) {
            'draft' => self::PHASE_DRAFT,
            'berlangsung' => self::PHASE_BERLANGSUNG,
            'selesai' => self::PHASE_SELESAI,
            'hasil diumumkan', 'hasil_diumumkan' => self::PHASE_HASIL_DIUMUMKAN,
            default => $phase,
        };
    }
}
