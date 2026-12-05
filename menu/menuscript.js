// Cart for the menu page. Totals here are a preview; the server recalculates them.
const cart = new Map();
const form = document.getElementById('orderForm');
const message = document.getElementById('message');
const total = () => [...cart.values()].reduce((sum, l) => sum + l.qty * l.price, 0);

function render() {
    const body = document.getElementById('lines');
    body.replaceChildren();
    for (const line of cart.values()) {
        const tr = body.insertRow();
        tr.insertCell().textContent = `${line.qty} × ${line.name}`;
        tr.insertCell().textContent = peso(line.qty * line.price);
    }
    if (!cart.size) body.insertRow().insertCell().textContent = 'Nothing added yet.';
    document.getElementById('total').textContent = peso(total());
    syncPaymentFields(form);
    const given = Number(form.customer_payment.value);
    const diff = given - total();
    document.getElementById('change').textContent =
        form.payment_method.value === 'Cash' && given ? (diff >= 0 ? `Change: ${peso(diff)}` : `Short by ${peso(-diff)}`) : '';
}

document.querySelectorAll('.item [data-step]').forEach(button => button.addEventListener('click', () => {
    const el = button.closest('.item');
    const id = Number(el.dataset.id);
    const qty = Math.max(0, Math.min(50, (cart.get(id)?.qty || 0) + Number(button.dataset.step)));
    if (qty) cart.set(id, { id, qty, name: el.dataset.name, price: Number(el.dataset.price) });
    else cart.delete(id);
    el.querySelector('output').textContent = qty;
    render();
}));
form.addEventListener('input', render);

form.addEventListener('submit', async event => {
    event.preventDefault();
    message.hidden = true;
    const show = text => { message.textContent = text; message.hidden = false; };
    if (!form.dataset.signedIn) return show('Please sign in before ordering.');
    if (!cart.size) return show('Add at least one item first.');
    const button = form.querySelector('button[type="submit"]');
    button.disabled = true;
    try {
        const data = await postJson('place_order.php', {
            ...Object.fromEntries(new FormData(form)),
            items: [...cart.values()].map(({ id, qty }) => ({ id, qty }))
        });
        location.href = data.receipt;
    } catch (error) {
        show(error.message);
        button.disabled = false;
    }
});
render();
