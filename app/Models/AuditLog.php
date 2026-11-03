<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_name',
        'action',
        'description',
        'target_type',
        'target_id',
        'ip_address',
        'user_agent',
        'details',
        'old_values',
        'new_values',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'target_id' => 'integer',
        'details' => 'array',
        'old_values' => 'array',
        'new_values' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * User who performed the audited action.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an administrative audit log entry.
     * Supports both signature patterns:
     * 1) AuditLog::record('candidate.create', 'Created candidate pair', $candidate)
     * 2) AuditLog::record($userId, 'candidate.create', 'Created candidate pair', ...)
     */
    public static function record(
        mixed $action,
        string $description = '',
        mixed $target = null,
        ?array $details = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?int $userId = null
    ): self {
        $actualUserId = $userId;
        $actualAction = '';
        $actualDescription = $description;
        $targetType = null;
        $targetId = null;
        $actualDetails = $details;
        $actualOldValues = $oldValues;
        $actualNewValues = $newValues;

        if (is_int($action) || (is_null($action) && func_num_args() >= 3 && is_string($target))) {
            // Pattern: record(?int $userId, string $action, string $description, ?string $targetType, ...)
            $actualUserId = $action;
            $actualAction = (string) $description;
            $actualDescription = (string) $target;
            $targetType = is_string($details) ? $details : (is_object($details) ? get_class($details) : null);
            $targetId = is_numeric($oldValues) ? (int) $oldValues : (is_object($details) && method_exists($details, 'getKey') ? $details->getKey() : null);
            $actualDetails = is_array($newValues) ? $newValues : null;
            $actualOldValues = is_array($userId) ? (array) $userId : null;
        } else {
            $actualAction = (string) $action;

            if ($target instanceof Model) {
                $targetType = get_class($target);
                $targetId = $target->getKey();
            } elseif (is_string($target)) {
                $targetType = $target;
                if (is_numeric($details)) {
                    $targetId = (int) $details;
                    $actualDetails = null;
                }
            }
        }

        if (! $actualUserId && Auth::check()) {
            $actualUserId = Auth::id();
        }

        $userName = null;
        if ($actualUserId && $user = User::find($actualUserId)) {
            $userName = $user->name;
        } elseif (Auth::check()) {
            $userName = Auth::user()->name;
        } else {
            $userName = 'System Administrator';
        }

        $ip = Request::ip() ?? '127.0.0.1';
        $ua = Request::userAgent() ?? 'System / CLI';

        return static::create([
            'user_id' => $actualUserId,
            'user_name' => $userName,
            'action' => $actualAction,
            'description' => $actualDescription,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip_address' => $ip,
            'user_agent' => $ua,
            'details' => $actualDetails,
            'old_values' => $actualOldValues,
            'new_values' => $actualNewValues,
        ]);
    }
}
