<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmTask extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_tasks';

    protected $fillable = [
        'company_id',
        'department_id',
        'assigned_to',
        'title',
        'description',
        'status',
        'priority',
        'due_at',
        'related_type',
        'related_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'due_at' => 'datetime',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }
}

