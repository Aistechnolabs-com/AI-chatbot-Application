<?php

namespace App\Observers;

use App\Models\General;
use App\Models\Client;
use App\Models\AiLog;
use Illuminate\Support\Facades\Auth;

class AiLogObserver
{
    /**
     * Handle events for General model
     */
    public function updated($model)
    {        
        $user = Auth::user();
        $userId = $user ? $user->id : null;
        $ipV4V6 = collect(explode(',', request()->header('X-Forwarded-For')))->first();

        $ip = ($ipV4V6 != null) ? $ipV4V6: request()->ip();
                
        // Global AI Logging (General Model)
        if ($model instanceof General) {
            if ($model->isDirty('global_ai_enabled')) {
                AiLog::create([
                    'user_id' => $userId,
                    'action' => 'Global AI',
                    'description' => $model->global_ai_enabled ? 'Enabled Global AI' : 'Disabled Global AI',
                    'target_model' => General::class,
                    'target_id' => $model->id,
                    'old_value' => json_encode(['global_ai_enabled' => $model->getOriginal('global_ai_enabled')]),
                    'new_value' => json_encode(['global_ai_enabled' => $model->global_ai_enabled]),
                    'ip_address' => $ip,
                ]);
            }
        }

        // Individual AI & AI Follow Up Logging (Client Model)
        if ($model instanceof Client) {
            // Individual AI
            if ($model->isDirty('is_ai_active')) {
                AiLog::create([
                    'user_id' => $userId,
                    'action' => 'Individual AI',
                    'description' => ($model->is_ai_active ? 'Enabled' : 'Disabled') . " AI for client {$model->name}",
                    'target_model' => Client::class,
                    'target_id' => $model->id,
                    'old_value' => json_encode(['is_ai_active' => $model->getOriginal('is_ai_active')]),
                    'new_value' => json_encode(['is_ai_active' => $model->is_ai_active]),
                    'ip_address' => $ip,
                ]);
            }

            // AI Follow Up
            if ($model->isDirty('ai_followup')) {
                AiLog::create([
                    'user_id' => $userId,
                    'action' => 'AI Follow Up',
                    'description' => ($model->ai_followup ? 'Enabled' : 'Disabled') . " AI Follow Up for client {$model->name}",
                    'target_model' => Client::class,
                    'target_id' => $model->id,
                    'old_value' => json_encode(['ai_followup' => $model->getOriginal('ai_followup')]),
                    'new_value' => json_encode(['ai_followup' => $model->ai_followup]),
                    'ip_address' => $ip,
                ]);
            }
        }
    }
}
