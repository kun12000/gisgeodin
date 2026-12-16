<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Basemap extends Model
{
    protected $fillable = ['name', 'url', 'thumbnail', 'is_active', 'order'];
}
