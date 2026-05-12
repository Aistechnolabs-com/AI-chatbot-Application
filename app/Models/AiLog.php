<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'description',
        'target_model',
        'target_id',
        'old_value',
        'new_value',
        'ip_address',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function target()
    {
        return $this->morphTo(__FUNCTION__, 'target_model', 'target_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class,'target_id');
    }
}
