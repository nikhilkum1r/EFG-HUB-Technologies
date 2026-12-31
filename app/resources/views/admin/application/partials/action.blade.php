<x-action
    :can-view="auth('admin')->user()->can('application.view')"
    :view-route="route('admin.application.show', $application->id)"
/>
