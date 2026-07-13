<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Disiarkan saat staf menekan tombol "Panggil" untuk pesanan takeaway
 * yang sudah siap. Papan antrean mengumumkan nomor pesanan lewat suara.
 */
class OrderCalled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Order $order) {}

    public function broadcastOn(): Channel
    {
        return new Channel('orders');
    }

    public function broadcastAs(): string
    {
        return 'order.called';
    }

    public function broadcastWith(): array
    {
        return [
            'id'         => $this->order->id,
            'code'       => $this->order->code,
            'call_count' => $this->order->call_count,
        ];
    }
}
