<!-- Logic-free Rekap Kuesioner sub-navigation page for Kelas Kuliah > Rekap Kuesioner -->
<x-filament-panels::page>
    <div style="display: grid; grid-template-columns: minmax(0, 1fr); gap: 1.25rem; min-width: 0; width: 100%; max-width: 100%;">
        <!-- Top Read-Only Summary Strip -->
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

                <!-- Scale Questions Recap Table (Native Filament 5 fi-ta-*) -->
                <div class="fi-ta-ctn">
                    <div class="fi-ta-main">
                        <div class="fi-ta-content-ctn">
                            <table class="fi-ta-table siakad-ta-table">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 4rem;">
                                            {{ __('academic.class_data.class_questionnaire.columns.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell">
                                            {{ __('academic.class_data.class_questionnaire.columns.question') }}
                                        </th>
                                        @if (! empty($this->recap['has_scale_questions']))
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                                {{ __('academic.class_data.class_questionnaire.columns.average') }}
                                            </th>
                                            <th class="fi-ta-header-cell fi-align-center" style="width: 7.5rem;">
                                                {{ __('academic.class_data.class_questionnaire.columns.respondents') }}
                                            </th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($this->recap['scale_questions'] ?? [] as $question)
                                        <tr class="fi-ta-row">
                                            <td style="text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                {{ $question['no'] }}
                                            </td>
                                            <td style="vertical-align: top; white-space: normal; overflow-wrap: break-word;">
                                                <div>{{ $question['question_text'] }}</div>
                                                @if (! empty($question['category']))
                                                    <div style="font-size: 0.75rem; opacity: 0.68; margin-top: 0.2rem;">
                                                        {{ $question['category'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="text-align: center; font-weight: 600; font-variant-numeric: tabular-nums; vertical-align: top; white-space: nowrap;">
                                                {{ $question['average_score'] }}
                                            </td>
                                            <td style="text-align: center; font-variant-numeric: tabular-nums; vertical-align: top; white-space: nowrap;">
                                                {{ $question['respondents_count'] }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" style="padding: 1.25rem 0.75rem; text-align: center; opacity: 0.75;">
                                                {{ __('academic.class_data.class_questionnaire.empty.no_questions_for_period') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Open Question Section & Table (Native Filament 5 fi-ta-*) -->
                <div class="fi-ta-ctn fi-ta-ctn-with-header">
                    <div class="fi-ta-main">
                        <div class="fi-ta-header">
                            <h3 class="fi-ta-header-heading">
                                {{ __('academic.class_data.class_questionnaire.sections.open_question') }}
                            </h3>
                        </div>
                        <div class="fi-ta-content-ctn">
                            <table class="fi-ta-table siakad-ta-table">
                                <thead>
                                    <tr>
                                        <th class="fi-ta-header-cell fi-align-center" style="width: 4rem;">
                                            {{ __('academic.class_data.class_questionnaire.columns.no') }}
                                        </th>
                                        <th class="fi-ta-header-cell">
                                            {{ __('academic.class_data.class_questionnaire.columns.question') }}
                                        </th>
                                        @if (! empty($this->recap['has_open_questions']))
                                            <th class="fi-ta-header-cell" style="width: 42%;">
                                                {{ __('academic.class_data.class_questionnaire.columns.answers') }}
                                            </th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($this->recap['open_questions'] ?? [] as $openQuestion)
                                        <tr class="fi-ta-row">
                                            <td style="text-align: center; font-variant-numeric: tabular-nums; vertical-align: top;">
                                                {{ $openQuestion['no'] }}
                                            </td>
                                            <td style="vertical-align: top; white-space: normal; overflow-wrap: break-word;">
                                                <div>{{ $openQuestion['question_text'] }}</div>
                                                @if (! empty($openQuestion['category']))
                                                    <div style="font-size: 0.75rem; opacity: 0.68; margin-top: 0.2rem;">
                                                        {{ $openQuestion['category'] }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td style="vertical-align: top; white-space: normal; overflow-wrap: break-word;">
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
                                            <td colspan="2" style="padding: 1.25rem 0.75rem; text-align: center; opacity: 0.75;">
                                                {{ __('academic.class_data.class_questionnaire.empty.no_questions_for_period') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
