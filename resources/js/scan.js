import QrScanner from 'qr-scanner';

const button = document.getElementById('scanner-start');
const video = document.getElementById('scanner');
const message = document.getElementById('scanner-message');

button?.addEventListener('click', async () => {
    video.classList.remove('d-none');
    button.classList.add('d-none');

    const scanner = new QrScanner(video, ({ data }) => {
        // Take only the booking code from the QR text; never follow the address inside it.
        const code = data.match(/(?:\/check-in\/|^)([A-HJ-NP-Z2-9]{6})$/i)?.[1];

        if (!code) {
            message.textContent = 'That is not a SetelCourt booking code.';
            return;
        }

        scanner.stop();
        window.location.assign(`${button.dataset.url}?code=${code}`);
    }, { highlightScanRegion: true, returnDetailedScanResult: true });

    try {
        await scanner.start();
    } catch {
        video.classList.add('d-none');
        button.classList.remove('d-none');
        message.textContent = 'Camera not available. Allow camera access (it needs https or localhost), or type the code.';
    }
});
