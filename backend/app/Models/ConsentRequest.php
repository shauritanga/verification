<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;

#[Guarded([])]
class ConsentRequest extends Model
{
    protected function casts(): array
    {
        return [
            'requested_categories' => 'array',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }
}
