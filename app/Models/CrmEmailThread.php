<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmEmailThread extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_email_threads';

    protected $fillable = [
        'company_id',
        'department_id',
        'owner_id',
        'contact_id',
        'crm_company_id',
        'deal_id',
        'ticket_id',
        'subject',
        'thread_key',
        'last_message_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function messages()
    {
        return $this->hasMany(CrmEmailMessage::class, 'thread_id');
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

