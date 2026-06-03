<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;

#[Guarded([])]
class CompanyUser extends Model
{
    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
