<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Sound extends Model
{
    protected $fillable = ['name', 'description', 'file'];

    protected $table = 'sounds';

    protected $appends = ['file_url'];

    public function getFileUrlAttribute()
    {
        return Storage::url($this->file);
    }
}
