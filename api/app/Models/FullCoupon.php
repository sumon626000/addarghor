<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FullCoupon extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'percentage', 'limit', 'starts_at', 'ends_at', 'active'];
}
