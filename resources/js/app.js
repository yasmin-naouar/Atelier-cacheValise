import '@fontsource-variable/dm-sans';
import '@fontsource-variable/manrope';
import 'bootstrap-icons/font/bootstrap-icons.css';
import 'bootstrap/js/dist/alert';
import 'bootstrap/js/dist/dropdown';
import Modal from 'bootstrap/js/dist/modal';
import 'bootstrap/js/dist/offcanvas';

// A form is sent once, even on a double click.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || form.dataset.submitted) {
        event.preventDefault();
        return;
    }
    form.dataset.submitted = '1';
    form.querySelectorAll('[type="submit"]').forEach((button) => (button.disabled = true));
});

// Coming back with the browser's Back button must leave forms usable.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitted]').forEach((form) => {
        delete form.dataset.submitted;
        form.querySelectorAll('[type="submit"]').forEach((button) => (button.disabled = false));
    });
});

// A modal form whose validation failed reopens with its errors.
document.querySelectorAll('.modal[data-autoshow]').forEach((element) => Modal.getOrCreateInstance(element).show());

// Preview of quantity × unit price. The server computes the amount that is saved.
document.querySelectorAll('[data-total]').forEach((box) => {
    const output = box.querySelector('[data-total-output]');
    const update = () => {
        const factors = [...box.querySelectorAll('[data-factor]')].map((i) => {
            const text = i.value.replace(/\s/g, '').replace(',', '.');
            return text === '' ? NaN : Number(text);
        });
        const total = factors.reduce((a, b) => a * b, 1);
        output.textContent = Number.isFinite(total)
            ? total.toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' DT'
            : '—';
    };
    box.addEventListener('input', update);
    update();
});

// Invoice form: add/remove lines and preview totals (the server computes what is saved).
document.querySelectorAll('[data-sale]').forEach((form) => {
    const box = form.querySelector('[data-lines]');
    const template = document.getElementById('sale-line');
    let next = box.children.length;
    const number = (text) => Number((text || '0').replace(/\s/g, '').replace(',', '.'));
    const money = (value) => Number.isFinite(value)
        ? value.toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' DT' : '—';

    const update = () => {
        let subtotal = 0;
        let discount = 0;
        const asked = {};
        const lines = [...box.querySelectorAll('[data-line]')];
        lines.forEach((line) => {
            const lot = line.querySelector('[data-lot]').value;
            if (lot) asked[lot] = (asked[lot] || 0) + number(line.querySelector('[data-quantity]').value);
        });
        lines.forEach((line) => {
            const select = line.querySelector('[data-lot]');
            const amount = number(line.querySelector('[data-quantity]').value) * number(line.querySelector('[data-price-input]').value);
            const less = number(line.querySelector('[data-discount]').value);
            subtotal += amount;
            discount += less;
            line.querySelector('[data-line-total]').textContent = money(amount - less);
            const stock = line.querySelector('[data-stock]');
            const remaining = select.value ? Number(select.selectedOptions[0].dataset.remaining) : null;
            const over = remaining !== null && asked[select.value] > remaining;
            stock.textContent = remaining === null ? '' : `Restant : ${remaining}` + (over ? ' · quantité dépassée, la vente reste possible' : '');
            stock.classList.toggle('text-warning-emphasis', over);
            line.querySelector('[data-remove]').disabled = lines.length === 1;
        });
        Object.entries({ subtotal, discount, total: subtotal - discount }).forEach(([key, value]) => {
            form.querySelector(`[data-sum="${key}"]`).textContent = money(value);
        });
    };

    form.querySelector('[data-add]').addEventListener('click', () => {
        box.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', next++));
        box.lastElementChild.querySelector('[data-lot]').focus();
        update();
    });
    box.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove]');
        if (!button) return;
        button.closest('[data-line]').remove();
        update();
    });
    box.addEventListener('change', (event) => {
        if (!event.target.matches('[data-lot]') || !event.target.value) return;
        event.target.closest('[data-line]').querySelector('[data-price-input]').value = event.target.selectedOptions[0].dataset.price;
        update();
    });
    form.addEventListener('input', update);
    update();
});

// Fields shown only for one value of a select. Disabled while hidden, so they are neither required nor sent.
document.querySelectorAll('[data-switch]').forEach((select) => {
    const update = () => select.form.querySelectorAll('[data-when]').forEach((group) => {
        group.hidden = group.disabled = group.dataset.when !== select.value;
    });
    select.addEventListener('change', update);
    window.addEventListener('pageshow', update);
    update();
});
