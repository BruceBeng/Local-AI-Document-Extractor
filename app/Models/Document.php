<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = ['filename', 'file_path', 'status', 'progress', 'error_message'];

    public function extraction()
    {
        return $this->hasOne(Extraction::class);
    }
}
