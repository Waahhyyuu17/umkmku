@extends('layouts.dashboard')
@section('title', 'Kelola Menu')

@section('body')
<div class="menu-manage">
    @if(session('status'))
        <div class="mm-flash">{{ session('status') }}</div>
    @endif

    @foreach($categories as $cat)
        <section class="mm-cat">
            <h2 class="section-title">{{ $cat->name }}</h2>
            <div class="mm-grid">
                @foreach($cat->items as $item)
                    <article class="mm-card" data-id="{{ $item->id }}">
                        <div class="mm-thumb">
                            @if($item->image_url)
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}">
                            @else
                                <span class="thumb-mono">{{ mb_substr($item->name, 0, 1) }}</span>
                            @endif
                        </div>
                        <div class="mm-body">
                            <div class="mm-name">{{ $item->name }}</div>
                            <div class="mm-price">{{ 'Rp'.number_format($item->price, 0, ',', '.') }}</div>
                            @unless($item->is_available)
                                <span class="mm-unavailable">Nonaktif</span>
                            @endunless
                        </div>
                        <button class="btn-ghost mm-edit-btn" data-open="edit-{{ $item->id }}">Edit</button>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach
</div>

{{-- modal edit per item --}}
@foreach($categories as $cat)
    @foreach($cat->items as $item)
        <div class="inv-modal-backdrop" id="backdrop-{{ $item->id }}"></div>
        <div class="inv-modal" id="edit-{{ $item->id }}">
            <div class="inv-modal-inner">
                <button class="inv-close" data-close="edit-{{ $item->id }}" aria-label="Tutup">×</button>
                <h3 style="margin:0 0 16px">Edit {{ $item->name }}</h3>
                <form method="POST" action="{{ route('dashboard.menu.update', $item) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mm-photo-preview" id="preview-{{ $item->id }}">
                        @if($item->image_url)
                            <img src="{{ $item->image_url }}" alt="">
                        @else
                            <span class="thumb-mono">{{ mb_substr($item->name, 0, 1) }}</span>
                        @endif
                    </div>
                    <label class="label">Foto</label>
                    <input class="field" type="file" name="photo" accept="image/*"
                           onchange="mmPreview(this, 'preview-{{ $item->id }}')">

                    <label class="label">Nama</label>
                    <input class="field" name="name" value="{{ $item->name }}" maxlength="120" required>

                    <label class="label">Deskripsi</label>
                    <input class="field" name="description" value="{{ $item->description }}" maxlength="255">

                    <label class="label">Harga (Rp)</label>
                    <input class="field" type="number" name="price" value="{{ $item->price }}" min="0" required>

                    <label class="mm-check-row">
                        <input type="checkbox" name="is_available" value="1" {{ $item->is_available ? 'checked' : '' }}>
                        Tersedia dijual
                    </label>
                    <label class="mm-check-row">
                        <input type="checkbox" name="is_signature" value="1" {{ $item->is_signature ? 'checked' : '' }}>
                        Tandai sebagai Favorit
                    </label>

                    <div class="inv-actions">
                        <button type="button" class="btn-ghost" data-close="edit-{{ $item->id }}">Batal</button>
                        <button type="submit" class="btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endforeach
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-open]').forEach(btn => {
        btn.onclick = () => {
            const id = btn.dataset.open;
            document.getElementById(id)?.classList.add('show');
            document.getElementById('backdrop-' + id.replace('edit-', ''))?.classList.add('show');
        };
    });
    document.querySelectorAll('[data-close]').forEach(btn => {
        btn.onclick = () => {
            const id = btn.dataset.close;
            document.getElementById(id)?.classList.remove('show');
            document.getElementById('backdrop-' + id.replace('edit-', ''))?.classList.remove('show');
        };
    });
    document.querySelectorAll('.inv-modal-backdrop').forEach(bd => {
        bd.onclick = () => {
            bd.classList.remove('show');
            bd.nextElementSibling?.classList.remove('show');
        };
    });
});

function mmPreview(input, previewId) {
    const file = input.files[0];
    if (!file) return;
    const url = URL.createObjectURL(file);
    document.getElementById(previewId).innerHTML = '<img src="' + url + '" alt="">';
}
</script>
@endpush
