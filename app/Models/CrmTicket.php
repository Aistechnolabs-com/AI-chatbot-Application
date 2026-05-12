<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmTicket extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_tickets';

    protected $fillable = [
        'company_id',
        'department_id',
        'pipeline_id',
        'status_option_id',
        'source_option_id',
        'priority_option_id',
        'owner_id',
        'contact_id',
        'crm_company_id',
        'deal_id',
        'name',
        'description',
        'created_by',
        'updated_by',
    ];

    public function pipeline()
    {
        return $this->belongsTo(CrmTicketPipeline::class, 'pipeline_id');
    }

    public function statusOption()
    {
        return $this->belongsTo(CrmTicketStatusOption::class, 'status_option_id');
    }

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
}

