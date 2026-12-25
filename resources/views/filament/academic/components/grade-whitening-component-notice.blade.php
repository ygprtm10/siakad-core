<!-- Logic-free 3-bullet notice callout for Pemutihan Nilai Mahasiswa (Per Komponen) modal -->
<x-filament::callout color="success" icon="heroicon-o-information-circle">
    <x-slot name="footer">
        <ul style="margin: 0; padding-left: 1.25rem; display: grid; gap: 0.35rem; list-style-type: disc; font-size: 0.875rem; line-height: 1.55; width: 100%;">
            <li>{{ __('academic.class_data.grade_whitening.modals.component.bullets.select_classes') }}</li>
            <li>{{ __('academic.class_data.grade_whitening.modals.component.bullets.fill_empty_100') }}</li>
            <li>{{ __('academic.class_data.grade_whitening.modals.component.bullets.auto_lock') }}</li>
        </ul>
    </x-slot>
</x-filament::callout>
