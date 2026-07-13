<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Disiarkan saat pesanan baru berhasil dibayar & masuk ke dapur.
 * Dashboard dapur & papan antrean mendengarkan channel "orders".
 */
class OrderPlaced implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order)
    {
        $this->order->loadMissing('items', 'table');
    }

    public function broadcastOn(): Channel
    {
        return new Channel('orders');
    }

    public function broadcastAs(): string
    {
        return 'order.placed';
    }

    public function broadcastWith(): array
    {
        return [
            'id'           => $this->order->id,
            'code'         => $this->order->code,
            'order_type'   => $this->order->order_type,
            'table_number' => $this->order->table?->number,
            'table_label'  => $this->order->table?->label,
            'customer_name' => $this->order->customer_name,
            'total'        => $this->order->total,
            'note'         => $this->order->note,
            'status'       => $this->order->kitchen_status,
            'created_at'   => $this->order->created_at->toIso8601String(),
            'items'        => $this->order->items->map(fn ($i) => [
                'name' => $i->name,
                'qty'  => $i->qty,
                'note' => $i->note,
            ])->values(),
        ];
    }
}
