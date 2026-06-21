<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Request;

class AuditService
{
    private static array $maskedFields = ['password', 'remember_token'];

    public static function log(
        string $action,
        Model|null $model,
        array $oldValues = [],
        array $newValues = []
    ): void {
        try {
            AuditLog::create([
                'user_id'        => auth()->id(),
                'action'         => $action,
                'auditable_type' => $model ? get_class($model) : null,
                'auditable_id'   => $model?->getKey(),
                'old_values'     => static::mask($oldValues) ?: null,
                'new_values'     => static::mask($newValues) ?: null,
                'ip_address'     => Request::ip(),
                'user_agent'     => Request::userAgent(),
            ]);
        } catch (\Throwable $e) {
            Log::error('AuditService: failed to write audit log', [
                'action'    => $action,
                'exception' => $e->getMessage(),
            ]);
        }
    }

    public static function logCreated(Model $model): void
    {
        static::log(
            static::actionName($model, 'created'),
            $model,
            [],
            static::mask($model->toArray()),
        );
    }

    public static function logUpdated(Model $model, array $oldValues, array $newValues): void
    {
        static::log(
            static::actionName($model, 'updated'),
            $model,
            static::mask($oldValues),
            static::mask($newValues),
        );
    }

    public static function logDeleted(Model $model): void
    {
        static::log(
            static::actionName($model, 'deleted'),
            $model,
            static::mask($model->toArray()),
            [],
        );
    }

    public static function logCustom(string $action, ?Model $model = null, array $context = []): void
    {
        static::log($action, $model, [], static::mask($context));
    }

    private static function actionName(Model $model, string $verb): string
    {
        $class = class_basename(get_class($model));
        return strtolower($class) . '.' . $verb;
    }

    private static function mask(array $values): array
    {
        foreach (static::$maskedFields as $field) {
            if (array_key_exists($field, $values)) {
                $values[$field] = '[redacted]';
            }
        }

        return $values;
    }
}
