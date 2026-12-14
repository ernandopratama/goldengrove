<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class BallboyShift extends Model
{
    use HasUlids;

    public $timestamps = false;

    protected $fillable = ['staff_id', 'shift_date', 'start_time', 'end_time'];
}
