@extends('layouts.customer')
@section('title', 'Pembayaran')

@section('body')
<div class="pay-wrap">
    <a href="{{ route('menu.show', $table->token) }}" style="color:var(--muted);font-weight:600;font-size:.9rem">← Kembali ke menu</a>

    <div style="margin:16px 0 4px">
        <div style="color:var(--muted);font-size:.85rem;font-weight:600">Nomor pesanan · {{ $table->label }}</div>
        <div class="pay-code">#{{ $order->code }}</div>
        @if($order->isTakeaway())
            <span class="type-tag takeaway">Bawa Pulang</span>
        @else
            <span class="type-tag dinein">Makan di Meja</span>
        @endif
    </div>

    <div class="pay-card">
        <ul class="ul-reset">
            @foreach($order->items as $it)
                <li style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line)">
                    <span><strong>{{ $it->qty }}×</strong> {{ $it->name }}</span>
                    <span>{{ 'Rp'.number_format($it->subtotal, 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>
        <div class="total-row" style="margin-top:14px">
            <span class="t-label">Total bayar</span>
            <span class="t-val">{{ 'Rp'.number_format($order->total, 0, ',', '.') }}</span>
        </div>
    </div>

    <div style="font-weight:700;margin:6px 2px 2px">Metode pembayaran</div>
    <form id="pay-form" method="POST" action="{{ route('payment.pay', ['table' => $table->token, 'order' => $order->id]) }}">
        @csrf
        <input type="hidden" name="method" id="method" value="dummy_online">

        <label class="method sel" data-method="dummy_online">
            <span style="flex:1"><span class="m-title">Bayar online</span><br><span class="m-sub">Simulasi — QRIS / e-wallet / kartu</span></span>
            <span class="m-check">●</span>
        </label>

        <label class="method" data-method="cashier">
            <span style="flex:1"><span class="m-title">Bayar di kasir</span><br><span class="m-sub">Konfirmasi & bayar saat pesanan diambil</span></span>
            <span class="m-check">○</span>
        </label>

        <div style="height:18px"></div>
        <button type="button" class="btn-primary" id="pay-btn">Bayar sekarang</button>
        <p style="text-align:center;color:var(--muted);font-size:.78rem;margin-top:12px">
            Ini pembayaran simulasi. Ganti dengan Midtrans/Xendit sebelum dipakai nyata.
        </p>
    </form>
</div>

<div class="pay-overlay" id="overlay">
    <div>
        <div class="spinner"></div>
        <div style="font-family:var(--font-display);font-size:1.2rem;font-weight:700">Memproses pembayaran…</div>
        <div style="color:#C9BDB1;font-size:.9rem;margin-top:6px">Mohon tunggu sebentar</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    document.querySelectorAll('.method').forEach(m => {
        m.onclick = () => {
            document.querySelectorAll('.method').forEach(x => {
                x.classList.remove('sel');
                x.querySelector('.m-check').textContent = '○';
            });
            m.classList.add('sel');
            m.querySelector('.m-check').textContent = '●';
            document.getElementById('method').value = m.dataset.method;
        };
    });

    document.getElementById('pay-btn').onclick = () => {
        document.getElementById('overlay').classList.add('show');
        // jeda kecil supaya terasa seperti proses gateway asli
        setTimeout(() => document.getElementById('pay-form').submit(), 1400);
    };
})();
</script>
@endpush
