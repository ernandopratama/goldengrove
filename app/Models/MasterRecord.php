<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

abstract class MasterRecord extends Model
{
    use HasUlids;

    public $timestamps = false;
}
