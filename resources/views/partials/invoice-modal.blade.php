{{-- Modal popup invoice + tombol cetak. Panggil window.showInvoice(html) untuk menampilkan. --}}
<div class="inv-modal-backdrop" id="inv-backdrop"></div>
<div class="inv-modal" id="inv-modal">
    <div class="inv-modal-inner">
        <button class="inv-close" id="inv-close" aria-label="Tutup">×</button>
        <div id="inv-mount"></div>
        <div class="inv-actions">
            <button class="btn-ghost" id="inv-done">Selesai</button>
            <button class="btn-primary" id="inv-print">Cetak Invoice</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const backdrop = document.getElementById('inv-backdrop');
    const modal = document.getElementById('inv-modal');
    const mount = document.getElementById('inv-mount');

    window.showInvoice = function (html) {
        mount.innerHTML = html;
        backdrop.classList.add('show');
        modal.classList.add('show');
    };
    window.closeInvoice = function () {
        backdrop.classList.remove('show');
        modal.classList.remove('show');
    };

    document.getElementById('inv-close').onclick = window.closeInvoice;
    document.getElementById('inv-done').onclick = window.closeInvoice;
    backdrop.onclick = window.closeInvoice;
    document.getElementById('inv-print').onclick = () => window.print();
});
</script>
