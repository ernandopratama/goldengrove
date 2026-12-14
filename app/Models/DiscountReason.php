<?php

namespace App\Models;

class DiscountReason extends MasterRecord
{
    protected $table = 'discount_reasons';

    protected $fillable = ['id', 'name'];
}
