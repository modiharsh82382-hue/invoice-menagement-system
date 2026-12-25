<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'customer_name',
        'email',
        'phone',
        'address',
        'gst_number',
    ];
}
