<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use BelongsToUser, HasFactory;

    protected $fillable = [
        'product_name',
        'sku',
        'category',
        'price',
        'stock_quantity',
        'description',
    ];
}
