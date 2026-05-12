<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmCall extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_calls';

    protected $fillable = [
        'company_id',
        'department_id',
        'owner_id',
        'contact_id',
        'crm_company_id',
        'deal_id',
        'ticket_id',
        'subject',
        'notes',
        'started_at',
        'duration_seconds',
        'direction',
        'outcome',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'duration_seconds' => 'integer',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function contact()
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function crmCompany()
    {
        return $this->belongsTo(CrmCompany::class, 'crm_company_id');
    }

    public function deal()
    {
        return $this->belongsTo(CrmDeal::class, 'deal_id');
    }

    public function ticket()
    {
        return $this->belongsTo(CrmTicket::class, 'ticket_id');
    }
}

