/**
 * Export / Import screen.
 *
 * 1. Refuse a file the server would not accept before it is uploaded. Above post_max_size PHP
 *    throws away the whole request, which would otherwise only show up as a misleading
 *    "security token did not match" error.
 * 2. Show only the options of the chosen export format.
 * 3. After an action whose result lives in another tab (export saved on the server, upload,
 *    analysis, import), switch to that tab: the server leaves its name in #dinkycal-open-tab.
 */
(() => {
    const input = document.getElementById('dinkycal-upload');

    if (input) {
        const max = parseInt(input.dataset.maxBytes || '0', 10);

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];

            input.setCustomValidity(max > 0 && file && file.size > max ? input.dataset.tooBig : '');
            input.reportValidity();
        });
    }

    // The export form: only the options of the chosen format are shown (all of them without JS).
    const formats = document.querySelectorAll('input[name="format"]');

    if (formats.length) {
        const sync = () => {
            const chosen = document.querySelector('input[name="format"]:checked');

            document.querySelectorAll('[data-format-panel]').forEach((panel) => {
                panel.hidden = !!chosen && panel.dataset.formatPanel !== chosen.value;
            });
        };

        formats.forEach((radio) => radio.addEventListener('change', sync));
        sync();
    }

    const marker = document.getElementById('dinkycal-open-tab');

    if (marker) {
        const tab = marker.dataset.tab;
        let tries = 0;

        // The tab buttons are built by the joomla-tab element once it is defined; wait for them.
        const open = () => {
            const button = document.querySelector('joomla-tab button[aria-controls="' + tab + '"]');

            if (button) {
                button.click();
            } else if (tries++ < 40) {
                setTimeout(open, 50);
            }
        };

        open();
    }
})();
