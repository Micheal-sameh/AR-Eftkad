<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegularCallLog extends Model
{
    protected $fillable = ['regular_call_id', 'called_by', 'outcome', 'note'];
}
