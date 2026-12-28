import.meta.glob('../images/admin/*', { eager: true, query: '?url', import: 'default' });

document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});

document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }
    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');
    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(button => {
        if (!button.disabled) {
            button.dataset.submissionDisabled = 'true';
            button.disabled = true;
        }
    });
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach(form => {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        form.querySelectorAll('[data-submission-disabled]').forEach(button => {
            button.disabled = false;
            delete button.dataset.submissionDisabled;
        });
    });
});

const passwordToggle = document.querySelector('[data-password-toggle]');
if (passwordToggle) {
    const input = document.getElementById('password');
    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        passwordToggle.textContent = show ? 'Hide' : 'Show';
        passwordToggle.setAttribute('aria-pressed', String(show));
    });
}

const navigationDropdowns = [...document.querySelectorAll('[data-navigation-dropdown]')].map(group => {
    const trigger = group.querySelector('[data-dropdown-trigger]');
    const panel = group.querySelector('[data-dropdown-panel]');
    let closeTimer;
    let open = false;
    let restoringFocus = false;

    const positionPanel = () => {
        if (!open) return;
        const anchor = trigger.getBoundingClientRect();
        const width = panel.offsetWidth;
        const height = panel.offsetHeight;
        const margin = 12;
        let left;
        let top;
        if (group.dataset.dropdownPlacement === 'below') {
            left = anchor.right - width;
            top = group.getBoundingClientRect().bottom + 4;
        } else {
            left = document.querySelector('[data-sidebar]').getBoundingClientRect().right + 4;
            top = anchor.top;
            if (left + width > window.innerWidth - margin) {
                left = anchor.right - width;
                top = anchor.bottom + 4;
            }
        }
        panel.style.left = `${Math.max(margin, Math.min(left, window.innerWidth - width - margin))}px`;
        panel.style.top = `${Math.max(margin, Math.min(top, window.innerHeight - height - margin))}px`;
    };
    const close = (restoreFocus = false) => {
        window.clearTimeout(closeTimer);
        if (open) panel.hidePopover();
        open = false;
        trigger.setAttribute('aria-expanded', 'false');
        if (restoreFocus) {
            restoringFocus = true;
            trigger.focus({ preventScroll: true });
            restoringFocus = false;
        }
    };
    const show = () => {
        window.clearTimeout(closeTimer);
        if (!open) {
            document.querySelectorAll('[data-dropdown-panel]:popover-open').forEach(other => {
                if (other !== panel) other.dispatchEvent(new Event('navigation-close'));
            });
            panel.showPopover();
            open = true;
        }
        trigger.setAttribute('aria-expanded', 'true');
        positionPanel();
    };
    const scheduleClose = () => {
        window.clearTimeout(closeTimer);
        closeTimer = window.setTimeout(() => {
            if (!group.matches(':hover') && !panel.matches(':hover') && !group.contains(document.activeElement)) close();
        }, 200);
    };
    group.addEventListener('pointerenter', event => {
        if (event.pointerType === 'mouse') show();
    });
    group.addEventListener('pointerleave', scheduleClose);
    panel.addEventListener('pointerenter', () => window.clearTimeout(closeTimer));
    panel.addEventListener('pointerleave', scheduleClose);
    panel.addEventListener('navigation-close', () => close());
    trigger.addEventListener('click', () => open ? close() : show());
    group.addEventListener('focusin', event => {
        if (restoringFocus) return;
        if (event.target !== trigger || trigger.matches(':focus-visible')) show();
    });
    group.addEventListener('focusout', event => {
        if (!group.contains(event.relatedTarget)) close();
    });
    group.addEventListener('keydown', event => {
        if (event.key === 'Escape' && open) {
            event.preventDefault();
            event.stopPropagation();
            close(true);
        } else if (event.target === trigger && ['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            show();
            const items = panel.querySelectorAll('a[href], button');
            (event.key === 'ArrowUp' ? items[items.length - 1] : items[0])?.focus();
        }
    });
    document.addEventListener('pointerdown', event => {
        if (!group.contains(event.target)) close();
    });
    window.addEventListener('resize', () => close());
    window.addEventListener('scroll', event => {
        if (!panel.contains(event.target)) close();
    }, true);

    return { group, close };
});

const sidebar = document.querySelector('[data-sidebar]');
if (sidebar) {
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const overlay = document.querySelector('[data-sidebar-overlay]');
    const close = document.querySelector('[data-sidebar-close]');
    const mobile = window.matchMedia('(max-width: 900px)');
    let open = false;
    const update = (value, restore = false) => {
        open = mobile.matches && value;
        document.body.toggleAttribute('data-sidebar-open', open);
        document.body.style.overflow = open ? 'hidden' : '';
        overlay.hidden = !open;
        sidebar.inert = mobile.matches && !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open) close.focus();
        if (restore) toggle.focus();
        if (!open) navigationDropdowns.filter(dropdown => sidebar.contains(dropdown.group)).forEach(dropdown => dropdown.close());
    };
    toggle.addEventListener('click', () => update(!open));
    close.addEventListener('click', () => update(false, true));
    overlay.addEventListener('click', () => update(false, true));
    mobile.addEventListener('change', () => update(false));
    document.addEventListener('keydown', (event) => {
        if (!open) return;
        if (event.key === 'Escape') update(false, true);
        if (event.key === 'Tab') {
            const focusable = [...sidebar.querySelectorAll('a, button')].filter(el => el.getClientRects().length);
            const first = focusable[0];
            const last = focusable.at(-1);
            if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
            else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
        }
    });
    update(false);
}
document.addEventListener('click', (event) => {
    const addRow = event.target.closest('[data-repeat-add]');
    if (addRow) {
        const rows = addRow.closest('[data-repeat-group]').querySelector('[data-repeat-rows]');
        const template = rows.querySelector('[data-repeat-row]');
        if (template) {
            const clone = template.cloneNode(true);
            const indexes = [...rows.querySelectorAll('[name]')].map(input => Number(input.name.match(/\[(\d+)\]/)?.[1] ?? 0));
            const nextIndex = Math.max(0, ...indexes) + 1;
            clone.querySelectorAll('input,select,textarea').forEach(input => {
                input.name = input.name.replace(/\[\d+\]/, `[${nextIndex}]`);
                input.value = '';
            });
            rows.append(clone);
        }
    }
    const removeRow = event.target.closest('[data-remove-row]');
    if (removeRow) {
        const row = removeRow.closest('[data-repeat-row]');
        const rows = row.parentElement;
        if (rows.children.length > 1) {
            row.remove();
        } else {
            row.querySelectorAll('input,select,textarea').forEach(input => input.value = '');
        }
    }
    const addButton = event.target.closest('[data-add-table]');
    if (addButton) {
        const label = document.createElement('label');
        label.append('Guests');
        const input = document.createElement('input');
        input.type = 'number';
        input.name = `${addButton.dataset.field}[]`;
        input.min = '1';
        input.max = addButton.dataset.max;
        input.required = true;
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.dataset.removeTable = '';
        remove.textContent = 'Remove';
        label.append(input, remove);
        addButton.closest('[data-table-people]').querySelector('[data-table-rows]').append(label);
    }
    if (event.target.closest('[data-remove-table]')) {
        event.target.closest('label').remove();
    }
});

const drinksDate = document.querySelector('[data-drinks-date]');
const updateDrinksCatalogue = () => {
    const selectedType = drinksDate.value.endsWith('-12-31') ? 'nye' : 'christmas';
    document.querySelectorAll('[data-drinks-catalogue]').forEach(row => {
        const active = row.dataset.drinksCatalogue === selectedType;
        row.hidden = !active;
        row.querySelectorAll('input').forEach(input => input.disabled = !active);
    });
};
if (drinksDate) {
    drinksDate.addEventListener('change', updateDrinksCatalogue);
    updateDrinksCatalogue();
}

const bookingForm = document.querySelector('[data-booking-form]');
if (bookingForm) {
    const eventSelect = bookingForm.querySelector('[name="booking_place_id"]');
    const availabilityMessage = bookingForm.querySelector('[data-booking-availability]');
    const estimate = bookingForm.querySelector('[data-booking-estimate]');
    const tickets = bookingForm.querySelector('[name="tickets"]');
    const money = new Intl.NumberFormat('en-GB', { style: 'currency', currency: 'GBP' });
    let available = null;
    let pendingAvailability = null;

    const updateBooking = () => {
        if (!available) return;
        const ticketEvent = available.event.category === 1;
        bookingForm.querySelector('[data-ticket-quantity]').hidden = !ticketEvent;
        tickets.disabled = !ticketEvent;
        tickets.min = ticketEvent ? '2' : '0';
        tickets.max = String(available.tickets);
        let quantity = ticketEvent ? Number(tickets.value) : 0;
        bookingForm.querySelectorAll('[data-table-people]').forEach(group => {
            group.hidden = ticketEvent;
            group.disabled = ticketEvent;
            group.querySelector('[data-add-table]').disabled = ticketEvent || available.event.sold === 1 || group.querySelectorAll('[data-table-rows] input').length >= available[group.dataset.capacityKey];
            if (!ticketEvent) {
                group.querySelectorAll('[data-table-rows] input').forEach(input => quantity += Number(input.value));
            }
        });
        const pricePence = Math.round(Number(available.event.price) * 100);
        const totalInput = bookingForm.querySelector('[name="total_amount"]');
        const paidInput = bookingForm.querySelector('[name="deposit_amount"]');
        const discountPence = Math.round(Number(bookingForm.querySelector('[name="discount"]').value) * 100);
        const totalPence = totalInput.value === '' ? quantity * pricePence + Math.round(Number(bookingForm.dataset.cheeseAmount) * 100) : Math.round(Number(totalInput.value) * 100);
        const paidPence = paidInput.value === '' ? Math.min(totalPence - discountPence, quantity * 2000) : Math.round(Number(paidInput.value) * 100);
        const bankPaid = bookingForm.querySelector('[name="payment_status"]').value === 'BANK TRANSFER SUCCESS';
        estimate.textContent = `${quantity} guests · Total ${money.format(totalPence / 100)} · Paid ${money.format((bankPaid ? totalPence - discountPence : paidPence) / 100)} · Balance ${money.format(Math.max(0, bankPaid ? 0 : totalPence - discountPence - paidPence) / 100)}`;
    };

    const loadAvailability = async () => {
        pendingAvailability?.abort();
        pendingAvailability = new AbortController();
        const option = eventSelect.selectedOptions[0];
        available = null;
        estimate.textContent = '';
        if (!option) return;
        availabilityMessage.textContent = 'Checking available places…';
        const url = new URL(option.dataset.availabilityUrl, location.href);
        if (bookingForm.dataset.orderId) url.searchParams.set('order_id', bookingForm.dataset.orderId);
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', signal: pendingAvailability.signal });
            if (!response.ok) throw new Error('Availability unavailable');
            available = (await response.json()).data;
            availabilityMessage.textContent = available.event.sold === 1 ? 'This event is marked sold out.' : available.event.category === 1 ? `${available.tickets} tickets available · ${money.format(Number(available.event.price))} per guest` : `${available.ten} tables of ten and ${available.twelve} larger tables available · ${money.format(Number(available.event.price))} per guest`;
            updateBooking();
        } catch (error) {
            if (error.name !== 'AbortError') availabilityMessage.textContent = 'Availability could not be loaded. It will be checked when you save.';
        }
    };
    eventSelect.addEventListener('change', loadAvailability);
    bookingForm.addEventListener('input', updateBooking);
    bookingForm.addEventListener('change', updateBooking);
    bookingForm.addEventListener('click', updateBooking);
    loadAvailability();
}
