/**
 * Five independent conveniences for the event edit form, two of them mirroring validation
 * EventTable::check() already enforces server-side on save - this only surfaces it earlier, it
 * does not replace that check:
 *
 * 1. Most events are single-day, so the end date takes over the start date when a start date is
 *    picked, instead of forcing the admin to enter the same date twice: while the end date is
 *    empty, equal to the previous start date (a single-day event) or would end up before the new
 *    start date. A multi-day end date that is still valid is never overwritten. The "Use start
 *    date" button below the end date sets it to the start date on demand.
 * 2. Flags an end date before the start date, or (same-day only) an end time before the start
 *    time, inline as the admin edits - instead of only finding out after clicking Save.
 * 3. Adds a visible "Clear" button next to each time field - a native <input type="time">'s
 *    own clear control is a tiny hit target easy to miss, especially in a dark theme, and the
 *    only other way to empty it is selecting the hour/minute segment and pressing Delete.
 * 4. A "Save as venue" button turns the free-text location/address into a reusable venue via
 *    VenueController::quickCreate(), without leaving the event form or losing other unsaved
 *    edits on it.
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

            // The calendar fields wrap their <input> and the "open calendar" button together in
            // a flex .input-group (see media/system/js/fields/calendar.js output), and
            // addClearButton() above wraps the time fields the same way - inserting the
            // feedback right after the bare input would land it inside that flex row, between
            // the input and the button, pushing the button onto its own line. Anchor on the
            // whole wrapper instead whenever there is one.
            const anchor = field.closest('joomla-field-fancy-select') || field.closest('.choices')
                || field.closest('.field-calendar') || field.closest('.input-group') || field;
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

        function addClearButton(field) {
            const wrapper = document.createElement('div');
            wrapper.className = 'input-group';
            field.parentNode.insertBefore(wrapper, field);
            wrapper.appendChild(field);

            const label = Joomla.Text._('JCLEAR', 'Clear');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-secondary';
            button.title = label;
            button.innerHTML = '<span class="icon-cancel-circle" aria-hidden="true"></span>'
                + '<span class="visually-hidden">' + label + '</span>';
            button.addEventListener('click', function () {
                field.value = '';
                field.dispatchEvent(new Event('change', {bubbles: true}));
                field.focus();
            });
            wrapper.appendChild(button);
        }

        if (timeFrom) {
            addClearButton(timeFrom);
        }

        if (timeTo) {
            addClearButton(timeTo);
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

        // Joomla's calendar field (media/system/js/fields/calendar.js) tracks the actual submitted
        // date separately from the visible value, in a "data-alt-value" attribute -
        // JoomlaCalendar.onSubmit() overwrites .value from it right before the form posts, so
        // setting .value alone would silently revert on save.
        function copyStartToEnd() {
            dateTo.value = dateFrom.value;
            dateTo.setAttribute('data-alt-value', dateFrom.getAttribute('data-alt-value') || dateFrom.value);
        }

        // The end date follows the start date while it is empty, equal to the previous start date
        // (a single-day event) or would end up before the new start date. A multi-day event whose
        // end date is still after the new start date keeps it.
        let previousStart = dateFrom.value;

        dateFrom.addEventListener('change', function () {
            const start = dateFrom.value;

            if (start && (!dateTo.value || dateTo.value === previousStart || dateTo.value < start)) {
                copyStartToEnd();
            }

            previousStart = start;
            validate();
            updateCopyButton();
        });

        dateTo.addEventListener('change', function () {
            validate();
            updateCopyButton();
        });

        // The button lives outside the calendar field (see tmpl/event/edit.php) - it must never be
        // moved into it: the calendar widget takes the first <button> inside its field as its own,
        // reads its format from it and opens on its click. The button is only enabled while the
        // end date differs from the start date.
        const copyButton = document.getElementById('dinkycal-copy-start-date');

        function updateCopyButton() {
            if (copyButton) {
                copyButton.disabled = !dateFrom.value || dateFrom.value === dateTo.value;
            }
        }

        if (copyButton) {
            copyButton.addEventListener('click', function () {
                copyStartToEnd();
                validate();
                updateCopyButton();
            });

            updateCopyButton();
        }

        if (timeFrom) {
            timeFrom.addEventListener('change', validate);
        }

        if (timeTo) {
            timeTo.addEventListener('change', validate);
        }

        const categoryId = document.getElementById('jform_category_id');
        const published = document.getElementById('jform_published');
        const form = document.getElementById('event-form');

        if (categoryId && published && form) {
            let categoryValidationAttempted = false;

            function syncCategoryRequirement() {
                const required = published.value === '1';

                categoryId.classList.toggle('required', required);

                if (required) {
                    categoryId.setAttribute('required', '');
                } else {
                    categoryId.removeAttribute('required');

                    if (document.formvalidator) {
                        document.formvalidator.removeMarking(categoryId);
                    }
                }
            }

            function validateCategory() {
                const required = published.value === '1';
                const missing = required && !categoryId.value;

                setInvalid(categoryId, missing ? Joomla.Text._(
                    'COM_DINKYCAL_WARNING_CATEGORY_REQUIRED',
                    'A category is required for published events.'
                ) : '');

                return !missing;
            }

            // Joomla's toolbar calls Joomla.submitbutton(), which runs formvalidator.isValid()
            // before the form's submit event. Mark the category select required up front so
            // Joomla can show its standard, prominent error summary and field marking.
            syncCategoryRequirement();

            form.addEventListener('submit', function (event) {
                // Closing the form without saving must never run a check of the data: Joomla.submitform()
                // fires this event for every toolbar task, "cancel" included.
                const task = form.querySelector('input[name="task"]');

                if (task && /\.cancel$/.test(task.value)) {
                    return;
                }

                categoryValidationAttempted = true;

                if (!validateCategory()) {
                    event.preventDefault();
                }
            });

            categoryId.addEventListener('change', function () {
                if (categoryValidationAttempted) {
                    validateCategory();
                }
            });

            published.addEventListener('change', function () {
                syncCategoryRequirement();

                if (categoryValidationAttempted) {
                    validateCategory();
                }
            });
        }

        const venueId = document.getElementById('jform_venue_id');
        const location = document.getElementById('jform_location');
        const address = document.getElementById('jform_address');

        // Anchor inside address's own .controls (falling back to location's) - the .control-
        // group itself lays its .control-label/.controls out as flex columns, so appending
        // there instead would turn the button into a third, height-stretched column sitting
        // next to the field. .controls holds the input and its description in normal block
        // flow, which is where the button visually belongs, right below that description.
        // Both address and location already carry showon="venue_id:" (see event.xml), so a
        // button living inside either one's .controls automatically hides/reappears in step
        // with them via Joomla's own showon.js - no extra wiring needed here for that, and
        // once a venue exists the button is no longer relevant anyway.
        const venueControls = address ? address.closest('.controls') : null;
        const anchor = venueControls || (location ? location.closest('.controls') : null);

        if (venueId && location && anchor) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-sm btn-outline-secondary mt-2';
            // btn-sm (Atum's template.css) shrinks --btn-font-size to .8rem along with the
            // padding - keep the compact padding but put the text back at the same size as
            // every other button in the form, rather than looking like a smaller control.
            button.style.setProperty('--btn-font-size', '1rem');
            button.textContent = Joomla.Text._('COM_DINKYCAL_EVENT_SAVE_AS_VENUE', 'Save as venue');
            anchor.appendChild(button);

            button.addEventListener('click', function () {
                const title = location.value.trim();

                if (!title) {
                    location.focus();
                    return;
                }

                const form = document.getElementById('event-form');
                // Joomla's admin forms carry their CSRF token as a hidden input NAMED with the
                // token value itself (see renderControlFields()/HTMLHelper::_('form.token')) -
                // find it by elimination rather than assuming a specific name.
                const tokenInput = [...form.querySelectorAll('input[type="hidden"]')].find(function (input) {
                    return input.name !== 'task';
                });

                const body = new URLSearchParams();
                body.set('title', title);
                body.set('address', address ? address.value.trim() : '');

                if (tokenInput) {
                    body.set(tokenInput.name, tokenInput.value);
                }

                button.disabled = true;

                fetch('index.php?option=com_dinkycal&task=venue.quickCreate', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: body.toString()
                })
                    .then(function (response) {
                        return response.json();
                    })
                    .then(function (result) {
                        if (!result.success) {
                            Joomla.renderMessages({danger: [result.message || Joomla.Text._('JERROR_AN_ERROR_HAS_OCCURRED', 'An error has occurred.')]});
                            return;
                        }

                        // The dropdown is a searchable "fancy select": its list lives in the Choices
                        // instance, a plain <option> added to the <select> would not show up there.
                        const fancy = venueId.closest('joomla-field-fancy-select');
                        const choices = fancy ? fancy.choicesInstance : null;

                        if (choices) {
                            choices.setChoices([{value: String(result.id), label: result.title, selected: true}], 'value', 'label', false);
                            choices.setChoiceByValue(String(result.id));
                        } else {
                            const option = document.createElement('option');
                            option.value = String(result.id);
                            option.textContent = result.title;
                            venueId.appendChild(option);
                        }

                        venueId.value = String(result.id);
                        // The address map's lookup was embedded when the form loaded, so it
                        // cannot know about this venue until the quick-create response adds it.
                        if (window.dinkycalVenueAddresses) {
                            window.dinkycalVenueAddresses[result.id] = result.address || (address ? address.value.trim() : '');
                        }
                        // Also drives showon.js, hiding location/address/this button - the
                        // venue dropdown now shows what was just typed in free text.
                        venueId.dispatchEvent(new Event('change', {bubbles: true}));

                        const messages = {
                            success: [Joomla.Text._(
                                result.existing ? 'COM_DINKYCAL_EVENT_SAVE_AS_VENUE_EXISTING' : 'COM_DINKYCAL_EVENT_SAVE_AS_VENUE_SUCCESS',
                                result.existing ? 'This venue already exists and was selected.' : 'Venue created and selected.'
                            )]
                        };

                        // Venues with the same name or address that were not reused: a hint, nothing was merged.
                        if (Array.isArray(result.similar) && result.similar.length > 0) {
                            const names = result.similar.map(function (name) {
                                const span = document.createElement('span');
                                span.textContent = name;
                                return span.innerHTML;
                            }).join(', ');

                            messages.warning = [
                                Joomla.Text._('COM_DINKYCAL_EVENT_SAVE_AS_VENUE_SIMILAR', 'There are venues with the same name or address:').concat(' ', names)
                            ];
                        }

                        Joomla.renderMessages(messages, undefined, true, 9000);
                    })
                    .catch(function () {
                        Joomla.renderMessages({danger: [Joomla.Text._('JERROR_AN_ERROR_HAS_OCCURRED', 'An error has occurred.')]});
                    })
                    .finally(function () {
                        button.disabled = false;
                    });
            });
        }
    });
})();
