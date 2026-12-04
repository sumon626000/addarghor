<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrivateReport extends Model
{
    public $timestamps = false;

    protected $hidden = ['snapshot', 'reason'];
}
