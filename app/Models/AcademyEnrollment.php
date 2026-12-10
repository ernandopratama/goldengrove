<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class AcademyEnrollment extends Model
{
    use HasUlids;

    protected $fillable = ['customer_id', 'plan_id', 'batch_label', 'starts_on', 'ends_on', 'quota', 'agreed_price', 'rule_ids'];

    protected function casts(): array
    {
        return ['quota' => 'integer', 'agreed_price' => 'integer', 'rule_ids' => 'array'];
    }
}
