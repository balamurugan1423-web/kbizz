<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

trait LogsActivity
{
    /**
     * Boot the trait to attach Eloquent model event listeners.
     */
    protected static function bootLogsActivity(): void
    {
        static::created(function ($model) {
            static::logActivity($model, 'created');
        });

        static::updated(function ($model) {
            static::logActivity($model, 'updated');
        });

        static::deleted(function ($model) {
            static::logActivity($model, 'deleted');
        });
    }

    /**
     * Log the model event.
     */
    protected static function logActivity($model, string $action): void
    {
        // Don't log AuditLog model itself to avoid infinite recursion
        if ($model instanceof AuditLog) {
            return;
        }

        try {
            $companyId = $model->company_id;
            $userId = null;
            $ipAddress = request()->ip();
            $userAgent = request()->userAgent();
            $impersonatedBy = null;

            if (request()->attributes->has('impersonator_id')) {
                $impersonatedBy = request()->attributes->get('impersonator_id');
            }

            if (Auth::check()) {
                $user = Auth::user();
                $userId = $user->id;
                if (!$companyId && $user->company_id) {
                    $companyId = $user->company_id;
                }
            }

            // Capture old and new values
            $oldValues = null;
            $newValues = null;

            if ($action === 'created') {
                $newValues = $model->getAttributes();
                // Strip passwords or binary fields for safety
                unset($newValues['password'], $newValues['photo'], $newValues['logo']);
            } elseif ($action === 'updated') {
                $newValues = $model->getChanges();
                $oldValues = array_intersect_key($model->getOriginal(), $newValues);
                unset($newValues['password'], $newValues['photo'], $newValues['logo']);
                unset($oldValues['password'], $oldValues['photo'], $oldValues['logo']);
            } elseif ($action === 'deleted') {
                $oldValues = $model->getOriginal();
                unset($oldValues['password'], $oldValues['photo'], $oldValues['logo']);
            }

            AuditLog::create([
                'company_id' => $companyId,
                'user_id' => $userId,
                'impersonated_by' => $impersonatedBy,
                'action' => $action,
                'model' => class_basename($model),
                'record_id' => $model->id,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_address' => $ipAddress,
                'user_agent' => $userAgent,
            ]);
        } catch (\Exception $e) {
            // Suppress log failures to avoid disrupting main application flow
            \Illuminate\Support\Facades\Log::error('Activity logging failed: ' . $e->getMessage());
        }
    }
}
