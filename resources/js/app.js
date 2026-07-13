import './echo';

// Helper global dipakai beberapa halaman.
window.rupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID');

// AudioContext dibuat sekali & dipakai ulang. Browser mem-bisukan AudioContext
// baru yang dibuat DI LUAR event klik asli (mis. dari callback WebSocket saat
// order masuk) -- makanya harus di-"buka kunci" sekali lewat gesture asli lalu
// dipakai terus, bukan dibuat baru tiap kali dingDong() dipanggil.
let _audioCtx = null;
function getAudioCtx() {
    if (!_audioCtx) _audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    return _audioCtx;
}

// Panggil dari DALAM event klik asli (bukan dari callback async) untuk
// membuka kunci audio browser supaya suara otomatis (dipicu WebSocket)
// benar-benar terdengar setelahnya.
window.primeAudio = () => {
    try {
        const ctx = getAudioCtx();
        if (ctx.state === 'suspended') ctx.resume();
    } catch (e) { /* abaikan */ }
    try {
        if ('speechSynthesis' in window) speechSynthesis.speak(new SpeechSynthesisUtterance(''));
    } catch (e) { /* abaikan */ }
};

// Ucapkan teks Bahasa Indonesia lewat Web Speech API (untuk panggilan dapur).
window.speakID = (text) => {
    try {
        if (!('speechSynthesis' in window)) return;
        const u = new SpeechSynthesisUtterance(text);
        u.lang = 'id-ID';
        u.rate = 0.98;
        const id = speechSynthesis.getVoices().find(v => v.lang && v.lang.startsWith('id'));
        if (id) u.voice = id;
        speechSynthesis.speak(u);
    } catch (e) { /* abaikan */ }
};

// "Ding" pemberitahuan tanpa file audio (Web Audio API).
window.dingDong = () => {
    try {
        const ctx = getAudioCtx();
        const notes = [880, 1174];
        notes.forEach((f, i) => {
            const o = ctx.createOscillator(), g = ctx.createGain();
            o.type = 'sine'; o.frequency.value = f;
            o.connect(g); g.connect(ctx.destination);
            const t = ctx.currentTime + i * 0.18;
            g.gain.setValueAtTime(0.0001, t);
            g.gain.exponentialRampToValueAtTime(0.35, t + 0.02);
            g.gain.exponentialRampToValueAtTime(0.0001, t + 0.35);
            o.start(t); o.stop(t + 0.36);
        });
    } catch (e) { /* abaikan */ }
};
