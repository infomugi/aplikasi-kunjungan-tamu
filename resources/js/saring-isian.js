// Membuang karakter yang tidak boleh diketik atau ditempel pada isian ber-atribut data-saring.
// Server tetap memeriksa ulang dengan pola di App\Support\Kunjungan\AturanIsian.
const saringan = {
    angka: (v) => v.replace(/\D/g, ''),
    telepon: (v) => v.replace(/\D/g, '').slice(0, 15),
    nama: (v) => v.replace(/[^\p{L}\p{M}\s.,'’-]/gu, ''),
    'nomor-kunjungan': (v) => v.toUpperCase().replace(/[^A-Z0-9-]/g, ''),
};

// Fase capture: nilai sudah bersih sebelum dibaca wire:model.
document.addEventListener('input', (e) => {
    const saring = saringan[e.target?.dataset?.saring];
    if (!saring) return;

    const el = e.target;
    const bersih = saring(el.value);
    if (bersih === el.value) return;

    const kursor = saring(el.value.slice(0, el.selectionStart ?? el.value.length)).length;
    el.value = bersih;
    if (el === document.activeElement) el.setSelectionRange(kursor, kursor);
}, true);
