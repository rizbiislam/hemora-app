<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Database-backed application settings controllable from the Super Admin dashboard.
 */
class SiteSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'type', 'updated_by'];

    public const DEFAULTS = [
        'site_name' => 'RoktoDesk',
        'site_slogan_bn' => 'এক ফোঁটা রক্ত, একটি নতুন জীবন — মানবতার সেতু',
        'site_slogan_en' => 'Every drop connects a life — Safe, verified blood coordination',
        'dev_footprint' => 'Powered by AeroTech',
        'brand_color' => '#c81e2b',
        'donation_interval_days' => '90',
        'chat_retention_days' => '3',
        'rate_limit_login_per_min' => '6',
        'rate_limit_register_per_min' => '4',
        'rate_limit_chat_per_min' => '20',
        'rate_limit_report_per_min' => '5',
        'allow_public_registration' => '1',
        'require_id_verification' => '1',
    ];

    public static function getValue(string $key, ?string $fallback = null): string
    {
        $default = $fallback ?? (self::DEFAULTS[$key] ?? '');

        try {
            $all = Cache::remember('roktodesk.site_settings', 300, function (): array {
                return self::query()->pluck('value', 'key')->all();
            });

            return isset($all[$key]) && $all[$key] !== '' ? (string) $all[$key] : $default;
        } catch (Throwable) {
            return $default;
        }
    }

    public static function getInt(string $key, int $min = 1, int $max = 3650): int
    {
        $raw = (int) self::getValue($key);

        return max($min, min($max, $raw));
    }

    public static function getBool(string $key): bool
    {
        return self::getValue($key) === '1';
    }

    public static function setMany(array $pairs, ?int $actorId = null): void
    {
        foreach ($pairs as $key => $value) {
            self::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $value,
                    'type' => is_bool($value) ? 'boolean' : (is_int($value) ? 'integer' : 'string'),
                    'updated_by' => $actorId,
                ]
            );
        }

        Cache::forget('roktodesk.site_settings');
    }
}
