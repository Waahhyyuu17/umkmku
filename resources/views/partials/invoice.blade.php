@php
    $paymentLabel = match($order->payment_method) {
        'cash' => 'Tunai',
        'qris' => 'QRIS',
        'cashier' => 'Bayar di Kasir',
        'dummy_online' => 'Online',
        default => '-',
    };
@endphp
<div class="invoice" id="invoice-content">
    <img src="{{ asset('images/logo-icon.png') }}" alt="" class="inv-logo">
    <div class="inv-brand">UmkmKu</div>
    <div class="inv-sub">Struk Pesanan</div>
    <div class="inv-line"></div>
    <div class="inv-row"><span>No. Pesanan</span><span>#{{ $order->code }}</span></div>
    <div class="inv-row"><span>Tanggal</span><span>{{ $order->created_at->format('d/m/Y H:i') }}</span></div>
    <div class="inv-row">
        <span>Tipe</span>
        <span>{{ $order->isTakeaway() ? 'Bawa Pulang' : 'Meja ' . $order->table?->number }}</span>
    </div>
    <div class="inv-row"><span>Nama</span><span>{{ $order->customer_name ?: '-' }}</span></div>
    <div class="inv-line"></div>
    @foreach($order->items as $it)
        <div class="inv-item">
            <span class="inv-item-name">{{ $it->qty }}x {{ $it->name }}</span>
            <span class="inv-item-price">{{ number_format($it->subtotal, 0, ',', '.') }}</span>
        </div>
        @if($it->note)
            <div class="inv-item-note">— {{ $it->note }}</div>
        @endif
    @endforeach
    <div class="inv-line"></div>
    <div class="inv-row inv-total"><span>Total</span><span>Rp{{ number_format($order->total, 0, ',', '.') }}</span></div>
    <div class="inv-row"><span>Bayar</span><span>{{ $paymentLabel }}</span></div>
    <div class="inv-line"></div>
    <div class="inv-footer">Terima kasih sudah memesan!</div>
</div>
