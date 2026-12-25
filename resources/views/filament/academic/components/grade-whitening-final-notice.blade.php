<!-- Logic-free 5-bullet notice callout for Pemutihan Nilai Akhir Mahasiswa modal -->
<x-filament::callout color="info" icon="heroicon-o-information-circle">
    <x-slot name="footer">
        <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; list-style-type: disc; font-size: 0.875rem; line-height: 1.55; width: 100%;">
            <li>{{ __('academic.class_data.grade_whitening.modals.final.bullets.select_classes') }}</li>
            <li>{{ __('academic.class_data.grade_whitening.modals.final.bullets.fill_empty_default') }}</li>
            <li>{{ __('academic.class_data.grade_whitening.modals.final.bullets.source_grade_scale') }}</li>
            <li>{!! __('academic.class_data.grade_whitening.modals.final.bullets.overwrite_all_rule') !!}</li>
            <li>{{ __('academic.class_data.grade_whitening.modals.final.bullets.auto_lock') }}</li>
        </ul>
    </x-slot>
</x-filament::callout>
