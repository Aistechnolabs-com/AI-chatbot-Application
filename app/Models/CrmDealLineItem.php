<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmDealLineItem extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_deal_line_items';

    protected $fillable = [
        'deal_id',
        'label',
        'quantity',
        'unit_price',
        'total',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function deal()
    {
        return $this->belongsTo(CrmDeal::class, 'deal_id');
    }
}

