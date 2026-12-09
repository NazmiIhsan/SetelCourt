// Countdowns for checked-in bookings, with a warning shortly before each one ends.
// Runs on every logged-in page; the tab has to be open for alerts to show.
const url = document.body.dataset.liveUrl;

let bookings = [];
let warnMinutes = 10;
let clockOffset = 0; // server time minus this computer's time
let audio = null;

const el = (tag, className, text = '') => Object.assign(document.createElement(tag), { className, textContent: text });

const clock = (ms) => {
    const total = Math.max(0, Math.ceil(ms / 1000));
    const [h, m, s] = [Math.floor(total / 3600), Math.floor(total / 60) % 60, total % 60];
    return `${h ? `${h}:` : ''}${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
};

function beep() {
    audio ??= new AudioContext();
    audio.resume();
    [0, 0.35, 0.7].forEach((delay) => {
        const tone = audio.createOscillator();
        tone.frequency.value = 880;
        tone.connect(audio.destination);
        tone.start(audio.currentTime + delay);
        tone.stop(audio.currentTime + delay + 0.2);
    });
}

function notify(booking, stage, title) {
    const key = `court-alert:${booking.id}:${stage}`;
    if (localStorage.getItem(key)) return; // once only, even across pages and tabs
    localStorage.setItem(key, '1');

    const text = `${booking.court} · ${booking.customer}`;
    const box = el('div', `alert alert-${stage === 'over' ? 'danger' : 'warning'} alert-dismissible shadow d-block bg-white`);
    box.setAttribute('role', 'alert');
    box.append(el('div', 'fw-bold', title), el('div', '', text));
    const close = el('button', 'btn-close');
    close.type = 'button';
    close.setAttribute('aria-label', 'Close');
    close.addEventListener('click', () => box.remove());
    box.append(close);
    document.getElementById('court-alerts').append(box);

    if (window.Notification?.permission === 'granted') new Notification(title, { body: text });
    beep();
}

function tick() {
    const now = Date.now() + clockOffset;
    const rows = bookings.map((booking) => {
        const start = Date.parse(booking.starts_at);
        const end = Date.parse(booking.ends_at);
        const left = end - now;
        const state = now < start ? 'waiting' : left <= 0 ? 'over' : left <= warnMinutes * 60000 ? 'soon' : 'playing';

        if (state === 'soon') notify(booking, 'soon', `${Math.ceil(left / 60000)} minutes left`);
        if (state === 'over') notify(booking, 'over', "Time's up");

        const row = el('li', 'list-group-item d-flex justify-content-between align-items-center gap-3');
        const who = el('div', '');
        who.append(el('div', 'fw-semibold', booking.court), el('div', 'small text-secondary', booking.customer));
        const [label, color] = {
            waiting: [`Starts in ${clock(start - now)}`, 'secondary'],
            playing: [`${clock(left)} left`, 'success'],
            soon: [`${clock(left)} left`, 'warning'],
            over: ["Time's up", 'danger'],
        }[state];
        row.append(who, el('span', `badge bg-${color}-lt fs-4 font-monospace`, label));
        return row;
    });

    document.querySelectorAll('[data-timer-list]').forEach((list) => {
        list.replaceChildren(...(rows.length ? rows.map((r) => r.cloneNode(true)) : [el('li', 'list-group-item text-secondary', 'No one is checked in.')]));
    });
}

async function refresh() {
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const data = await response.json();
        bookings = data.bookings;
        warnMinutes = data.warn_minutes;
        clockOffset = Date.parse(data.now) - Date.now();
        tick();
    } catch {
        // Offline or logged out: keep counting with what we have.
    }
}

if (url) {
    refresh();
    setInterval(refresh, 20000);
    setInterval(tick, 1000);

    document.querySelectorAll('[data-enable-alerts]').forEach((button) => {
        button.addEventListener('click', async () => {
            beep();
            const permission = window.Notification ? await Notification.requestPermission() : 'denied';
            button.textContent = permission === 'granted' ? 'Alerts are on' : 'Sound is on';
        });
    });
}
