<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BorrowingItem extends Model
{
    use HasFactory;

    protected $table = 'borrowing_items';

    protected $fillable = [
        'borrowing_id',
        'commodity_id',
        'quantity',
    ];

    public function commodity()
    {
        return $this->belongsTo(Commodity::class);
    }

    public function borrowing()
    {
        return $this->belongsTo(Borrowing::class);
    }
}
