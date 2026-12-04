<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupportTicket extends Model
{
    public const KINDS = ['question', 'complaint', 'feedback', 'bug', 'copyright'];

    public const STATUSES = ['open', 'waiting', 'resolved'];

    protected $fillable = ['user_id', 'kind', 'subject', 'body', 'book_id', 'assigned_to', 'priority', 'status', 'tag'];

    protected $hidden = ['user_id', 'assigned_to', 'tag'];
}
