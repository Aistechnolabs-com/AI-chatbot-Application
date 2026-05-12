<?php

namespace App\Models;

use App\Models\CrmContactLeadStatusOption;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmContact extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_contacts';

    protected $fillable = [
        'company_id',
        'department_id',
        'owner_id',
        'lead_status_option_id',
        'region_option_id',
        'industry_option_id',
        'source_option_id',
        'followup_option_id',
        'activity_option_id',
        'crm_company_id',
        'client_id',
        'email',
        'first_name',
        'last_name',
        'job_title',
        'form_url',
        'country_region',
        'skype',
        'mobile_phone',
        'message',
        'meeting_schedule_date',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'meeting_schedule_date' => 'date',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function leadStatusOption()
    {
        return $this->belongsTo(CrmContactLeadStatusOption::class, 'lead_status_option_id');
    }

    public function crmCompany()
    {
        return $this->belongsTo(CrmCompany::class, 'crm_company_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }
}

