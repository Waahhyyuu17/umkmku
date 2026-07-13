<article class="ticket" data-status="{{ $o->kitchen_status }}" data-id="{{ $o->id }}"
         data-type="{{ $o->order_type }}" data-code="{{ $o->code }}"
         data-created="{{ $o->created_at->toIso8601String() }}">
    <div class="perf"></div>
    <div class="t-h">
        @if($o->table)
            <div class="t-table">{{ $o->table->number }}<small>Meja</small></div>
        @else
            <div class="t-table takeaway">{{ $o->customer_name ?: 'Takeaway' }}<small>Bawa Pulang</small></div>
        @endif
        <div class="t-code mono">#{{ $o->code }}</div>
    </div>
    <div class="t-type">
        @if($o->isTakeaway())
            <span class="type-tag takeaway">Bawa Pulang</span>
        @else
            <span class="type-tag dinein">Makan di Meja</span>
        @endif
    </div>
    <div class="t-time" data-created="{{ $o->created_at->toIso8601String() }}">
        {{ $o->created_at->diffForHumans() }}
    </div>
    <ul class="t-items ul-reset">
        @foreach($o->items as $it)
            <li><span class="q">{{ $it->qty }}×</span><span class="n">{{ $it->name }}@if($it->note)<span class="in"> — {{ $it->note }}</span>@endif</span></li>
        @endforeach
    </ul>
    @if($o->note)<div class="t-note">{{ $o->note }}</div>@endif
    <div class="t-act"></div>
</article>
