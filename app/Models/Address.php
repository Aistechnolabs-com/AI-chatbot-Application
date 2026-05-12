<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Address extends Model
{
    use HasFactory;

    protected $fillable = [
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'zip_code',
        'country_id',
    ];

    // Relationships
    public function country()
    {
        return $this->belongsTo(Country::class);
    }

    public function clients()
    {
        return $this->hasMany(Client::class);
    }

    // Scopes
    public function scopeByCountry($query, $countryId)
    {
        return $query->where('country_id', $countryId);
    }

    // Accessors
    public function getFullAddressAttribute()
    {
        $parts = [];

        if ($this->address_line_1) {
            $parts[] = $this->address_line_1;
        }

        if ($this->address_line_2) {
            $parts[] = $this->address_line_2;
        }

        $cityStateZip = [];
        if ($this->city) {
            $cityStateZip[] = $this->city;
        }

        if ($this->state) {
            $cityStateZip[] = $this->state;
        }

        if ($this->zip_code) {
            $cityStateZip[] = $this->zip_code;
        }

        if (!empty($cityStateZip)) {
            $parts[] = implode(', ', $cityStateZip);
        }

        if ($this->country) {
            $parts[] = $this->country->name;
        }

        return implode("\n", $parts);
    }

    public function getFormattedAddressAttribute()
    {
        return $this->full_address;
    }
}
