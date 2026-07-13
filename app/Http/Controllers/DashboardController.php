<?php

namespace App\Http\Controllers;

use App\Events\OrderCalled;
use App\Events\OrderPickedUp;
use App\Events\OrderStatusUpdated;
use App\Models\Order;

class DashboardController extends Controller
{
    /**
     * Layar DAPUR: kartu pesanan aktif (pending/cooking) + panel
     * "siap diambil" untuk takeaway yang sudah selesai tapi belum diambil.
     */
    public function kitchen()
    {
        $orders = Order::with(['items', 'table'])
            ->whereDate('business_date', now()->toDateString())
            ->where('payment_status', 'paid')
            ->whereIn('kitchen_status', ['pending', 'cooking'])
            ->orderBy('daily_number')
            ->get();

        $readyForPickup = Order::with('table')
            ->whereDate('business_date', now()->toDateString())
            ->where('payment_status', 'paid')
            ->where('order_type', 'takeaway')
            ->where('kitchen_status', 'done')
            ->whereNull('picked_up_at')
            ->orderBy('daily_number')
            ->get();

        return view('dashboard.kitchen', compact('orders', 'readyForPickup'));
    }

    /**
     * Papan ANTREAN: tampilan pasif untuk ditonton pelanggan — cuma
     * menunjukkan mana yang masuk, sedang disiapkan, dan sudah selesai.
     * Tidak ada tombol aksi di sini.
     */
    public function queue()
    {
        $orders = Order::with('table')
            ->whereDate('business_date', now()->toDateString())
            ->where('payment_status', 'paid')
            ->orderBy('daily_number')
            ->get();

        $masuk      = $orders->where('kitchen_status', 'pending')->values();
        $disiapkan  = $orders->where('kitchen_status', 'cooking')->values();
        $selesai    = $orders->where('kitchen_status', 'done')->sortByDesc('done_at')->take(12)->values();

        return view('dashboard.queue', compact('masuk', 'disiapkan', 'selesai'));
    }

    /**
     * Majukan status: pending -> cooking -> done. Disiarkan ke semua layar.
     */
    public function advance(Order $order)
    {
        $next = match ($order->kitchen_status) {
            'pending' => 'cooking',
            'cooking' => 'done',
            default   => 'done',
        };

        $order->update([
            'kitchen_status' => $next,
            'cooking_at'     => $next === 'cooking' ? now() : $order->cooking_at,
            'done_at'        => $next === 'done' ? now() : $order->done_at,
        ]);

        OrderStatusUpdated::dispatch($order);

        return response()->json([
            'id'     => $order->id,
            'status' => $order->kitchen_status,
        ]);
    }

    /**
     * Kembalikan status satu langkah (kalau staf salah pencet).
     */
    public function revert(Order $order)
    {
        $prev = match ($order->kitchen_status) {
            'done'    => 'cooking',
            'cooking' => 'pending',
            default   => 'pending',
        };

        $order->update(['kitchen_status' => $prev]);
        OrderStatusUpdated::dispatch($order);

        return response()->json(['id' => $order->id, 'status' => $order->kitchen_status]);
    }

    /**
     * Panggil pelanggan takeaway dari dashboard DAPUR: umumkan nomor
     * pesanan lewat suara di papan antrean. Bisa ditekan berkali-kali.
     */
    public function call(Order $order)
    {
        $order->update([
            'called_at'  => now(),
            'call_count' => $order->call_count + 1,
        ]);

        OrderCalled::dispatch($order);

        return response()->json(['id' => $order->id, 'call_count' => $order->call_count]);
    }

    /**
     * Tandai pesanan takeaway sudah diambil pelanggan — hilang dari
     * panel "Siap Diambil" di semua layar dapur.
     */
    public function pickup(Order $order)
    {
        $order->update(['picked_up_at' => now()]);

        OrderPickedUp::dispatch($order);

        return response()->json(['id' => $order->id]);
    }
}
