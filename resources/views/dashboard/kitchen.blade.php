@extends('layouts.dashboard')
@section('title', 'Dapur')

@section('controls')
    <button class="sound-btn" id="sound-toggle">🔇 Aktifkan suara</button>
@endsection

@section('body')
<main class="tickets" id="board">
    @forelse($orders as $o)
        @include('dashboard._ticket', ['o' => $o])
    @empty
        <div class="d-empty" id="empty-state">
            <div class="big">Belum ada pesanan masuk</div>
            <div>Pesanan yang sudah dibayar akan muncul di sini secara otomatis.</div>
        </div>
    @endforelse
</main>

<section class="pickup-panel">
    <h2>Siap Diambil (Takeaway)</h2>
    <div class="pickup-list" id="pickup-list">
        @forelse($readyForPickup as $o)
            <div class="pu-card" data-id="{{ $o->id }}">
                <div class="num mono">#{{ $o->code }}</div>
                <button class="btn-call" data-call="{{ $o->id }}">Panggil
                    @if($o->call_count > 0)<span class="call-n">×{{ $o->call_count }}</span>@endif
                </button>
                <button class="btn-pickup" data-pickup="{{ $o->id }}">✓ Sudah Diambil</button>
            </div>
        @empty
            <div class="q-empty" id="pickup-empty">Belum ada yang menunggu diambil.</div>
        @endforelse
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const board = document.getElementById('board');
    const pickupList = document.getElementById('pickup-list');
    const csrf = document.querySelector('meta[name=csrf-token]').content;
    const SOUND_KEY = 'mejarasa_sound_on';
    let soundOn = false;

    // --- aktifkan suara (butuh 1x interaksi user karena kebijakan browser,
    //     setelahnya diingat lewat localStorage & otomatis aktif lagi) ---
    const btn = document.getElementById('sound-toggle');
    function setSound(on) {
        soundOn = on;
        localStorage.setItem(SOUND_KEY, on ? '1' : '0');
        btn.classList.toggle('on', soundOn);
        btn.textContent = soundOn ? '🔊 Suara aktif' : '🔇 Aktifkan suara';
    }
    btn.onclick = () => {
        window.primeAudio();
        setSound(!soundOn);
        if (soundOn) { window.dingDong(); window.speakID('Suara panggilan aktif'); }
    };
    if (localStorage.getItem(SOUND_KEY) === '1') {
        setSound(true);
        // status "aktif" diingat dari sesi sebelumnya, tapi browser tetap perlu
        // 1x interaksi ASLI di halaman ini sebelum audio benar-benar terbuka --
        // buka otomatis lewat klik pertama di mana pun (tidak perlu klik tombol lagi)
        document.addEventListener('click', () => window.primeAudio(), { once: true });
    }

    const rp = (n) => 'Rp' + Number(n).toLocaleString('id-ID');

    function minutesAgo(iso) {
        const m = Math.max(0, Math.round((Date.now() - new Date(iso)) / 60000));
        return m === 0 ? 'baru saja' : m + ' menit lalu';
    }

    function itemsHTML(items) {
        return items.map(i =>
            '<li><span class="q">' + i.qty + '×</span><span class="n">' + i.name +
            (i.note ? '<span class="in"> — ' + i.note + '</span>' : '') + '</span></li>'
        ).join('');
    }

    function typeTag(o) {
        return o.order_type === 'takeaway'
            ? '<span class="type-tag takeaway">Bawa Pulang</span>'
            : '<span class="type-tag dinein">Makan di Meja</span>';
    }

    function tableBlock(o) {
        return o.table_number
            ? '<div class="t-table">' + o.table_number + '<small>Meja</small></div>'
            : '<div class="t-table takeaway">' + (o.customer_name || 'Takeaway') + '<small>Bawa Pulang</small></div>';
    }

    function ticketHTML(o) {
        return '' +
        '<article class="ticket new" data-status="' + o.status + '" data-id="' + o.id + '" data-type="' + o.order_type + '" data-code="' + o.code + '" data-created="' + o.created_at + '">' +
          '<div class="perf"></div>' +
          '<div class="t-h">' +
            tableBlock(o) +
            '<div class="t-code mono">#' + o.code + '</div>' +
          '</div>' +
          '<div class="t-type">' + typeTag(o) + '</div>' +
          '<div class="t-time" data-created="' + o.created_at + '">' + minutesAgo(o.created_at) + '</div>' +
          '<ul class="t-items ul-reset">' + itemsHTML(o.items) + '</ul>' +
          (o.note ? '<div class="t-note">' + o.note + '</div>' : '') +
          '<div class="t-act"></div>' +
        '</article>';
    }

    function renderActions(ticket) {
        const status = ticket.dataset.status;
        const id = ticket.dataset.id;
        const act = ticket.querySelector('.t-act');
        if (status === 'pending') {
            act.innerHTML = '<button class="btn-do btn-cook">▶ Mulai masak</button>';
            act.querySelector('button').onclick = () => post(id, 'advance');
        } else if (status === 'cooking') {
            act.innerHTML =
                '<button class="btn-back">↩</button>' +
                '<button class="btn-do btn-done">✓ Selesai</button>';
            act.querySelectorAll('button')[0].onclick = () => post(id, 'revert');
            act.querySelectorAll('button')[1].onclick = () => post(id, 'advance');
        }
    }

    function post(id, action) {
        return fetch('/dashboard/orders/' + id + '/' + action, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        }).then(r => r.json()).then(d => { if (d.status) applyStatus(d.id, d.status); return d; }).catch(() => ({}));
    }

    function pickupCardHTML(id, code, callCount) {
        return '<div class="pu-card" data-id="' + id + '">' +
            '<div class="num mono">#' + code + '</div>' +
            '<button class="btn-call" data-call="' + id + '">Panggil' +
            (callCount > 0 ? '<span class="call-n">×' + callCount + '</span>' : '') + '</button>' +
            '<button class="btn-pickup" data-pickup="' + id + '">✓ Sudah Diambil</button>' +
        '</div>';
    }

    function wirePickupCard(card) {
        const id = card.dataset.id;
        card.querySelector('[data-call]').onclick = () => post(id, 'call').then(d => {
            const btn = card.querySelector('.btn-call');
            const existing = btn.querySelector('.call-n');
            if (existing) existing.textContent = '×' + d.call_count;
            else btn.insertAdjacentHTML('beforeend', '<span class="call-n">×' + d.call_count + '</span>');
        });
        card.querySelector('[data-pickup]').onclick = () => post(id, 'pickup').then(() => removePickupCard(id));
    }

    function addPickupCard(id, code) {
        document.getElementById('pickup-empty')?.remove();
        const wrap = document.createElement('div');
        wrap.innerHTML = pickupCardHTML(id, code, 0);
        const card = wrap.firstElementChild;
        pickupList.appendChild(card);
        wirePickupCard(card);
    }

    function removePickupCard(id) {
        pickupList.querySelector('.pu-card[data-id="' + id + '"]')?.remove();
        if (!pickupList.querySelector('.pu-card')) {
            pickupList.innerHTML = '<div class="q-empty" id="pickup-empty">Belum ada yang menunggu diambil.</div>';
        }
    }

    function applyStatus(id, status) {
        const ticket = board.querySelector('.ticket[data-id="' + id + '"]');
        if (!ticket) return;
        if (status === 'done') {
            const isTakeaway = ticket.dataset.type === 'takeaway';
            const code = ticket.dataset.code;
            ticket.remove();
            checkEmpty();
            if (isTakeaway) addPickupCard(id, code);
            return;
        }
        ticket.dataset.status = status;
        renderActions(ticket);
    }

    function addTicket(o) {
        const wrap = document.createElement('div');
        wrap.innerHTML = ticketHTML(o);
        const ticket = wrap.firstElementChild;
        document.getElementById('empty-state')?.remove();
        board.prepend(ticket);
        renderActions(ticket);
        setTimeout(() => ticket.classList.remove('new'), 3500);
        if (soundOn) {
            window.dingDong();
            const msg = o.order_type === 'takeaway'
                ? 'Ada order baru, dibawa pulang'
                : 'Ada order baru di meja ' + o.table_number;
            setTimeout(() => window.speakID(msg), 400);
        }
    }

    function checkEmpty() {
        if (!board.querySelector('.ticket')) {
            board.innerHTML = '<div class="d-empty" id="empty-state">' +
                '<div class="big">Semua pesanan beres</div>' +
                '<div>Pesanan baru akan muncul otomatis di sini.</div></div>';
        }
    }

    // wire tiket & kartu pickup yang sudah dirender server
    board.querySelectorAll('.ticket').forEach(renderActions);
    pickupList.querySelectorAll('.pu-card').forEach(wirePickupCard);

    // perbarui "x menit lalu" tiap 20 detik
    setInterval(() => {
        board.querySelectorAll('.t-time[data-created]').forEach(el => {
            el.textContent = minutesAgo(el.dataset.created);
        });
    }, 20000);

    // --- realtime ---
    if (window.Echo) {
        window.Echo.channel('orders')
            .listen('.order.placed', addTicket)
            .listen('.order.status', (e) => applyStatus(e.id, e.status))
            .listen('.order.called', (e) => {
                const card = pickupList.querySelector('.pu-card[data-id="' + e.id + '"]');
                if (!card) return;
                const btn = card.querySelector('.btn-call');
                const existing = btn.querySelector('.call-n');
                if (existing) existing.textContent = '×' + e.call_count;
                else btn.insertAdjacentHTML('beforeend', '<span class="call-n">×' + e.call_count + '</span>');
            })
            .listen('.order.picked_up', (e) => removePickupCard(e.id));
    }
});
</script>
@endpush
