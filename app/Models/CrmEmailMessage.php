<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmEmailMessage extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'crm_email_messages';

    protected $fillable = [
        'thread_id',
        'direction',
        'from_email',
        'to_emails',
        'body_text',
        'body_html',
        'sent_at',
        'provider_message_id',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function thread()
    {
        return $this->belongsTo(CrmEmailThread::class, 'thread_id');
    }
}

