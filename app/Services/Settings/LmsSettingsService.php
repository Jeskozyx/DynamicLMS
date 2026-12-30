<?php

namespace App\Services\Settings;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class LmsSettingsService
{
    public const CACHE_KEY = 'lms_settings_overrides';

    /** @var array<string, 'int'|'string'|'bool'> */
    private const ALLOWED_KEYS = [
        'adaptive.initial_level' => 'string',
        'adaptive.promote_to_medium_streak' => 'int',
        'adaptive.promote_to_hard_streak' => 'int',
        'adaptive.master_at_hard_streak' => 'int',
        'adaptive.demote_on_wrong_count' => 'int',
        'adaptive.demote_mode' => 'string',
        'adaptive.sync_start_level_from_profile' => 'bool',
        'adaptive.stop_for_remedial_wrong_count' => 'int',
        'mastery.mastered_min_score' => 'int',
        'mastery.developing_min_score' => 'int',
        'profile_card.enable_pes_card' => 'bool',
        'profile_card.enable_fm_card' => 'bool',
        'profile_card.default_mode' => 'string',
    ];

    /**
     * Hydrate runtime config('lms.*') with persisted Admin overrides from lms_settings.
     */
    public function applyToConfig(): void
    {
        try {
            if (! Schema::hasTable('lms_settings')) {
                return;
            }

            $overrides = Cache::rememberForever(
                self::CACHE_KEY,
                static fn (): array => DB::table('lms_settings')->pluck('value', 'key')->all()
            );
        } catch (Throwable) {
            return;
        }

        foreach ($overrides as $key => $rawValue) {
            if (! array_key_exists($key, self::ALLOWED_KEYS)) {
                continue;
            }

            config()->set("lms.{$key}", $this->castValue(self::ALLOWED_KEYS[$key], (string) $rawValue));
        }
    }

    /**
     * @param  array<string, int|string|bool>  $values
     */
    public function saveMany(array $values): void
    {
        $now = Carbon::now();

        DB::transaction(function () use ($values, $now): void {
            foreach ($values as $key => $value) {
                if (! array_key_exists($key, self::ALLOWED_KEYS)) {
                    continue;
                }

                $stringValue = is_bool($value) ? ($value ? '1' : '0') : (string) $value;

                DB::table('lms_settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => $stringValue, 'created_at' => $now, 'updated_at' => $now]
                );

                config()->set("lms.{$key}", $this->castValue(self::ALLOWED_KEYS[$key], $stringValue));
            }
        });

        Cache::forget(self::CACHE_KEY);
    }

    public function resetToDefaults(): void
    {
        if (Schema::hasTable('lms_settings')) {
            DB::table('lms_settings')->delete();
        }

        Cache::forget(self::CACHE_KEY);

        /** @var array<string, mixed> $defaults */
        $defaults = require config_path('lms.php');
        config()->set('lms', $defaults);
    }

    /**
     * @param  list<string>  $prefixes
     */
    public function resetPrefixes(array $prefixes): void
    {
        $matchingKeys = array_values(array_filter(
            array_keys(self::ALLOWED_KEYS),
            static function (string $key) use ($prefixes): bool {
                foreach ($prefixes as $prefix) {
                    if (str_starts_with($key, $prefix)) {
                        return true;
                    }
                }

                return false;
            }
        ));

        if ($matchingKeys === []) {
            return;
        }

        if (Schema::hasTable('lms_settings')) {
            DB::table('lms_settings')->whereIn('key', $matchingKeys)->delete();
        }

        Cache::forget(self::CACHE_KEY);

        /** @var array<string, mixed> $defaults */
        $defaults = require config_path('lms.php');

        foreach ($matchingKeys as $key) {
            config()->set("lms.{$key}", data_get($defaults, $key));
        }
    }

    public function hasCustomOverrides(?string $prefix = null): bool
    {
        try {
            if (! Schema::hasTable('lms_settings')) {
                return false;
            }

            $query = DB::table('lms_settings');
            if ($prefix !== null) {
                $query->where('key', 'like', $prefix.'%');
            }

            return $query->exists();
        } catch (Throwable) {
            return false;
        }
    }

    private function castValue(string $type, string $value): int|string|bool
    {
        return match ($type) {
            'int' => (int) $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            default => $value,
        };
    }
}
