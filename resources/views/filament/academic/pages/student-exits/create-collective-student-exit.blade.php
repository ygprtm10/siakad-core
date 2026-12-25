<x-filament-panels::page>
    <div style="min-width: 0; width: 100%; max-width: 100%; display: flex; flex-direction: column; gap: 1rem;">
        {{-- 3 compact workflow instruction cards --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr)); gap: 0.75rem;">
            <div style="border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 0.75rem 1rem; background-color: #f8fafc;">
                <div style="font-size: 0.8125rem; font-weight: 700; color: #1e3a8a; margin-bottom: 0.25rem;">
                    {{ __('academic.administrasi.student_exit.collective.cards.step1_title') }}
                </div>
                <div style="font-size: 0.75rem; color: #475569; line-height: 1.4;">
                    {{ __('academic.administrasi.student_exit.collective.cards.step1_desc') }}
                </div>
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 0.75rem 1rem; background-color: #f8fafc;">
                <div style="font-size: 0.8125rem; font-weight: 700; color: #1e3a8a; margin-bottom: 0.25rem;">
                    {{ __('academic.administrasi.student_exit.collective.cards.step2_title') }}
                </div>
                <div style="font-size: 0.75rem; color: #475569; line-height: 1.4;">
                    {{ __('academic.administrasi.student_exit.collective.cards.step2_desc') }}
                </div>
            </div>

            <div style="border: 1px solid #e2e8f0; border-radius: 0.5rem; padding: 0.75rem 1rem; background-color: #f8fafc;">
                <div style="font-size: 0.8125rem; font-weight: 700; color: #1e3a8a; margin-bottom: 0.25rem;">
                    {{ __('academic.administrasi.student_exit.collective.cards.step3_title') }}
                </div>
                <div style="font-size: 0.75rem; color: #475569; line-height: 1.4;">
                    {{ __('academic.administrasi.student_exit.collective.cards.step3_desc') }}
                </div>
            </div>
        </div>

        {{-- Unresolved ambiguous / invalid token banners --}}
        @if ($hasParsed && (! empty($ambiguousMatches) || ! empty($invalidMatches)))
            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                @if (! empty($ambiguousMatches))
                    <div style="border: 1px solid #f59e0b; border-radius: 0.5rem; padding: 0.875rem 1rem; background-color: #fffbeb;">
                        <div style="font-size: 0.8125rem; font-weight: 700; color: #92400e; margin-bottom: 0.5rem;">
                            {{ __('academic.administrasi.student_exit.collective.ambiguous_heading', ['count' => count($ambiguousMatches)]) }}
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 0.625rem;">
                            @foreach ($ambiguousMatches as $ambIndex => $group)
                                <div style="border: 1px solid #fde68a; border-radius: 0.375rem; padding: 0.5rem 0.75rem; background-color: #ffffff;">
                                    <div style="font-size: 0.75rem; font-weight: 600; color: #78350f; margin-bottom: 0.375rem;">
                                        {{ __('academic.administrasi.student_exit.collective.token_label', ['token' => $group['token']]) }}
                                    </div>
                                    <div style="display: flex; flex-wrap: wrap; gap: 0.375rem;">
                                        @foreach ($group['candidates'] as $candidate)
                                            <x-filament::button
                                                type="button"
                                                size="xs"
                                                color="warning"
                                                outlined
                                                wire:click="resolveAmbiguousCandidate({{ $ambIndex }}, {{ $candidate['student_id'] }})"
                                            >
                                                {{ $candidate['student_label'] }} ({{ $candidate['study_program_label'] }})
                                            </x-filament::button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if (! empty($invalidMatches))
                    <div style="border: 1px solid #ef4444; border-radius: 0.5rem; padding: 0.875rem 1rem; background-color: #fef2f2;">
                        <div style="font-size: 0.8125rem; font-weight: 700; color: #991b1b; margin-bottom: 0.5rem;">
                            {{ __('academic.administrasi.student_exit.collective.invalid_heading', ['count' => count($invalidMatches)]) }}
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 0.5rem;">
                            @foreach ($invalidMatches as $invalid)
                                <span style="display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.25rem 0.625rem; border-radius: 0.375rem; background-color: #fee2e2; color: #991b1b; font-size: 0.75rem;">
                                    <strong>{{ $invalid['token'] }}</strong>: {{ $invalid['reason'] }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- Native Filament 5 Form (Step 1 Textarea + Step 2 Defaults + Step 3 Repeater) --}}
        <div style="min-width: 0; width: 100%; max-width: 100%;">
            {{ $this->form }}
        </div>
    </div>
</x-filament-panels::page>
