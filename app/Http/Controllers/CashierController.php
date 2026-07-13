<?php

namespace App\Http\Controllers;

use App\Events\OrderPlaced;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashierController extends Controller
{
    /**
     * Layar kasir: input pesanan TAKEAWAY langsung (tanpa scan QR/meja).
     * Pembayaran diselesaikan saat itu juga oleh kasir.
     */
    public function menu()
    {
        $categories = Category::with(['availableItems'])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($c) => $c->availableItems->isNotEmpty())
            ->values();

        return view('cashier.menu', compact('categories'));
    }

    /**
     * Simpan pesanan takeaway dari kasir. Karena kasir menerima
     * pembayaran langsung di tempat, pesanan otomatis berstatus "paid"
     * dan langsung masuk dapur -> siarkan OrderPlaced.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'payment_method'   => ['required', 'in:cash,qris'],
            'customer_name'    => ['required', 'string', 'max:60'],
            'note'             => ['nullable', 'string', 'max:255'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.id'       => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.qty'      => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.note'     => ['nullable', 'string', 'max:120'],
        ]);

        $order = DB::transaction(function () use ($data) {
            $today = now()->toDateString();

            $lastNumber = Order::whereDate('business_date', $today)
                ->lockForUpdate()
                ->max('daily_number') ?? 0;
            $number = $lastNumber + 1;

            $order = Order::create([
                'dining_table_id' => null,
                'order_type'      => 'takeaway',
                'code'            => str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'daily_number'    => $number,
                'business_date'   => $today,
                'kitchen_status'  => 'pending',
                'payment_status'  => 'paid',
                'payment_method'  => $data['payment_method'],
                'paid_at'         => now(),
                'customer_name'   => $data['customer_name'] ?? null,
                'note'            => $data['note'] ?? null,
                'total'           => 0,
            ]);

            $total = 0;
            foreach ($data['items'] as $row) {
                $menu = MenuItem::where('is_available', true)->findOrFail($row['id']);
                $subtotal = $menu->price * $row['qty'];
                $total += $subtotal;

                OrderItem::create([
                    'order_id'     => $order->id,
                    'menu_item_id' => $menu->id,
                    'name'         => $menu->name,
                    'price'        => $menu->price,
                    'qty'          => $row['qty'],
                    'subtotal'     => $subtotal,
                    'note'         => $row['note'] ?? null,
                ]);
            }

            $order->update(['total' => $total]);

            return $order;
        });

        $order->load(['items', 'table']);

        OrderPlaced::dispatch($order);

        return response()->json([
            'order_id'     => $order->id,
            'invoice_html' => view('partials.invoice', ['order' => $order])->render(),
        ]);
    }
}
