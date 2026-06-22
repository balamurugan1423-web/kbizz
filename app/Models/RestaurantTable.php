<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToTenant;

class RestaurantTable extends Model
{
    use BelongsToTenant;

    protected $table = 'restaurant_tables';

    protected $fillable = [
        'company_id',
        'table_no',
        'capacity',
        'status',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class, 'table_id');
    }
}
