<x-action
    :can-view="auth('admin')->user()->can('deposit.view')"
    :view-route="route('admin.deposit.show', $transaction->id)"
/>
