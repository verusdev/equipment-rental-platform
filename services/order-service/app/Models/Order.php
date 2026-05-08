<?php declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Order extends BaseModel
{
    use HasUuids;

    protected $table = 'orders';

    protected $fillable = [
        'id',
        'user_id',
        'equipment_id',
        'start_date',
        'end_date',
        'total_price',
        'currency',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'total_price' => 'decimal:2',
        'status' => 'string',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function getStatusOptions(): array
    {
        return [
            'pending',
            'confirmed',
            'active',
            'completed',
            'cancelled',
        ];
    }
}
