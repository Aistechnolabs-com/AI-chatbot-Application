<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmDealStage extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_deal_stages';

    protected $fillable = [
        'company_id',
        'department_id',
        'pipeline_id',
        'label',
        'internal_name',
        'is_won',
        'is_lost',
        'probability',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_won' => 'boolean',
        'is_lost' => 'boolean',
        'probability' => 'integer',
    ];

    public function pipeline()
    {
        return $this->belongsTo(CrmDealPipeline::class, 'pipeline_id');
    }
}

