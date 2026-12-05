const peso = n => '₱' + Number(n).toFixed(2);

async function postJson(url, body) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content },
        body: JSON.stringify(body)
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || !data.success) throw new Error(data.message || 'Could not reach the server. Try again.');
    return data;
}

// Shows the cash field or the reference field to match the payment method.
function syncPaymentFields(form) {
    const cash = form.payment_method.value === 'Cash';
    document.querySelector('[data-for="cash"]').hidden = !cash;
    document.querySelector('[data-for="ref"]').hidden = cash;
}
