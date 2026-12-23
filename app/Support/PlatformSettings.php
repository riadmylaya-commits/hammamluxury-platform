<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\DB;

/** Réglages de la plateforme saisis dans l'Admin : valeur de config/hl.php surchargée par la table platform_settings, modification journalisée. */
class PlatformSettings
{
    public const MAX_PENDING_LIMIT = 20;

    /** Nombre maximal de demandes simultanément en attente pour un même client. */
    public static function maxPendingRequests(): int
    {
        $stored = DB::table('platform_settings')->where('key', 'max_pending_requests')->value('value');

        return max(1, min(self::MAX_PENDING_LIMIT, (int) ($stored ?? config('hl.max_pending_requests'))));
    }

    public static function setMaxPendingRequests(int $value): void
    {
        abort_unless((bool) auth()->user()?->isAdmin(), 403);
        abort_unless($value >= 1 && $value <= self::MAX_PENDING_LIMIT, 422);
        $old = self::maxPendingRequests();
        if ($old === $value) {
            return;
        }
        DB::table('platform_settings')->updateOrInsert(['key' => 'max_pending_requests'], ['value' => (string) $value, 'updated_by' => auth()->id(), 'updated_at' => now(), 'created_at' => now()]);
        ActivityLog::record('platform.setting_changed', null, ['key' => 'max_pending_requests', 'old' => $old, 'new' => $value], 'admin');
    }
}
