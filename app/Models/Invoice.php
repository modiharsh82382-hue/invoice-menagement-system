<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'invoice_number',
        'customer_name',
        'invoice_date',
        'total_amount',
        'status',
    ];
}
