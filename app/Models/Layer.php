<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Layer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'title',
        'project',
        'workspace',
        'datastore',
        'is_published',
        'is_public',
        'abstract',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_public'    => 'boolean',
    ];

    public function users()
    {
        return $this->belongsToMany(User::class)
                    ->withPivot('allowed_columns')
                    ->withTimestamps();
    }
}