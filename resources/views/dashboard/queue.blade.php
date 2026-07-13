@extends('layouts.dashboard')
@section('title', 'Papan Antrean')

@section('controls')
    <button class="sound-btn" id="sound-toggle">🔇 Aktifkan suara</button>
@endsection

@php
    $toRow = fn($o) => [
        'id' => $o->id, 'code' => $o->code, 'table' => $o->table?->number,
        'order_type' => $o->order_type, 'status' => $o->kitchen_status,
    ];
    $initial = $masuk->map($toRow)
        ->concat($disiapkan->map($toRow))
        ->concat($selesai->map($toRow))
        ->values();
@endphp

@section('body')
<main class="q-wrap">
    <section class="q-col" data-col="masuk">
        <h2 class="masuk">Masuk</h2>
        <div class="q-list" id="q-masuk"></div>
        <div class="q-empty" id="masuk-empty" hidden>Belum ada pesanan masuk.</div>
    </section>
    <section class="q-col" data-col="disiapkan">
        <h2 class="disiapkan">Sedang Disiapkan</h2>
        <div class="q-list" id="q-disiapkan"></div>
        <div class="q-empty" id="disiapkan-empty" hidden>Tidak ada yang sedang disiapkan.</div>
    </section>
    <section class="q-col" data-col="selesai">
        <h2 class="selesai">Selesai</h2>
        <div class="q-list" id="q-selesai"></div>
        <div class="q-empty" id="selesai-empty" hidden>Belum ada yang selesai.</div>
    </section>
</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const state = {};
    @json($initial).forEach(o => state[o.id] = o);

    const boxes = {
        pending: document.getElementById('q-masuk'),
        cooking: document.getElementById('q-disiapkan'),
        done: document.getElementById('q-selesai'),
    };
    const emptyEls = {
        pending: document.getElementById('masuk-empty'),
        cooking: document.getElementById('disiapkan-empty'),
        done: document.getElementById('selesai-empty'),
    };

    const SOUND_KEY = 'mejarasa_sound_on';
    let soundOn = false;
    const soundBtn = document.getElementById('sound-toggle');
    function setSound(on) {
        soundOn = on;
        localStorage.setItem(SOUND_KEY, on ? '1' : '0');
        soundBtn.classList.toggle('on', soundOn);
        soundBtn.textContent = soundOn ? '🔊 Suara aktif' : '🔇 Aktifkan suara';
    }
    soundBtn.onclick = () => {
        window.primeAudio();
        setSound(!soundOn);
        if (soundOn) { window.dingDong(); window.speakID('Suara papan antrean aktif'); }
    };
    if (localStorage.getItem(SOUND_KEY) === '1') {
        setSound(true);
        document.addEventListener('click', () => window.primeAudio(), { once: true });
    }

    function typeTag(o) {
        return o.order_type === 'takeaway'
            ? '<span class="type-tag takeaway">Bawa Pulang</span>'
            : '<span class="type-tag dinein">Meja ' + o.table + '</span>';
    }

    function render() {
        const groups = { pending: [], cooking: [], done: [] };
        Object.values(state).forEach(o => { if (groups[o.status]) groups[o.status].push(o); });
        groups.pending.sort((a, b) => a.code.localeCompare(b.code));
        groups.cooking.sort((a, b) => a.code.localeCompare(b.code));
        groups.done = groups.done.sort((a, b) => b.code.localeCompare(a.code)).slice(0, 12);

        Object.entries(groups).forEach(([status, list]) => {
            boxes[status].innerHTML = list.map(o =>
                '<div class="q-chip" data-status="' + status + '" data-id="' + o.id + '">' +
                  '<div class="num mono">#' + o.code + '</div>' +
                  typeTag(o) +
                '</div>'
            ).join('');
            emptyEls[status].hidden = list.length > 0;
        });
    }

    render();

    if (window.Echo) {
        window.Echo.channel('orders')
            .listen('.order.placed', (o) => {
                state[o.id] = { id: o.id, code: o.code, table: o.table_number, order_type: o.order_type, status: o.status };
                render();
            })
            .listen('.order.status', (e) => {
                if (state[e.id]) { state[e.id].status = e.status; render(); }
            })
            .listen('.order.called', (e) => {
                if (soundOn && state[e.id]) {
                    window.dingDong();
                    window.speakID('Nomor ' + state[e.id].code + ', silakan diambil pesanannya');
                }
                const chip = document.querySelector('.q-chip[data-id="' + e.id + '"]');
                if (chip) { chip.classList.add('called'); setTimeout(() => chip.classList.remove('called'), 1500); }
            });
    }
});
</script>
@endpush
