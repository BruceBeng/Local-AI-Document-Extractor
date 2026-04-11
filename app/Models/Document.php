<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = [
        'filename', 
        'file_path', 
        'status', 
        'progress', 
        'error_message', 
        'extraction_schema', 
        'extraction_rules'
    ];

    protected $casts = [
        'extraction_rules' => 'array',
    ];

    public function extraction()
    {
        return $this->hasOne(Extraction::class);
    }
}
