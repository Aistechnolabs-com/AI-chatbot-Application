<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CountryCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'country_id',
        'dial_code',
        'flag_emoji',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get the country that owns the country code
     */
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    /**
     * Get all clients using this country code
     */
    public function clients()
    {
        return $this->hasMany(Client::class);
    }

    /**
     * Scope to get only active country codes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get formatted display text (e.g., "🇺🇸 United States (+1)")
     */
    public function getDisplayTextAttribute()
    {
        $flag = $this->flag_emoji ? $this->flag_emoji . ' ' : '';
        return $flag . $this->country->name . ' (' . $this->dial_code . ')';
    }
}
