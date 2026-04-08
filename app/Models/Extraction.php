<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Extraction extends Model
{
    protected $fillable = ['document_id', 'extracted_json'];

    protected $casts = [
        'extracted_json' => 'array',
    ];

    public function document()
    {
        return $this->belongsTo(Document::class);
    }
}
