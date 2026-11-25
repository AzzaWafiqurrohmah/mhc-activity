<?php

// app/Models/OnlineSaleItem.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OnlineSaleItem extends Model
{
    protected $fillable = ['online_sale_id', 'product_id', 'product_barcode', 'product_name', 'quantity', 'price'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'price' => 'integer'];
    }

    public function sale()
    {
        return $this->belongsTo(OnlineSale::class, 'online_sale_id');
    }
}