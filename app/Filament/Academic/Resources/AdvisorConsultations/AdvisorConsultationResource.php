<?php

namespace App\Filament\Academic\Resources\AdvisorConsultations;

use App\Filament\Academic\Resources\AdvisorConsultations\Pages\ListAdvisorConsultations;
use App\Models\Academic\AdvisorConsultation;
use App\Models\Academic\Announcement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only monitoring Resource for SIM Akademik (/academic) Portal > Konsultasi
 * (Konsultasi Pembimbing — SEVIMA list-konsultasi/1).
 *
 * TODO (Deferred Cross-Portal Integrations):
 * 1. Student Portal (Portal Mahasiswa): allow students to initiate new advisor consultation
 *    topics and post replies updating `last_post_at` and `status`.
 * 2. Lecturer PA Portal (Portal Dosen Pembimbing Akademik): allow assigned academic advisors
 *    to reply to student topics and transition `status` (not_started -> in_progress -> completed).
 * 3. Perkuliahan > KRS Integration: derive or synchronize `is_krs_approved` automatically from
 *    the student's active period record in `academic_study_plans` (`status === 'approved'`).
 */
class AdvisorConsultationResource extends Resource
{
    protected static ?string $model = AdvisorConsultation::class;

    protected static ?string $slug = 'list-konsultasi/1';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'topic';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.portal');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.consultations.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.consultations.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.consultations.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /**
     * Eager-load linked student, advisor, and academic period records for zero-N+1 rendering.
     *
     * @return Builder<AdvisorConsultation>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'academicPeriod',
            'student',
            'advisor',
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_post_at', 'desc')
            ->emptyStateHeading(__('academic.consultations.empty'))
            ->columns([
                TextColumn::make('student_nim')
                    ->label(__('academic.consultations.columns.student_nim'))
                    ->getStateUsing(static fn (AdvisorConsultation $record): string => $record->resolved_student_nim)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $subQuery) use ($search): void {
                            $subQuery->where('student_nim', 'like', "%{$search}%")
                                ->orWhereHas('student', static function (Builder $studentQuery) use ($search): void {
                                    $studentQuery->where('nim', 'like', "%{$search}%");
                                });
                        });
                    })
                    ->sortable(),

                TextColumn::make('student_name')
                    ->label(__('academic.consultations.columns.student_name'))
                    ->getStateUsing(static fn (AdvisorConsultation $record): string => $record->resolved_student_name)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $subQuery) use ($search): void {
                            $subQuery->where('student_name', 'like', "%{$search}%")
                                ->orWhereHas('student', static function (Builder $studentQuery) use ($search): void {
                                    $studentQuery->where('full_name', 'like', "%{$search}%");
                                });
                        });
                    })
                    ->sortable()
                    ->wrap(),

                TextColumn::make('advisor_nip')
                    ->label(__('academic.consultations.columns.advisor_nip'))
                    ->getStateUsing(static fn (AdvisorConsultation $record): string => $record->resolved_advisor_nip)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $subQuery) use ($search): void {
                            $subQuery->where('advisor_nip', 'like', "%{$search}%")
                                ->orWhereHas('advisor', static function (Builder $advisorQuery) use ($search): void {
                                    $advisorQuery->where('nip', 'like', "%{$search}%");
                                });
                        });
                    }),

                TextColumn::make('advisor_name')
                    ->label(__('academic.consultations.columns.advisor_name'))
                    ->getStateUsing(static fn (AdvisorConsultation $record): string => $record->resolved_advisor_name)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $subQuery) use ($search): void {
                            $subQuery->where('advisor_name', 'like', "%{$search}%")
                                ->orWhereHas('advisor', static function (Builder $advisorQuery) use ($search): void {
                                    $advisorQuery->where('full_name', 'like', "%{$search}%");
                                });
                        });
                    })
                    ->wrap(),

                TextColumn::make('topic')
                    ->label(__('academic.consultations.columns.topic'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('last_post_at')
                    ->label(__('academic.consultations.columns.last_post_at'))
                    ->formatStateUsing(static fn (AdvisorConsultation $record): string => Announcement::formatDisplayDateTime($record->last_post_at))
                    ->sortable(),

                IconColumn::make('is_krs_approved')
                    ->label(__('academic.consultations.columns.is_krs_approved'))
                    ->boolean()
                    ->alignCenter(),

                TextColumn::make('status')
                    ->label(__('academic.consultations.columns.status'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => AdvisorConsultation::statusOptions()[$state ?? ''] ?? (string) $state)
                    ->color(static fn (?string $state): string => AdvisorConsultation::statusColor($state)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdvisorConsultations::route('/'),
        ];
    }
}
