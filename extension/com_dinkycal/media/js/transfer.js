/**
 * Export / Import screen: refuse a file the server would not accept before it is uploaded.
 * Above post_max_size PHP throws away the whole request, which would otherwise only show up as a
 * misleading "security token did not match" error.
 */
(() => {
    const input = document.getElementById('dinkycal-upload');

    if (!input) {
        return;
    }

    const max = parseInt(input.dataset.maxBytes || '0', 10);

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];

        input.setCustomValidity(max > 0 && file && file.size > max ? input.dataset.tooBig : '');
        input.reportValidity();
    });
})();
