<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Helpers\SummaryFormatter;

class ConversationSummary extends Model
{
    protected $fillable = ['conversation_id', 'summary', 'client_id', 'user_id'];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getFormattedSummaryAttribute()
    {
        return SummaryFormatter::formatSummary($this->summary);
    }
}
