<?php

namespace App\Traits;

use App\Models\ActivityLog;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Model;

trait LogsActivity
{
    /**
     * Boot the trait and register model events.
     */
    protected static function bootLogsActivity(): void
    {
        // Log when a model is created
        static::created(function (Model $model) {
            static::logModelActivity(ActivityLog::ACTION_CREATED, $model);
        });

        // Log when a model is updated
        static::updated(function (Model $model) {
            // Only log if there are actual changes (excluding timestamps)
            $changes = $model->getChanges();
            unset($changes['updated_at'], $changes['created_at']);
            
            if (!empty($changes)) {
                static::logModelActivity(ActivityLog::ACTION_UPDATED, $model);
            }
        });

        // Log when a model is deleted
        static::deleted(function (Model $model) {
            static::logModelActivity(ActivityLog::ACTION_DELETED, $model);
        });

        // Log when a soft-deleted model is restored (if using SoftDeletes)
        if (method_exists(static::class, 'restored')) {
            static::restored(function (Model $model) {
                static::logModelActivity(ActivityLog::ACTION_RESTORED, $model);
            });
        }
    }

    /**
     * Log model activity.
     */
    protected static function logModelActivity(string $action, Model $model): void
    {
        // Skip if activity logging is temporarily disabled
        if (property_exists($model, 'disableActivityLog') && $model->disableActivityLog) {
            return;
        }

        $service = app(ActivityLogService::class);
        
        $oldValues = null;
        $newValues = null;
        
        switch ($action) {
            case ActivityLog::ACTION_CREATED:
                $newValues = $model->getAttributes();
                break;
                
            case ActivityLog::ACTION_UPDATED:
                $oldValues = $model->getOriginal();
                $newValues = $model->getAttributes();
                break;
                
            case ActivityLog::ACTION_DELETED:
                $oldValues = $model->getAttributes();
                break;
                
            case ActivityLog::ACTION_RESTORED:
                $newValues = $model->getAttributes();
                break;
        }

        $service->log(
            module: static::getActivityLogModule(),
            action: $action,
            entity: $model,
            oldValues: $oldValues,
            newValues: $newValues,
            excludedFields: static::getExcludedLogFields()
        );
    }

    /**
     * Get the module name for activity logging.
     * Override this in your model to specify the module.
     */
    public static function getActivityLogModule(): string
    {
        // Default: derive from model class name
        $className = class_basename(static::class);
        return strtolower($className) . 's'; // e.g., 'User' -> 'users'
    }

    /**
     * Get the entity name for activity logging.
     * Override this in your model to customize the display name.
     */
    public function getActivityLogName(): string
    {
        // Try common name attributes
        $nameAttributes = ['name', 'title', 'subject', 'company_name', 'email'];
        
        foreach ($nameAttributes as $attribute) {
            if (!empty($this->{$attribute})) {
                return $this->{$attribute};
            }
        }

        return class_basename($this) . ' #' . $this->id;
    }

    /**
     * Get fields to exclude from activity logging.
     * Override this in your model to add model-specific exclusions.
     */
    public static function getExcludedLogFields(): array
    {
        return ['updated_at', 'created_at'];
    }

    /**
     * Temporarily disable activity logging for this model instance.
     */
    public function disableActivityLogging(): self
    {
        $this->disableActivityLog = true;
        return $this;
    }

    /**
     * Re-enable activity logging for this model instance.
     */
    public function enableActivityLogging(): self
    {
        $this->disableActivityLog = false;
        return $this;
    }

    /**
     * Execute a callback without logging activity.
     */
    public static function withoutActivityLogging(callable $callback)
    {
        $instance = new static;
        $instance->disableActivityLog = true;
        
        try {
            return $callback();
        } finally {
            $instance->disableActivityLog = false;
        }
    }
}

