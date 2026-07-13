<?php

namespace App\Http\Controllers;

use App\Events\OrderPlaced;
use App\Models\DiningTable;
use App\Models\Order;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * Halaman pembayaran DUMMY (ganti dengan gateway asli nanti,
     * mis. Midtrans / Xendit — cukup ubah method pay()).
     */
    public function show(DiningTable $table, Order $order)
    {
        $this->guard($table, $order);

        if ($order->isPaid()) {
            return redirect()->route('order.status', ['table' => $table->token, 'order' => $order->id]);
        }

        return view('menu.payment', compact('table', 'order'));
    }

    /**
     * Simulasi pembayaran berhasil.
     * Setelah lunas, pesanan resmi masuk dapur -> siarkan OrderPlaced.
     */
    public function pay(Request $request, DiningTable $table, Order $order)
    {
        $this->guard($table, $order);

        $method = $request->input('method') === 'cashier' ? 'cashier' : 'dummy_online';

        if (! $order->isPaid()) {
            // ---- TITIK INTEGRASI GATEWAY ASLI ----
            // Di produksi: verifikasi callback/signature dari Midtrans/Xendit
            // sebelum menandai 'paid'. Sekarang kita anggap sukses.
            $order->update([
                'payment_status' => 'paid',
                'payment_method' => $method,
                'paid_at'        => now(),
            ]);

            // Pesanan masuk ke layar dapur & papan antrean (real-time)
            OrderPlaced::dispatch($order->fresh(['items', 'table']));
        }

        return redirect()->route('order.status', ['table' => $table->token, 'order' => $order->id]);
    }

    /**
     * Halaman status untuk pelanggan: nomor pesanan + progres dapur (live).
     */
    public function status(DiningTable $table, Order $order)
    {
        $this->guard($table, $order);

        $order->load('items');

        return view('menu.status', compact('table', 'order'));
    }

    private function guard(DiningTable $table, Order $order): void
    {
        abort_unless($order->dining_table_id === $table->id, 404);
    }
}
