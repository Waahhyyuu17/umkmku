@extends('layouts.dashboard')
@section('title', 'Kasir')

@section('body')
<div class="pos-wrap">
    <div class="pos-menu">
        @if($categories->isEmpty())
            <div class="empty">Menu belum tersedia.</div>
        @else
            <nav class="cats" id="cats">
                @foreach($categories as $i => $cat)
                    <button data-target="pos-cat-{{ $cat->id }}" class="{{ $i === 0 ? 'active' : '' }}">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </nav>

            @foreach($categories as $cat)
                <section id="pos-cat-{{ $cat->id }}">
                    <h2 class="section-title">{{ $cat->name }}</h2>
                    <div class="pos-grid">
                        @foreach($cat->availableItems as $item)
                            <button class="pos-item" data-id="{{ $item->id }}"
                                    data-name="{{ $item->name }}" data-price="{{ $item->price }}">
                                <div class="pos-item-name">{{ $item->name }}</div>
                                <div class="pos-item-price">{{ 'Rp'.number_format($item->price, 0, ',', '.') }}</div>
                            </button>
                        @endforeach
                    </div>
                </section>
            @endforeach
        @endif
    </div>

    <aside class="pos-cart">
        <h2>Pesanan Takeaway Baru</h2>
        <div class="pos-cart-lines" id="pos-cart-lines">
            <p class="empty">Keranjang kosong.</p>
        </div>
        <label class="label">Nama Pelanggan <span style="color:var(--ember)">*</span></label>
        <input class="field" id="pos-cust-name" placeholder="mis. Budi (wajib, untuk panggil saat siap diambil)" maxlength="60">
        <label class="label">Metode Bayar</label>
        <div class="seg-order-type" id="pos-payment">
            <button type="button" class="seg-opt active" data-method="cash">Tunai</button>
            <button type="button" class="seg-opt" data-method="qris">QRIS</button>
        </div>
        <div class="total-row" style="margin-top:16px">
            <span class="t-label">Total</span>
            <span class="t-val" id="pos-total">Rp0</span>
        </div>
        <button class="btn-primary" id="pos-submit" disabled>Buat Pesanan &amp; Bayar</button>
    </aside>
</div>

@include('partials.invoice-modal')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cart = {};
    const rp = (n) => 'Rp' + Number(n).toLocaleString('id-ID');
    let paymentMethod = 'cash';
    const csrf = document.querySelector('meta[name=csrf-token]').content;

    document.querySelectorAll('#pos-payment .seg-opt').forEach(btn => {
        btn.onclick = () => {
            paymentMethod = btn.dataset.method;
            document.querySelectorAll('#pos-payment .seg-opt').forEach(b => b.classList.toggle('active', b === btn));
        };
    });

    document.querySelectorAll('#cats button').forEach(btn => {
        btn.onclick = () => {
            document.querySelectorAll('#cats button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById(btn.dataset.target)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        };
    });

    document.querySelectorAll('.pos-item').forEach(btn => {
        btn.onclick = () => {
            const id = btn.dataset.id;
            if (!cart[id]) cart[id] = { id, name: btn.dataset.name, price: Number(btn.dataset.price), qty: 0, note: '' };
            cart[id].qty += 1;
            render();
        };
    });

    function render() {
        const items = Object.values(cart).filter(c => c.qty > 0);
        const box = document.getElementById('pos-cart-lines');
        if (!items.length) {
            box.innerHTML = '<p class="empty">Keranjang kosong.</p>';
        } else {
            box.innerHTML = items.map(c =>
                '<div class="cart-line">' +
                  '<div style="flex:1">' +
                    '<div class="cl-name">' + c.name + '</div>' +
                    '<div class="cl-price">' + rp(c.price) + ' × ' + c.qty + '</div>' +
                    '<input class="field cl-note-input" data-note="' + c.id + '" placeholder="Catatan (mis. tidak pedas)" value="' + (c.note || '').replace(/"/g, '&quot;') + '" maxlength="120">' +
                  '</div>' +
                  '<div class="stepper"><button data-m="' + c.id + '">−</button>' +
                  '<span class="qty">' + c.qty + '</span>' +
                  '<button data-p="' + c.id + '">+</button></div>' +
                '</div>'
            ).join('');
            box.querySelectorAll('[data-m]').forEach(b => b.onclick = () => { cart[b.dataset.m].qty--; render(); });
            box.querySelectorAll('[data-p]').forEach(b => b.onclick = () => { cart[b.dataset.p].qty++; render(); });
            box.querySelectorAll('[data-note]').forEach(inp => inp.oninput = () => {
                if (cart[inp.dataset.note]) cart[inp.dataset.note].note = inp.value;
            });
        }
        const total = items.reduce((s, c) => s + c.price * c.qty, 0);
        document.getElementById('pos-total').textContent = rp(total);
        const hasName = document.getElementById('pos-cust-name').value.trim().length > 0;
        document.getElementById('pos-submit').disabled = items.length === 0 || !hasName;
    }

    document.getElementById('pos-cust-name').addEventListener('input', render);

    document.getElementById('pos-submit').onclick = () => {
        const items = Object.values(cart).filter(c => c.qty > 0);
        const custName = document.getElementById('pos-cust-name').value.trim();
        if (!items.length) return;
        if (!custName) { document.getElementById('pos-cust-name').focus(); return; }
        const btn = document.getElementById('pos-submit');
        btn.disabled = true;
        btn.textContent = 'Memproses...';

        fetch('{{ route('dashboard.kasir.order') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({
                payment_method: paymentMethod,
                customer_name: document.getElementById('pos-cust-name').value,
                items: items.map(c => ({ id: c.id, qty: c.qty, note: c.note || '' })),
            }),
        }).then(r => r.json()).then(d => {
            window.showInvoice(d.invoice_html);
            Object.keys(cart).forEach(k => delete cart[k]);
            document.getElementById('pos-cust-name').value = '';
            render();
        }).catch(() => { alert('Gagal membuat pesanan, coba lagi.'); }).finally(() => {
            btn.disabled = false;
            btn.textContent = 'Buat Pesanan & Bayar';
        });
    };

    render();
});
</script>
@endpush
