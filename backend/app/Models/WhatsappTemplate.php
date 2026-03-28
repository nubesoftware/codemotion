<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_templates';

    protected $fillable = [
        'name',
        'template_id_meta',
        'language',
        'category',
        'header',
        'body',
        'footer',
        'buttons',
        'variables',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'buttons' => 'array',
            'variables' => 'array',
        ];
    }
}
