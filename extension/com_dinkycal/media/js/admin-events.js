/**
 * Event list (backend), batch dialog.
 *
 * 1. The venue list of the batch dialog is long: the search box above it hides the venues that do not
 *    contain what was typed (name or address).
 * 2. "Set venue" replaces the free-text place of the selected events. Before that is done, say how many of
 *    them have such a text (rows carry data-freetext="1") and let the user cancel.
 *
 * The dialog is cloned from a <template>, so both listeners are delegated from the document.
 */
(() => {
    document.addEventListener('input', (event) => {
        const box = event.target;

        if (!(box instanceof HTMLInputElement) || box.id !== 'batch-venue-search') {
            return;
        }

        const list = document.getElementById('batch-venue-id');
        const needle = box.value.trim().toLowerCase();

        if (!list) {
            return;
        }

        Array.from(list.options).forEach((option) => {
            // The first two entries ("no change", "remove the venue") stay visible.
            const fixed = option.value === '' || option.value === 'remove';

            option.hidden = !fixed && needle !== '' && !option.textContent.toLowerCase().includes(needle);
        });
    });

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const button = target ? target.closest('joomla-toolbar-button[task="event.batch"] button') : null;
        const venue = document.getElementById('batch-venue-id');
        const table = document.getElementById('eventList');

        // Only a venue (a number) replaces text; "remove" and "no change" do not.
        if (!button || !venue || !table || !/^\d+$/.test(venue.value)) {
            return;
        }

        const rows = Array.from(table.querySelectorAll('tbody input[name="cid[]"]:checked'))
            .map((box) => box.closest('tr'))
            .filter(Boolean);
        const withText = rows.filter((row) => row.dataset.freetext === '1').length;

        if (withText === 0) {
            return;
        }

        const message = (table.dataset.venueConfirm || '')
            .replace('%1$d', String(withText))
            .replace('%2$d', String(rows.length));

        if (message !== '' && !window.confirm(message)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
})();
