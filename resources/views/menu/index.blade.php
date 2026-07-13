@extends('layouts.customer')
@section('title', 'Menu · '.$table->label)

@section('body')
<div class="app">
    <header class="c-head">
        <div class="brand"><img src="{{ asset('images/logo-icon.png') }}" alt="" class="brand-icon"> UmkmKu</div>
        <span class="table-pill">{{ $table->label }}</span>
        <p class="hint">Pilih menu favoritmu, lalu bayar langsung dari layar ini.</p>
    </header>

    @if($categories->isEmpty())
        <div class="empty">Menu belum tersedia. Silakan hubungi kasir.</div>
    @else
        <nav class="cats" id="cats">
            @foreach($categories as $i => $cat)
                <button data-target="cat-{{ $cat->id }}" class="{{ $i === 0 ? 'active' : '' }}">
                    {{ $cat->name }}
                </button>
            @endforeach
        </nav>

        @foreach($categories as $cat)
            <section id="cat-{{ $cat->id }}">
                <h2 class="section-title">{{ $cat->name }}</h2>
                @foreach($cat->availableItems as $item)
                    <article class="item" data-id="{{ $item->id }}">
                        <div class="thumb">
                            @if($item->image_url)
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}">
                            @else
                                <span class="thumb-mono">{{ mb_substr($item->name, 0, 1) }}</span>
                            @endif
                        </div>
                        <div class="body">
                            <div class="name">
                                {{ $item->name }}
                                @if($item->is_signature)<span class="badge">Favorit</span>@endif
                            </div>
                            <p class="desc">{{ $item->description }}</p>
                            <div class="foot">
                                <span class="price">{{ 'Rp'.number_format($item->price, 0, ',', '.') }}</span>
                                <div class="item-ctl"
                                     data-id="{{ $item->id }}"
                                     data-name="{{ $item->name }}"
                                     data-price="{{ $item->price }}"></div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </section>
        @endforeach
    @endif

    <div class="cartbar hidden" id="cartbar">
        <div class="inner">
            <div><span class="count" id="cart-count">0</span> item · <strong id="cart-total">Rp0</strong></div>
            <button class="go" id="open-cart">Lihat Pesanan →</button>
        </div>
    </div>
</div>

{{-- Drawer keranjang --}}
<div class="sheet-backdrop" id="backdrop"></div>
<div class="sheet" id="cart-sheet">
    <div class="grip"></div>
    <div class="sheet-head">Pesananmu <button id="close-cart" style="border:0;background:none;font-size:1.4rem;color:var(--muted)">×</button></div>
    <div class="sheet-body">
        <div id="cart-lines"></div>
        <label class="label">Nama (opsional)</label>
        <input class="field" id="cust-name" placeholder="mis. Budi" maxlength="60">
        <div style="height:8px"></div>
    </div>
    <div class="sheet-foot">
        <div class="total-row">
            <span class="t-label">Total</span>
            <span class="t-val" id="sheet-total">Rp0</span>
        </div>
        <button class="btn-primary" id="checkout">Pesan &amp; Bayar</button>
    </div>
</div>

<form id="order-form" method="POST" action="{{ route('order.store', $table->token) }}" hidden>
    @csrf
    <div id="form-fields"></div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const cart = {}; // id -> {id, name, price, qty}
    const rp = (n) => 'Rp' + Number(n).toLocaleString('id-ID');

    // ---- render tombol tiap item (add / stepper) ----
    function renderItem(id) {
        const ctl = document.querySelector('.item-ctl[data-id="' + id + '"]');
        if (!ctl) return;
        const qty = cart[id]?.qty || 0;
        if (qty === 0) {
            ctl.innerHTML = '<button class="add-btn">+ Tambah</button>';
            ctl.querySelector('.add-btn').onclick = () => change(id, 1, ctl.dataset.name, +ctl.dataset.price);
        } else {
            ctl.innerHTML =
                '<div class="stepper"><button aria-label="kurangi">−</button>' +
                '<span class="qty">' + qty + '</span>' +
                '<button aria-label="tambah">+</button></div>';
            ctl.querySelectorAll('button')[0].onclick = () => change(id, -1);
            ctl.querySelectorAll('button')[1].onclick = () => change(id, 1);
        }
    }

    function change(id, delta, name, price) {
        if (!cart[id]) cart[id] = { id, name, price, qty: 0, note: '' };
        cart[id].qty += delta;
        if (cart[id].qty <= 0) delete cart[id];
        renderItem(id);
        renderBar();
        renderLines();
    }

    function totals() {
        let count = 0, sum = 0;
        Object.values(cart).forEach(c => { count += c.qty; sum += c.qty * c.price; });
        return { count, sum };
    }

    function renderBar() {
        const { count, sum } = totals();
        const bar = document.getElementById('cartbar');
        bar.classList.toggle('hidden', count === 0);
        document.getElementById('cart-count').textContent = count;
        document.getElementById('cart-total').textContent = rp(sum);
    }

    function renderLines() {
        const box = document.getElementById('cart-lines');
        const items = Object.values(cart);
        if (!items.length) { box.innerHTML = '<p class="empty">Keranjang kosong.</p>'; }
        else {
            box.innerHTML = items.map(c =>
                '<div class="cart-line">' +
                  '<div style="flex:1">' +
                    '<div class="cl-name">' + c.name + '</div>' +
                    '<div class="cl-price">' + rp(c.price) + ' × ' + c.qty + ' = ' + rp(c.price * c.qty) + '</div>' +
                    '<input class="field cl-note-input" data-note="' + c.id + '" placeholder="Catatan (mis. tidak pedas)" value="' + (c.note || '').replace(/"/g, '&quot;') + '" maxlength="120">' +
                  '</div>' +
                  '<div class="stepper"><button data-m="' + c.id + '">−</button>' +
                  '<span class="qty">' + c.qty + '</span>' +
                  '<button data-p="' + c.id + '">+</button></div>' +
                '</div>'
            ).join('');
            box.querySelectorAll('[data-m]').forEach(b => b.onclick = () => change(b.dataset.m, -1));
            box.querySelectorAll('[data-p]').forEach(b => b.onclick = () => change(b.dataset.p, 1));
            box.querySelectorAll('[data-note]').forEach(inp => inp.oninput = () => {
                if (cart[inp.dataset.note]) cart[inp.dataset.note].note = inp.value;
            });
        }
        document.getElementById('sheet-total').textContent = rp(totals().sum);
    }

    // ---- kategori scroll ----
    document.querySelectorAll('#cats button').forEach(btn => {
        btn.onclick = () => {
            document.querySelectorAll('#cats button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById(btn.dataset.target)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        };
    });

    // ---- buka/tutup drawer ----
    const backdrop = document.getElementById('backdrop');
    const sheet = document.getElementById('cart-sheet');
    const openSheet = () => { backdrop.classList.add('show'); sheet.classList.add('show'); };
    const closeSheet = () => { backdrop.classList.remove('show'); sheet.classList.remove('show'); };
    document.getElementById('open-cart').onclick = openSheet;
    document.getElementById('close-cart').onclick = closeSheet;
    backdrop.onclick = closeSheet;

    // ---- checkout: bangun field lalu submit ----
    document.getElementById('checkout').onclick = () => {
        const items = Object.values(cart);
        if (!items.length) return;
        const fields = document.getElementById('form-fields');
        fields.innerHTML = '';
        const add = (name, val) => {
            const i = document.createElement('input');
            i.type = 'hidden'; i.name = name; i.value = val; fields.appendChild(i);
        };
        add('customer_name', document.getElementById('cust-name').value);
        items.forEach((c, idx) => {
            add('items[' + idx + '][id]', c.id);
            add('items[' + idx + '][qty]', c.qty);
            add('items[' + idx + '][note]', c.note || '');
        });
        document.getElementById('checkout').disabled = true;
        document.getElementById('order-form').submit();
    };

    // init semua tombol item
    document.querySelectorAll('.item-ctl').forEach(ctl => renderItem(ctl.dataset.id));
    renderBar();
    renderLines();
})();
</script>
@endpush
