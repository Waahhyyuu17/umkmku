@extends('layouts.customer')
@section('title', 'Status Pesanan #'.$order->code)

@section('body')
<div class="status-wrap">
    <div class="success-badge">✓</div>
    <h1 style="font-size:1.4rem;margin:12px 0 0">Pesanan diterima!</h1>
    <p style="color:var(--muted);margin:4px 0 0">{{ $table->label }} · Tunjukkan nomor ini saat mengambil</p>
    @if($order->isTakeaway())
        <span class="type-tag takeaway">Bawa Pulang</span>
    @else
        <span class="type-tag dinein">Makan di Meja</span>
    @endif

    <div style="color:var(--muted);font-size:.8rem;font-weight:700;letter-spacing:.1em;margin-top:22px">NOMOR PESANAN</div>
    <div class="status-big">#{{ $order->code }}</div>

    <div class="steps" id="steps">
        <div class="step" data-step="pending">
            <span class="s-dot">1</span>
            <span class="s-txt">Belum dibuat<span class="s-sub">Menunggu antrean dapur</span></span>
        </div>
        <div class="connector"></div>
        <div class="step" data-step="cooking">
            <span class="s-dot">2</span>
            <span class="s-txt">Sedang dibuat<span class="s-sub">Dapur sedang menyiapkan pesananmu</span></span>
        </div>
        <div class="connector"></div>
        <div class="step" data-step="done">
            <span class="s-dot">3</span>
            <span class="s-txt">Siap diambil<span class="s-sub">{{ $order->isTakeaway() ? 'Silakan ambil di konter saat namamu dipanggil' : 'Pesanan akan diantar ke mejamu' }}</span></span>
        </div>
    </div>

    <button class="btn-ghost" id="show-invoice-btn" style="margin-top:18px;max-width:280px">Lihat Invoice</button>

    <p style="color:var(--muted);font-size:.82rem;margin-top:24px">Halaman ini akan diperbarui otomatis.</p>
    <a href="{{ route('menu.show', $table->token) }}" style="display:inline-block;margin-top:14px;color:var(--ember-dark);font-weight:700">+ Pesan lagi</a>
</div>

<template id="invoice-template">@include('partials.invoice', ['order' => $order])</template>
@include('partials.invoice-modal')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const invoiceHtml = document.getElementById('invoice-template').innerHTML;
    document.getElementById('show-invoice-btn').onclick = () => window.showInvoice(invoiceHtml);
    // tampilkan otomatis begitu halaman ini terbuka (tanda pembayaran sukses)
    window.showInvoice(invoiceHtml);

    const order = ["pending", "cooking", "done"];

    function paint(status) {
        const idx = order.indexOf(status);
        document.querySelectorAll('#steps .step').forEach(step => {
            const si = order.indexOf(step.dataset.step);
            step.classList.remove('active', 'done');
            if (si < idx) step.classList.add('done');
            else if (si === idx) step.classList.add(status === 'done' ? 'done' : 'active');
        });
    }
    paint(@json($order->kitchen_status));

    // dengarkan update status real-time
    if (window.Echo) {
        window.Echo.channel('orders').listen('.order.status', (e) => {
            if (e.id === @json($order->id)) paint(e.status);
        });
    }
});
</script>
@endpush
