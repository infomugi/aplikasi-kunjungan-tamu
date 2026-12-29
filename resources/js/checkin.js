import jsQR from 'jsqr';

// Pemindai QR halaman check-in. Gambar diolah di perangkat dan tidak dikirim ke server.
const akar = document.querySelector('[data-pemindai]');

if (akar) {
    const video = akar.querySelector('[data-video]');
    const pesan = akar.querySelector('[data-pesan]');
    const tombol = akar.querySelector('[data-tombol]');
    const kanvas = document.createElement('canvas');
    const gambar = kanvas.getContext('2d', { willReadFrequently: true });
    let aliran = null;

    const tutup = (teks) => {
        aliran?.getTracks().forEach((trek) => trek.stop());
        aliran = null;
        video.srcObject = null;
        video.classList.add('hidden');
        tombol.textContent = 'Buka kamera';
        pesan.textContent = teks;
    };

    const baca = () => {
        if (!aliran) return;

        if (video.readyState >= 2 && video.videoWidth) {
            const skala = Math.min(1, 640 / video.videoWidth);
            kanvas.width = Math.round(video.videoWidth * skala);
            kanvas.height = Math.round(video.videoHeight * skala);
            gambar.drawImage(video, 0, 0, kanvas.width, kanvas.height);
            const hasil = jsQR(gambar.getImageData(0, 0, kanvas.width, kanvas.height).data, kanvas.width, kanvas.height);

            if (hasil?.data) {
                tutup('Kode terbaca.');
                window.Livewire.find(akar.closest('[wire\\:id]').getAttribute('wire:id')).call('pindai', hasil.data);

                return;
            }
        }

        setTimeout(baca, 150);
    };

    tombol.addEventListener('click', async () => {
        if (aliran) return tutup('Kamera ditutup.');

        if (!navigator.mediaDevices?.getUserMedia) {
            pesan.textContent = 'Kamera hanya dapat dipakai lewat HTTPS. Pilih tamu dari daftar.';

            return;
        }

        try {
            aliran = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = aliran;
            video.classList.remove('hidden');
            await video.play();
            tombol.textContent = 'Tutup kamera';
            pesan.textContent = 'Arahkan kamera ke kode QR.';
            baca();
        } catch {
            tutup('Kamera tidak dapat dibuka. Periksa izin kamera, atau pilih tamu dari daftar.');
        }
    });

    document.addEventListener('livewire:navigating', () => tutup(''), { once: true });
}
