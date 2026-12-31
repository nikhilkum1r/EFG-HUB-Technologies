/**
 * The one date picker of the admin portal and the customer pages: Flatpickr in the site's colours.
 * The field keeps the server's format (yyyy-mm-dd); the person sees and may type "14 Dec 2026".
 */
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.min.css';
import '../../css/flatpickr.css';

export function createDatePicker(input, { withTime = false, ...options } = {}) {
    const { id } = input;
    const picker = flatpickr(input, {
        // The phone's own picker is the look this replaces.
        disableMobile: true,
        altInput: true,
        // Not "filterable": the table filters must read the yyyy-mm-dd field only.
        altInputClass: input.className.replace(/\bfilterable\b/, ''),
        allowInput: true,
        dateFormat: withTime ? 'Y-m-d\\TH:i' : 'Y-m-d',
        altFormat: withTime ? 'd M Y, H:i' : 'd M Y',
        enableTime: withTime,
        time_24hr: true,
        ...options,
    });
    const visible = picker.altInput;

    visible.placeholder = withTime ? 'dd Mon yyyy, hh:mm' : 'dd Mon yyyy';
    visible.autocomplete = 'off';

    // The label must open the field the person sees.
    if (id) {
        visible.id = `${id}-picker`;
        document.querySelector(`label[for="${CSS.escape(id)}"]`)?.setAttribute('for', visible.id);
    }

    for (const attribute of ['aria-describedby', 'aria-invalid']) {
        if (input.hasAttribute(attribute)) {
            visible.setAttribute(attribute, input.getAttribute(attribute));
        }
    }

    return picker;
}
