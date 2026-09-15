/**
 * Most events are single-day, so takes over the start date into the end date field the first
 * time a start date is picked, instead of forcing the admin to enter the same date twice.
 * Never overwrites an end date the admin already set (typed or picked) - this only ever fills
 * an empty field.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const dateFrom = document.getElementById('jform_date_from');
        const dateTo = document.getElementById('jform_date_to');

        if (!dateFrom || !dateTo) {
            return;
        }

        dateFrom.addEventListener('change', function () {
            if (dateTo.value) {
                return;
            }

            // Joomla's calendar field (media/system/js/fields/calendar.js) tracks the actual
            // submitted date separately from the visible value, in a "data-alt-value"
            // attribute - JoomlaCalendar.onSubmit() overwrites .value from it right before
            // the form posts, so copying .value alone would silently revert to empty on save.
            dateTo.value = dateFrom.value;

            const altValue = dateFrom.getAttribute('data-alt-value');

            if (altValue) {
                dateTo.setAttribute('data-alt-value', altValue);
            }
        });
    });
})();
