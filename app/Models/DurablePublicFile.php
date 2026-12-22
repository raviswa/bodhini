<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DurablePublicFile extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'path',
        'contents',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'contents',
    ];
}
