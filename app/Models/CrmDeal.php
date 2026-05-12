<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmDeal extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_deals';

    protected $fillable = [
        'company_id',
        'department_id',
        'pipeline_id',
        'stage_id',
        'owner_id',
        'deal_type_option_id',
        'priority_option_id',
        'primary_contact_id',
        'primary_company_id',
        'name',
        'amount',
        'close_date',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'close_date' => 'date',
    ];

    public function pipeline()
    {
        return $this->belongsTo(CrmDealPipeline::class, 'pipeline_id');
    }

    public function stage()
    {
        return $this->belongsTo(CrmDealStage::class, 'stage_id');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function primaryContact()
    {
        return $this->belongsTo(CrmContact::class, 'primary_contact_id');
    }

    public function primaryCompany()
    {
        return $this->belongsTo(CrmCompany::class, 'primary_company_id');
    }

    public function lineItems()
    {
        return $this->hasMany(CrmDealLineItem::class, 'deal_id');
    }
}

