<x-action
    :can-view="auth('admin')->user()->can('account.view')"
    :view-route="route('admin.account.show', $account->id)"
/>
