// Player's ticket: swaps the QR code for a countdown after check-in and warns before the end.
const ticket = document.getElementById('ticket');
const { id, starts, ends, warn, now: serverNow } = ticket.dataset;

let state = ticket.dataset.state;
let clockOffset = Date.parse(serverNow) - Date.now();
let audio = null;

const find = (selector) => ticket.querySelector(selector);

function beep() {
    if (!audio) return; // only after the player has tapped "Turn on sound warning"
    audio.resume();
    [0, 0.35, 0.7].forEach((delay) => {
        const tone = audio.createOscillator();
        tone.frequency.value = 880;
        tone.connect(audio.destination);
        tone.start(audio.currentTime + delay);
        tone.stop(audio.currentTime + delay + 0.2);
    });
}

function alertOnce(stage) {
    const key = `ticket-alert:${id}:${stage}`;
    if (localStorage.getItem(key)) return;
    localStorage.setItem(key, '1');
    beep();
    navigator.vibrate?.([300, 150, 300]);
}

function show(section) {
    ticket.querySelectorAll('[data-section]').forEach((el) => el.classList.toggle('hidden', el.dataset.section !== section));
}

function tick() {
    const now = Date.now() + clockOffset;
    const left = Date.parse(ends) - now;

    if (state === 'playing' && left <= 0) {
        state = 'over';
        alertOnce('over');
    }
    show(state);
    if (state !== 'playing') return;

    // Checked in early: count down to the start first.
    const early = now < Date.parse(starts);
    const total = Math.ceil((early ? Date.parse(starts) - now : left) / 1000);
    const [h, m, s] = [Math.floor(total / 3600), Math.floor(total / 60) % 60, total % 60];
    find('[data-timer-label]').textContent = early ? 'Your time starts in' : 'Time left';
    find('[data-timer]').textContent = `${h ? `${h}:` : ''}${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;

    const soon = !early && left <= warn * 60000;
    find('[data-warning]').classList.toggle('hidden', !soon);
    find('[data-timer]').classList.toggle('text-amber-600', soon);
    if (soon) alertOnce('soon');
}

async function refresh() {
    try {
        const response = await fetch(window.location.href, { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const data = await response.json();
        state = data.state;
        clockOffset = Date.parse(data.now) - Date.now();
        tick();
    } catch {
        // Offline: keep counting.
    }
}

find('[data-enable-sound]').addEventListener('click', (event) => {
    audio = new AudioContext();
    beep();
    event.target.textContent = 'Sound warning is on';
});

tick();
setInterval(tick, 1000);
setInterval(refresh, 15000);
