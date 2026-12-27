<?php

namespace App\Services;

use App\Models\AppSetting;

class PayrollConfigService
{
    public const SETTING_KEY = 'payroll_rules';

    /**
     * Default payroll & shift rules (matches original Stage 1–7 specification).
     *
     * @var array<string, int>
     */
    public const DEFAULT_CONFIG = [
        'night_start_hour' => 21,       // check-in >= 21:00 considered night shift
        'client_day_base' => 175000,    // 9 hours incl. 1h break
        'client_night_base' => 210000,  // 9 hours incl. 1h break
        'client_day_ot' => 19400,       // per full hour after overtime_after_hours
        'client_night_ot' => 23300,     // per full hour after overtime_after_hours
        'client_admin_fee' => 6000,     // per attendance
        'worker_base' => 150000,        // 9 hours incl. 1h break
        'worker_ot' => 15000,           // per full hour, no day/night diff
        'prorated_under_hours' => 8,    // < 8h prorated
        'overtime_after_hours' => 9,    // OT counted after 9h
        'worker_ot_from_hour' => 11,    // 10th hour is unpaid loyalty
    ];

    /**
     * Effective rules currently configured by Super Admin.
     *
     * @return array<string, int>
     */
    public function config(): array
    {
        $value = AppSetting::value(self::SETTING_KEY, self::DEFAULT_CONFIG);
        $c = is_array($value) ? array_merge(self::DEFAULT_CONFIG, $value) : self::DEFAULT_CONFIG;

        return [
            'night_start_hour' => max(0, min(23, (int) $c['night_start_hour'])),
            'client_day_base' => max(0, (int) $c['client_day_base']),
            'client_night_base' => max(0, (int) $c['client_night_base']),
            'client_day_ot' => max(0, (int) $c['client_day_ot']),
            'client_night_ot' => max(0, (int) $c['client_night_ot']),
            'client_admin_fee' => max(0, (int) $c['client_admin_fee']),
            'worker_base' => max(0, (int) $c['worker_base']),
            'worker_ot' => max(0, (int) $c['worker_ot']),
            'prorated_under_hours' => max(1, (int) $c['prorated_under_hours']),
            'overtime_after_hours' => max(1, (int) $c['overtime_after_hours']),
            'worker_ot_from_hour' => max(2, (int) $c['worker_ot_from_hour']),
        ];
    }
}
