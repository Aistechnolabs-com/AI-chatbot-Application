<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmTicketStatusOption extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_ticket_status_options';

    protected $fillable = [
        'company_id',
        'department_id',
        'label',
        'internal_name',
        'sort_order',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}

