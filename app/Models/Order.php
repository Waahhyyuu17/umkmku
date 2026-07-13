<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'dining_table_id', 'order_type', 'code', 'daily_number', 'business_date',
        'kitchen_status', 'payment_status', 'payment_method',
        'total', 'customer_name', 'note',
        'paid_at', 'cooking_at', 'done_at', 'called_at', 'call_count', 'picked_up_at',
    ];

    protected $casts = [
        'business_date' => 'date',
        'paid_at'       => 'datetime',
        'cooking_at'    => 'datetime',
        'done_at'       => 'datetime',
        'called_at'     => 'datetime',
        'picked_up_at'  => 'datetime',
    ];

    public const KITCHEN_STATUSES = [
        'pending' => 'Belum dibuat',
        'cooking' => 'Sedang dibuat',
        'done'    => 'Selesai',
    ];

    public const ORDER_TYPES = [
        'dine_in'  => 'Makan di Meja',
        'takeaway' => 'Bawa Pulang',
    ];

    public function table()
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function kitchenStatusLabel(): string
    {
        return self::KITCHEN_STATUSES[$this->kitchen_status] ?? $this->kitchen_status;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isTakeaway(): bool
    {
        return $this->order_type === 'takeaway';
    }
}
