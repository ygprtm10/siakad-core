<!-- Logic-free Rekap Kuesioner sub-navigation page for Kelas Kuliah > Rekap Kuesioner -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Light-Blue Summary Strip -->
        @include('filament.academic.components.lecture-class-summary-strip', [
            'summary' => $this->summaryViewData,
            'showParticipantsRatio' => false,
        ])

        <!-- Filters, Respondent Counter, Scale Recap Table, and Open Question Table -->
        <x-filament::section compact style="min-width: 0; width: 100%; max-width: 100%;">
            <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%;">
                <!-- 2 Native Filament 5 Filters -->
                <div style="min-width: 0; width: 100%;">
                    {{ $this->form }}
                </div>

                <!-- Respondent Counter -->
                <div style="font-size: 0.9375rem; font-weight: 700; font-variant-numeric: tabular-nums; padding-top: 0.25rem;">
                    {{ __('academic.class_data.class_questionnaire.respondent_counter', [
                        'respondents' => $this->recap['respondents_count'] ?? 0,
                        'enrolled' => $this->recap['total_enrolled'] ?? 0,
                    ]) }}
                </div>

                <!-- Scale Questions Recap Table -->
                <div style="width: 100%; max-width: 100%; overflow-x: auto; border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.5rem;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="background: #0F4C81; color: #FFFFFF;">
                                <th style="width: 4rem; padding: 0.65rem 0.75rem; text-align: center; font-weight: 600; border-bottom: 1px solid rgba(148, 163, 184, 0.35); white-space: nowrap;">
                                    {{ __('academic.class_data.class_questionnaire.columns.no') }}
                                </th>
                                <th style="padding: 0.65rem 0.75rem; text-align: left; font-weight: 600; border-bottom: 1px solid rgba(148, 163, 184, 0.35);">
                                    {{ __('academic.class_data.class_questionnaire.columns.question') }}
                                </th>
                                @if (! empty($this->recap['has_scale_questions']))
                                    <th style="width: 7.5rem; padding: 0.65rem 0.75rem; text-align: center; font-weight: 600; border-bottom: 1px solid rgba(148, 163, 184, 0.35); white-space: nowrap;">
                                        {{ __('academic.class_data.class_questionnaire.columns.average') }}
                                    </th>
                                    <th style="width: 7.5rem; padding: 0.65rem 0.75rem; text-align: center; font-weight: 600; border-bottom: 1px solid rgba(148, 163, 184, 0.35); white-space: nowrap;">
                                        {{ __('academic.class_data.class_questionnaire.columns.respondents') }}
                                    </th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->recap['scale_questions'] ?? [] as $question)
                                <tr style="border-top: 1px solid rgba(148, 163, 184, 0.22);">
                                    <td style="padding: 0.65rem 0.75rem; text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                        {{ $question['no'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; vertical-align: top; overflow-wrap: break-word;">
                                        <div>{{ $question['question_text'] }}</div>
                                        @if (! empty($question['category']))
                                            <div style="font-size: 0.75rem; opacity: 0.68; margin-top: 0.2rem;">
                                                {{ $question['category'] }}
                                            </div>
                                        @endif
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; text-align: center; font-weight: 600; font-variant-numeric: tabular-nums; vertical-align: top; white-space: nowrap;">
                                        {{ $question['average_score'] }}
                                    </td>
                                    <td style="padding: 0.65rem 0.75rem; text-align: center; font-variant-numeric: tabular-nums; vertical-align: top; white-space: nowrap;">
                                        {{ $question['respondents_count'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" style="padding: 1rem 0.75rem; text-align: center; opacity: 0.75;">
                                        {{ __('academic.class_data.class_questionnaire.empty.no_questions_for_period') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Open Question Section & Table -->
                <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 0.75rem; min-width: 0; padding-top: 0.5rem;">
                    <h3 style="margin: 0; font-size: 1rem; font-weight: 700;">
                        {{ __('academic.class_data.class_questionnaire.sections.open_question') }}
                    </h3>

                    <div style="width: 100%; max-width: 100%; overflow-x: auto; border: 1px solid rgba(148, 163, 184, 0.3); border-radius: 0.5rem;">
                        <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                            <thead>
                                <tr style="background: #0F4C81; color: #FFFFFF;">
                                    <th style="width: 4rem; padding: 0.65rem 0.75rem; text-align: center; font-weight: 600; border-bottom: 1px solid rgba(148, 163, 184, 0.35); white-space: nowrap;">
                                        {{ __('academic.class_data.class_questionnaire.columns.no') }}
                                    </th>
                                    <th style="padding: 0.65rem 0.75rem; text-align: left; font-weight: 600; border-bottom: 1px solid rgba(148, 163, 184, 0.35);">
                                        {{ __('academic.class_data.class_questionnaire.columns.question') }}
                                    </th>
                                    @if (! empty($this->recap['has_open_questions']))
                                        <th style="width: 42%; padding: 0.65rem 0.75rem; text-align: left; font-weight: 600; border-bottom: 1px solid rgba(148, 163, 184, 0.35);">
                                            {{ __('academic.class_data.class_questionnaire.columns.answers') }}
                                        </th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($this->recap['open_questions'] ?? [] as $openQuestion)
                                    <tr style="border-top: 1px solid rgba(148, 163, 184, 0.22);">
                                        <td style="padding: 0.65rem 0.75rem; text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                            {{ $openQuestion['no'] }}
                                        </td>
                                        <td style="padding: 0.65rem 0.75rem; vertical-align: top; overflow-wrap: break-word;">
                                            <div>{{ $openQuestion['question_text'] }}</div>
                                            @if (! empty($openQuestion['category']))
                                                <div style="font-size: 0.75rem; opacity: 0.68; margin-top: 0.2rem;">
                                                    {{ $openQuestion['category'] }}
                                                </div>
                                            @endif
                                        </td>
                                        <td style="padding: 0.65rem 0.75rem; vertical-align: top; overflow-wrap: break-word;">
                                            @if (! empty($openQuestion['answers']))
                                                <ul style="margin: 0; padding-left: 1.15rem; display: grid; gap: 0.35rem;">
                                                    @foreach ($openQuestion['answers'] as $answerText)
                                                        <li>{{ $answerText }}</li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <span style="opacity: 0.65;">
                                                    {{ __('academic.class_data.class_questionnaire.empty.no_answers') }}
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" style="padding: 1rem 0.75rem; text-align: center; opacity: 0.75;">
                                            {{ __('academic.class_data.class_questionnaire.empty.no_questions_for_period') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
