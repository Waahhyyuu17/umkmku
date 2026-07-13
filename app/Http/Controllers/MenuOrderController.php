<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuOrderController extends Controller
{
    /**
     * Halaman menu yang dibuka pelanggan setelah scan QR di mejanya.
     * URL: /m/{token}
     */
    public function show(DiningTable $table)
    {
        abort_unless($table->is_active, 404);

        $categories = Category::with(['availableItems'])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn ($c) => $c->availableItems->isNotEmpty())
            ->values();

        return view('menu.index', compact('table', 'categories'));
    }

    /**
     * Pelanggan mengirim keranjang -> buat pesanan (belum dibayar),
     * lalu diarahkan ke halaman pembayaran.
     */
    public function store(Request $request, DiningTable $table)
    {
        $data = $request->validate([
            'customer_name'    => ['nullable', 'string', 'max:60'],
            'note'             => ['nullable', 'string', 'max:255'],
            'items'            => ['required', 'array', 'min:1'],
            'items.*.id'       => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.qty'      => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.note'     => ['nullable', 'string', 'max:120'],
        ]);

        $order = DB::transaction(function () use ($data, $table) {
            $today = now()->toDateString();

            // Nomor antrean reset tiap hari (per business_date)
            $lastNumber = Order::whereDate('business_date', $today)
                ->lockForUpdate()
                ->max('daily_number') ?? 0;
            $number = $lastNumber + 1;

            $order = Order::create([
                'dining_table_id' => $table->id,
                'order_type'      => 'dine_in',
                'code'            => str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'daily_number'    => $number,
                'business_date'   => $today,
                'kitchen_status'  => 'pending',
                'payment_status'  => 'unpaid',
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

        return redirect()->route('payment.show', ['table' => $table->token, 'order' => $order->id]);
    }
}
