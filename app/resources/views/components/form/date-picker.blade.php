{{--
    A date, or with `time` a date and time, picked in the site's Flatpickr
    (resources/js/admin/helpers/date-picker.js). Takes x-form.input's props plus `min` and `max`
    (yyyy-mm-dd); the value is sent as yyyy-mm-dd, or yyyy-mm-ddThh:mm.
    A Vue page uses components/form/DatePicker.vue instead.
--}}
@props([
    'name',
    'time' => false,
    'value' => null,
])

<x-form.input
    :name="$name"
    :type="$time ? 'datetime-local' : 'date'"
    :value="$value instanceof \DateTimeInterface ? $value->format($time ? 'Y-m-d\TH:i' : 'Y-m-d') : $value"
    data-date-picker
    {{ $attributes }}
/>
