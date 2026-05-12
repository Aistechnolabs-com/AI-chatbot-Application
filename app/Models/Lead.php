<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'status',
        'project_summary',
        'source_id',
        'user_id',
    ];

    // Relationships
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function source()
    {
        return $this->belongsTo(Source::class);
    }

    public function meetings()
    {
        return $this->hasMany(Meeting::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    // Scopes
    public function scopeByStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByClient($query, $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeNotConverted($query)
    {
        return $query->whereNotIn('status', ['won', 'lost']);
    }

    public function scopeConverted($query)
    {
        return $query->whereIn('status', ['won', 'lost']);
    }

    // Accessors
    public function getMeetingCountAttribute()
    {
        return $this->meetings()->count();
    }

    public function getDaysSinceCreatedAttribute()
    {
        return $this->created_at->diffInDays(now());
    }
}
