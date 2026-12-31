/** Starts the picker on every <x-form.date-picker> and <x-filter.date>. */
import { createDatePicker } from '../../helpers/date-picker.js';

document.querySelectorAll('input[data-date-picker]').forEach((input) => {
    createDatePicker(input, {
        withTime: input.type === 'datetime-local',
        minDate: input.min || null,
        maxDate: input.max || null,
    });
});
