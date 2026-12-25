<!-- Logic-free 2-tab Rekap Catatan Ujian Proposal modal (Penguji | Pembimbing) using native Filament tabs -->
<div x-data="{ activeTab: 'examiners' }" style="display: grid; gap: 1rem; min-width: 0; width: 100%; max-width: 100%;">
    <x-filament::tabs>
        <x-filament::tabs.item
            alpine-active="activeTab === 'examiners'"
            x-on:click="activeTab = 'examiners'"
            icon="heroicon-o-academic-cap"
        >
            {{ __('academic.thesis_proposals.exams.tabs.examiners') }}
        </x-filament::tabs.item>

        <x-filament::tabs.item
            alpine-active="activeTab === 'supervisors'"
            x-on:click="activeTab = 'supervisors'"
            icon="heroicon-o-users"
        >
            {{ __('academic.thesis_proposals.exams.tabs.supervisors') }}
        </x-filament::tabs.item>
    </x-filament::tabs>

    <div x-show="activeTab === 'examiners'" style="display: grid; gap: 0.75rem; min-width: 0;">
        @forelse ($recap['examiners'] ?? [] as $item)
            <div style="border: 1px solid rgba(148, 163, 184, 0.35); border-radius: 0.5rem; padding: 0.85rem 1rem; min-width: 0;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.4rem;">
                    <span style="font-weight: 600; font-size: 0.875rem;">{{ $item['lecturer_name'] }}</span>
                    <x-filament::badge color="info">{{ $item['role_label'] }}</x-filament::badge>
                </div>
                <div style="font-size: 0.75rem; opacity: 0.75; margin-bottom: 0.5rem;">
                    {{ $item['stage_name'] }} &bull; {{ $item['exam_date'] }}
                </div>
                <p style="margin: 0; font-size: 0.875rem; white-space: pre-line; overflow-wrap: break-word;">{{ $item['note'] }}</p>
            </div>
        @empty
            <div style="padding: 1.5rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75; border: 1px dashed rgba(148, 163, 184, 0.45); border-radius: 0.5rem;">
                {{ __('academic.thesis_proposals.exams.modals.empty_examiner_notes') }}
            </div>
        @endforelse
    </div>

    <div x-show="activeTab === 'supervisors'" x-cloak style="display: grid; gap: 0.75rem; min-width: 0;">
        @forelse ($recap['supervisors'] ?? [] as $item)
            <div style="border: 1px solid rgba(148, 163, 184, 0.35); border-radius: 0.5rem; padding: 0.85rem 1rem; min-width: 0;">
                <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.4rem;">
                    <span style="font-weight: 600; font-size: 0.875rem;">{{ $item['lecturer_name'] }}</span>
                    <x-filament::badge color="success">{{ $item['role_label'] }}</x-filament::badge>
                </div>
                <div style="font-size: 0.75rem; opacity: 0.75; margin-bottom: 0.5rem;">
                    {{ $item['stage_name'] }} &bull; {{ $item['exam_date'] }}
                </div>
                <p style="margin: 0; font-size: 0.875rem; white-space: pre-line; overflow-wrap: break-word;">{{ $item['note'] }}</p>
            </div>
        @empty
            <div style="padding: 1.5rem 1rem; text-align: center; font-size: 0.875rem; opacity: 0.75; border: 1px dashed rgba(148, 163, 184, 0.45); border-radius: 0.5rem;">
                {{ __('academic.thesis_proposals.exams.modals.empty_supervisor_notes') }}
            </div>
        @endforelse
    </div>
</div>
