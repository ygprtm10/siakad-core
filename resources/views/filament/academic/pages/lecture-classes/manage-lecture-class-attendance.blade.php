<x-filament-panels::page>
    @include('filament.academic.components.lecture-class-summary-strip', ['summary' => $summary, 'showParticipantsRatio' => true])

    <x-filament::section compact>
        <x-slot name="heading">{{ $labels['meeting'] }}</x-slot>
        @if ($sessions->isEmpty())
            <p>{{ $labels['empty'] }}</p>
        @else
            <div style="display:flex;flex-wrap:wrap;gap:.5rem">
                @foreach ($sessions as $session)
                    <x-filament::button wire:key="meeting-{{ $session->id }}" wire:click="selectSession({{ $session->id }})"
                        wire:dirty.attr="disabled" wire:loading.attr="disabled" :color="$sessionId === $session->id ? 'primary' : 'gray'">
                        #{{ $session->session_number }} · {{ $session->session_date?->format('d/m/Y') }}
                        @if ($session->group_number) · {{ $labels['group'] }} {{ $session->group_number }} @endif
                        · {{ $statuses[$session->status] ?? $session->status }} · {{ $session->recorded_count }} {{ $labels['recorded'] }}
                    </x-filament::button>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    @if ($selected)
        <x-filament::section compact wire:key="roster-{{ $sessionId }}">
            <x-slot name="heading">{{ $labels['meeting'] }} #{{ $selected->session_number }} · {{ $selected->session_date?->format('d/m/Y') }}</x-slot>
            <x-slot name="afterHeader">
                <x-filament::link :href="$detailUrl">{{ $labels['detail'] }}</x-filament::link>
            </x-slot>
            <p>{{ $selected->actual_topic ?: $selected->planned_topic }}</p>
            @unless ($editable)
                <p>{{ $labels['locked'] }}</p>
            @endunless
            <form wire:submit="save" style="display:grid;gap:1rem;margin-top:1rem;min-width:0">
                @if ($errors->any())
                    <x-filament::badge color="danger">{{ $errors->first() }}</x-filament::badge>
                @endif
                <div style="overflow-x:auto">
                    <table style="width:100%;text-align:left;border-spacing:.5rem;border-collapse:separate">
                        <thead>
                            <tr>
                                <th>{{ $labels['nim'] }}</th>
                                <th>{{ $labels['student'] }}</th>
                                <th>{{ $labels['status'] }}</th>
                                <th>{{ $labels['notes'] }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($original as $id => $student)
                                <tr wire:key="student-{{ $sessionId }}-{{ $id }}">
                                    <td>{{ $student['student_nim'] }}</td>
                                    <td>{{ $student['student_name'] }}</td>
                                    <td style="min-width:10rem">
                                        <x-filament::input.wrapper>
                                            <x-filament::input.select wire:model="rows.{{ $id }}.status" :disabled="! $editable"
                                                aria-label="{{ $labels['status'] }} {{ $student['student_nim'] }}">
                                                <option value="">{{ $labels['unset'] }}</option>
                                                @foreach ($options as $value => $label)
                                                    <option value="{{ $value }}">{{ $label }}</option>
                                                @endforeach
                                            </x-filament::input.select>
                                        </x-filament::input.wrapper>
                                    </td>
                                    <td style="min-width:14rem">
                                        <x-filament::input.wrapper>
                                            <x-filament::input wire:model="rows.{{ $id }}.notes" maxlength="255" :disabled="! $editable"
                                                aria-label="{{ $labels['notes'] }} {{ $student['student_nim'] }}" />
                                        </x-filament::input.wrapper>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4">{{ $labels['no_students'] }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($editable && $original)
                    <div>
                        <x-filament::button type="submit" wire:loading.attr="disabled">{{ $labels['save'] }}</x-filament::button>
                        <span wire:dirty>{{ $labels['dirty'] }}</span>
                    </div>
                @endif
            </form>
        </x-filament::section>
    @endif
</x-filament-panels::page>
