<!-- Subtle native Filament safe return banner shown on /spmbfront during SPMB Login As impersonation -->
@if ($banner['is_impersonating'])
    <div style="margin-top: 1rem;">
        <x-filament::section compact>
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 0.625rem;">
                    <x-filament::badge color="warning" icon="heroicon-m-shield-exclamation">
                        {{ __('spmb.login_as.banner.badge') }}
                    </x-filament::badge>

                    <span style="font-size: 0.875rem; font-weight: 500;">
                        {{ __('spmb.login_as.banner.message', [
                            'name' => $banner['applicant_name'],
                            'code' => $banner['registration_number'] !== '' ? $banner['registration_number'] : '-',
                        ]) }}
                    </span>
                </div>

                <form method="POST" action="{{ $banner['leave_url'] }}" style="margin: 0;">
                    @csrf
                    <x-filament::button
                        type="submit"
                        color="warning"
                        size="sm"
                        icon="heroicon-m-arrow-uturn-left"
                    >
                        {{ __('spmb.login_as.banner.return_button') }}
                    </x-filament::button>
                </form>
            </div>
        </x-filament::section>
    </div>
@endif
