<?php

declare(strict_types=1);

namespace Modules\Reward\Services;

use App\Models\Setting;

/**
 * Reads reward-engine tuning from the DB-backed settings table, falling back
 * to the module config. Keeps the engine live-adjustable from the admin UI
 * (XLocalRewardSettingsController) instead of being frozen to whatever the
 * config file contained at deploy time.
 */
class XLocalRewardSettings
{
    public function get(string $key, mixed $default = null): mixed
    {
        try {
            $strDefault = is_null($default) ? null : (string) $default;
            $val = Setting::get('xlocal_reward_'.$key, $strDefault);

            return $val !== null ? $val : $default;
        } catch (\Throwable) {
            // settings table not yet migrated
            return $default;
        }
    }
}
