/**
 * Two independent conveniences for the event edit form's date/time fields, both mirroring
 * validation EventTable::check() already enforces server-side on save - this only surfaces it
 * earlier, it does not replace that check:
 *
 * 1. Most events are single-day, so takes over the start date into the end date field the
 *    first time a start date is picked, instead of forcing the admin to enter the same date
 *    twice. Never overwrites an end date the admin already set (typed or picked) - this only
 *    ever fills an empty field.
 * 2. Flags an end date before the start date, or (same-day only) an end time before the start
 *    time, inline as the admin edits - instead of only finding out after clicking Save.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const dateFrom = document.getElementById('jform_date_from');
        const dateTo = document.getElementById('jform_date_to');
        const timeFrom = document.getElementById('jform_time_from');
        const timeTo = document.getElementById('jform_time_to');

        if (!dateFrom || !dateTo) {
            return;
        }

        function setInvalid(field, message) {
            field.classList.toggle('is-invalid', Boolean(message));

            // The calendar fields wrap their <input> and the "open calendar" button together
            // in a flex .input-group (see media/system/js/fields/calendar.js output) - inserting
            // the feedback right after the bare input would land it inside that flex row,
            // between the input and the button, pushing the button onto its own line. Anchor
            // on the whole .field-calendar wrapper instead when there is one; a plain input
            // (e.g. the time fields) has no such wrapper, so falls back to the field itself.
            const anchor = field.closest('.field-calendar') || field;
            let feedback = anchor.nextElementSibling;

            if (!feedback || !feedback.classList.contains('dinkycal-inline-feedback')) {
                feedback = document.createElement('div');
                feedback.className = 'invalid-feedback dinkycal-inline-feedback';
                anchor.insertAdjacentElement('afterend', feedback);
            }

            feedback.textContent = message || '';
            // Not relying on Bootstrap's ".is-invalid ~ .invalid-feedback" CSS here: since the
            // feedback anchors on .field-calendar rather than the <input> itself for calendar
            // fields, it is no longer a sibling of the element actually carrying .is-invalid,
            // so that selector would never match.
            feedback.style.display = message ? 'block' : 'none';
        }

        function validate() {
            const dateInvalid = dateFrom.value && dateTo.value && dateTo.value < dateFrom.value;
            setInvalid(dateTo, dateInvalid ? Joomla.Text._(
                'COM_DINKYCAL_WARNING_END_DATE_BEFORE_START_DATE',
                'The end date must not be before the start date.'
            ) : '');

            if (!timeFrom || !timeTo) {
                return;
            }

            const sameDay = dateFrom.value && dateTo.value && dateFrom.value === dateTo.value;
            const timeInvalid = sameDay && timeFrom.value && timeTo.value && timeTo.value < timeFrom.value;
            setInvalid(timeTo, timeInvalid ? Joomla.Text._(
                'COM_DINKYCAL_WARNING_END_TIME_BEFORE_START_TIME',
                'The end time must not be before the start time.'
            ) : '');
        }

        dateFrom.addEventListener('change', function () {
            if (!dateTo.value) {
                // Joomla's calendar field (media/system/js/fields/calendar.js) tracks the
                // actual submitted date separately from the visible value, in a
                // "data-alt-value" attribute - JoomlaCalendar.onSubmit() overwrites .value
                // from it right before the form posts, so copying .value alone would
                // silently revert to empty on save.
                dateTo.value = dateFrom.value;

                const altValue = dateFrom.getAttribute('data-alt-value');

                if (altValue) {
                    dateTo.setAttribute('data-alt-value', altValue);
                }
            }

            validate();
        });

        dateTo.addEventListener('change', validate);

        if (timeFrom) {
            timeFrom.addEventListener('change', validate);
        }

        if (timeTo) {
            timeTo.addEventListener('change', validate);
        }
    });
})();
