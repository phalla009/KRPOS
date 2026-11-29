<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiChatLog extends Model
{
    protected $fillable = [
        'user_id', 'question', 'answer', 'tools_used',
        'input_tokens', 'output_tokens', 'duration_ms', 'error',
    ];

    protected $casts = [
        'tools_used' => 'array',
    ];
}