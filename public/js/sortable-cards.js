(() => {
    const list = document.querySelector('[data-sortable-list]');
    const form = document.querySelector('[data-sort-form]');
    const error = document.querySelector('[data-sort-error]');
    const status = document.querySelector('[data-sort-status]');

    if (!(list instanceof HTMLElement) || !(form instanceof HTMLFormElement)
        || !(error instanceof HTMLElement) || !(status instanceof HTMLElement)) {
        return;
    }

    const cards = () => [...list.querySelectorAll('[data-sortable-item]')];
    const restoreOrder = (order) => order.forEach((card) => list.append(card));
    const csrfToken = form.querySelector('input[name="_token"]').value;
    let draggedCard = null;
    let dragOrder = [];
    let saving = false;

    const saveOrder = async (previousOrder) => {
        saving = true;
        list.setAttribute('aria-busy', 'true');

        try {
            let response;
            try {
                response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ order: cards().map((card) => card.dataset.sortId) }),
                });
            } catch (fetchError) {
                if (!(fetchError instanceof TypeError)) {
                    throw fetchError;
                }

                restoreOrder(previousOrder);
                error.textContent = 'Could not connect to save the order. The previous order was restored.';
                error.hidden = false;
                return;
            }

            if (!response.ok) {
                restoreOrder(previousOrder);
                error.textContent = `Could not save the order (HTTP ${response.status}). The previous order was restored.`;
                error.hidden = false;
                return;
            }

            error.hidden = true;
            status.textContent = 'Account order saved.';
        } finally {
            saving = false;
            list.removeAttribute('aria-busy');
        }
    };

    list.addEventListener('dragstart', (event) => {
        if (saving || !(event.target instanceof Element)) {
            return;
        }

        const card = event.target.closest('[data-sortable-item]');
        if (!card) {
            return;
        }

        draggedCard = card;
        dragOrder = cards();
        card.classList.add('is-dragging');
        if (event.dataTransfer) {
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', card.dataset.sortId);
        }
    });

    list.addEventListener('dragover', (event) => {
        if (!draggedCard || !(event.target instanceof Element)) {
            return;
        }

        event.preventDefault();
        const target = event.target.closest('[data-sortable-item]');
        if (!target || target === draggedCard) {
            return;
        }

        const afterTarget = event.clientY > target.getBoundingClientRect().top + target.offsetHeight / 2;
        list.insertBefore(draggedCard, afterTarget ? target.nextElementSibling : target);
    });

    list.addEventListener('drop', async (event) => {
        event.preventDefault();
        if (!draggedCard) {
            return;
        }

        draggedCard.classList.remove('is-dragging');
        draggedCard = null;
        const orderBeforeDrop = dragOrder;
        dragOrder = [];
        await saveOrder(orderBeforeDrop);
    });

    list.addEventListener('dragend', () => {
        if (!draggedCard) {
            return;
        }

        draggedCard.classList.remove('is-dragging');
        draggedCard = null;
        restoreOrder(dragOrder);
        dragOrder = [];
    });

})();
