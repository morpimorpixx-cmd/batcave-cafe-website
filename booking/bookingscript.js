// Booking page. Availability and totals are previews; the server checks them again.
const form = document.getElementById('bookingForm');
const slots = document.getElementById('slots');
const message = document.getElementById('message');
let booked = [];
let startHour = null;

const pad = n => String(n).padStart(2, '0');
const localDate = d => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
const hourLabel = h => `${((h - 1) % 12) + 1}:00 ${h >= 12 && h < 24 ? 'PM' : 'AM'}`;

for (let p = 1; p <= RULES.maxPax; p++) form.pax_count.add(new Option(p, p));
form.reservation_date.min = form.reservation_date.value = localDate(new Date());

function seatsLeft(date, hour) {
    const taken = booked
        .filter(b => b.date === date && hour >= b.time && hour < b.time + b.hours)
        .reduce((sum, b) => sum + (b.bookType === 'Event' ? RULES.maxPax : b.paxCount), 0);
    return Math.max(0, RULES.maxPax - taken);
}

function fits(date, start, hours) {
    const need = form.room_type.value === 'Event' ? RULES.maxPax : Number(form.pax_count.value);
    for (let h = start; h < start + hours; h++) if (seatsLeft(date, h) < need) return false;
    return true;
}

function renderSlots() {
    const date = form.reservation_date.value;
    const now = new Date();
    slots.replaceChildren();
    for (let h = RULES.first; h <= RULES.last; h++) {
        const left = seatsLeft(date, h);
        const past = date === localDate(now) && h <= now.getHours();
        const button = document.createElement('button');
        button.type = 'button';
        button.disabled = !date || past || !fits(date, h, 1);
        if (button.disabled && h === startHour) startHour = null;
        button.setAttribute('aria-pressed', h === startHour);
        button.textContent = `${hourLabel(h)} · ${past ? 'passed' : left ? left + ' seats' : 'full'}`;
        button.addEventListener('click', () => { startHour = h; update(); });
        slots.append(button);
    }
}

function renderHours() {
    const chosen = Number(form.duration_hours.value) || 1;
    const max = startHour === null ? 1 : RULES.closing - startHour;
    form.duration_hours.replaceChildren();
    for (let n = 1; n <= max; n++) form.duration_hours.add(new Option(n, n));
    form.duration_hours.value = Math.min(chosen, max);
}

function total() {
    const hours = Number(form.duration_hours.value);
    const base = form.room_type.value === 'Event'
        ? (hours < 2 ? RULES.eventShort : RULES.eventLong) * hours
        : Number(form.pax_count.value) * RULES.study * hours;
    return base + document.querySelectorAll('[name="addons"]:checked').length * RULES.addon * hours;
}

function update() {
    renderSlots();
    renderHours();
    syncPaymentFields(form);
    const summary = document.getElementById('summary');
    const amount = startHour === null ? 0 : total();
    document.getElementById('total').textContent = peso(amount);
    if (startHour === null) { summary.textContent = 'Pick a date and time.'; return; }
    const hours = Number(form.duration_hours.value);
    const change = Number(form.customer_payment.value) - amount;
    summary.textContent = `${form.reservation_date.value}, ${hourLabel(startHour)} to ${hourLabel(startHour + hours)}. ` +
        `${form.room_type.value}, ${form.pax_count.value} people.` +
        (form.payment_method.value === 'Cash' && form.customer_payment.value && change >= 0 ? ` Change: ${peso(change)}.` : '');
}
form.addEventListener('input', update);

form.addEventListener('submit', async event => {
    event.preventDefault();
    message.hidden = true;
    const show = text => { message.textContent = text; message.hidden = false; };
    if (!RULES.signedIn) return show('Please sign in before booking.');
    if (startHour === null) return show('Pick a start time.');
    if (!fits(form.reservation_date.value, startHour, Number(form.duration_hours.value))) return show('Not enough room for that whole period.');
    const button = document.querySelector('button[form="bookingForm"]');
    button.disabled = true;
    try {
        const data = await postJson('place_reservation.php', {
            ...Object.fromEntries(new FormData(form)),
            start_hour: startHour,
            addons: new FormData(form).getAll('addons')
        });
        location.href = data.receipt;
    } catch (error) {
        show(error.message);
        button.disabled = false;
    }
});

update();
fetch('get_reservations.php')
    .then(r => r.json())
    .then(r => { booked = r.data || []; update(); })
    .catch(() => { message.textContent = 'Could not load availability. Reload the page.'; message.hidden = false; });
