<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoldItem extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'loan_id',
        'item_name',
        'weight',
        'purity',
        'description',
    ];

    public function loan()
    {
        return $this->belongsTo(GoldLoan::class, 'loan_id');
    }
}
