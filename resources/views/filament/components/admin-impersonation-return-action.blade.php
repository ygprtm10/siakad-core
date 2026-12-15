<!-- Native Filament topbar return action displayed while an admin is impersonating a user -->
@if ($isImpersonating)
    <form method="POST" action="{{ $leaveUrl }}" class="inline-flex items-center">
        @csrf
        <x-filament::button
            type="submit"
            color="warning"
            size="sm"
            icon="heroicon-o-arrow-uturn-left"
        >
            {{ __('gate.admin_login_as.actions.return_to_admin') }}
        </x-filament::button>
    </form>
@endif
