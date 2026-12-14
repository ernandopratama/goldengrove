<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class ReminderLog extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $table = 'reminder_log';

    protected $fillable = ['kind', 'channel', 'customer_id', 'session_id', 'invoice_id', 'message', 'sent_by', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }
}
