<?php

namespace App\Filament\Spmb\Pages;

use App\Enums\UserRole;
use App\Models\Admission\Applicant;
use App\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use STS\FilamentImpersonate\Actions\Impersonate;

/**
 * Top-level Login As page on /spmb enabling Admission Staff to impersonate an active applicant
 * directly into the /spmbfront Applicant Portal for operational support.
 */
class LoginAsApplicantPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'login-as';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = null;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    protected string $view = 'filament.spmb.pages.login-as-applicant-page';

    public static function getNavigationLabel(): string
    {
        return __('spmb.login_as.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.login_as.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.login_as.subheading');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Applicant::query()
                    ->with(['user', 'wave', 'track', 'firstChoiceProgram'])
                    ->whereHas('user', static function (Builder $query): void {
                        $query->where('is_active', true)
                            ->whereHas('roles', static fn (Builder $roleQuery) => $roleQuery->where('name', UserRole::Applicant->value));
                    }),
            )
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('initials')
                    ->label(__('spmb.applicants.columns.avatar'))
                    ->badge()
                    ->color('primary')
                    ->alignCenter(),
                TextColumn::make('full_name')
                    ->label(__('spmb.applicants.columns.applicant_identity'))
                    ->weight('bold')
                    ->description(static fn (Applicant $record): string => $record->registration_number)
                    ->searchable(['full_name', 'registration_number', 'email'])
                    ->sortable(),
                TextColumn::make('track.name')
                    ->label(__('spmb.applicants.columns.registration_channel'))
                    ->description(static fn (Applicant $record): string => $record->wave?->name ?? '-'),
                TextColumn::make('firstChoiceProgram.name')
                    ->label(__('spmb.applicants.columns.study_programs'))
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(__('admission.applicants.fields.status'))
                    ->badge(),
                TextColumn::make('email')
                    ->label(__('spmb.applicants.columns.contact'))
                    ->description(static fn (Applicant $record): ?string => $record->phone)
                    ->placeholder('-'),
            ])
            ->recordActions([
                Impersonate::make('impersonate_applicant')
                    ->label(__('spmb.login_as.action_label'))
                    ->button()
                    ->color('primary')
                    ->size('xs')
                    ->impersonateRecord(static fn (Applicant $record): ?User => ($record->user !== null && $record->user->hasRole(UserRole::Applicant->value))
                        ? $record->user
                        : null)
                    ->redirectTo(static fn (): string => url('/spmbfront'))
                    ->backTo(static fn (): string => SpmbDashboard::getUrl()),
            ])
            ->emptyStateHeading(__('spmb.login_as.empty_heading'))
            ->emptyStateDescription(__('spmb.login_as.empty_description'));
    }
}
