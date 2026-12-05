<?php

declare(strict_types=1);

namespace App\Modules\Audit\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ActivityLogger
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'remember_token',
        'secret',
        'api_key',
    ];

    /**
     * Catat satu aksi ke activity_logs (kepatuhan UU PDP).
     * Otomatis membersihkan field sensitif (password/token).
     *
     * @param  array<string, mixed>  $properties  mis. ['old' => [...], 'new' => [...]]
     */
    public function log(
        string $logName,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?Authenticatable $causer = null,
    ): void {
        $causer ??= Auth::user();

        // Sanitasi field sensitif secara rekursif
        $sanitizedProperties = $this->sanitize($properties);

        try {
            $encodedProperties = $sanitizedProperties === []
                ? null
                : json_encode($sanitizedProperties, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Throwable) {
            $encodedProperties = json_encode(['error' => 'Unserializable properties payload']);
        }

        $ip = request()->ip();
        $ip = is_string($ip) && $ip !== '' ? substr($ip, 0, 45) : null;

        DB::table('activity_logs')->insert([
            'log_name' => $logName,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'causer_type' => $causer instanceof Model ? $causer->getMorphClass() : null,
            'causer_id' => $causer instanceof Model ? $causer->getKey() : $causer?->getAuthIdentifier(),
            'properties' => $encodedProperties,
            'ip_address' => $ip,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function sanitize(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $result[$key] = $this->sanitize($value);
            } else {
                $result[$key] = $value;
            }
        }

        return $result;
    }
}
