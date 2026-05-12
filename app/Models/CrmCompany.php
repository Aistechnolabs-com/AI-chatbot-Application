<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmCompany extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_companies';

    protected $fillable = [
        'company_id',
        'department_id',
        'owner_id',
        'industry_option_id',
        'type_option_id',
        'name',
        'domain',
        'city',
        'state_region',
        'postal_code',
        'employees_count',
        'annual_revenue',
        'timezone',
        'description',
        'linkedin_url',
        'created_by',
        'updated_by',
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
}

