<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class AppSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value', 'updated_by'];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function value(string $key, mixed $default = null): mixed
    {
        // Cache only the raw scalar value: Laravel 13 disables object serialization in cache
        // (config/cache.php: serializable_classes => false), so caching an Eloquent model
        // produces an __PHP_Incomplete_Class on subsequent requests.
        $raw = Cache::rememberForever('app_setting:'.$key, fn () => static::find($key)?->value);

        if ($raw === null) {
            return $default;
        }

        $decoded = json_decode($raw, true);
        return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
    }

    public static function setValue(string $key, mixed $value, ?int $actorUserId = null): self
    {
        $row = static::updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($value, JSON_UNESCAPED_UNICODE), 'updated_by' => $actorUserId]
        );

        Cache::forget('app_setting:'.$key);

        return $row;
    }
}
