<?php

namespace App\Filament\Pages\Settings;

use App\Enums\RepeatCourseGradePolicy;
use App\Enums\UserRole;
use App\Models\User;
use App\Settings\AcademicSettings;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Filament SettingsPage for managing institutional academic policies (EDOM gate, attendance threshold, repeat policy, grade weights).
 */
class ManageAcademicSettings extends SettingsPage
{
    protected static string $settings = AcademicSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.setting');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.settings.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.settings.title');
    }

    public function getSavedNotificationTitle(): ?string
    {
        return __('gate.settings.saved_notification');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && ($user->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value]) || $user->can('View:ManageAcademicSettings'));
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.settings.sections.policies'))
                ->columns(2)
                ->schema([
                    Toggle::make('require_evaluation_for_grade_report')
                        ->label(__('academic.settings.fields.require_evaluation_for_grade_report'))
                        ->helperText(__('academic.settings.fields.require_evaluation_for_grade_report_helper'))
                        ->columnSpanFull(),
                    TextInput::make('min_attendance_percentage')
                        ->label(__('academic.settings.fields.min_attendance_percentage'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                    Select::make('repeat_course_grade_policy')
                        ->label(__('academic.settings.fields.repeat_course_grade_policy'))
                        ->options([
                            RepeatCourseGradePolicy::Best->value => RepeatCourseGradePolicy::Best->getLabel(),
                            RepeatCourseGradePolicy::Latest->value => RepeatCourseGradePolicy::Latest->getLabel(),
                        ])
                        ->required(),
                    TextInput::make('default_first_semester_max_credits')
                        ->label(__('academic.settings.fields.default_first_semester_max_credits'))
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(24)
                        ->required(),
                ]),
            Section::make(__('academic.settings.sections.default_grade_weights'))
                ->columns(4)
                ->schema([
                    TextInput::make('default_grade_weights.attendance')
                        ->label(__('academic.grades.components.attendance'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                    TextInput::make('default_grade_weights.assignment')
                        ->label(__('academic.grades.components.assignment'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                    TextInput::make('default_grade_weights.midterm')
                        ->label(__('academic.grades.components.midterm'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                    TextInput::make('default_grade_weights.final')
                        ->label(__('academic.grades.components.final'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100)
                        ->suffix('%')
                        ->required(),
                ]),
            Section::make(__('academic.settings.sections.graduation'))
                ->columns(2)
                ->schema([
                    TextInput::make('min_graduation_credits')
                        ->label(__('academic.settings.fields.min_graduation_credits'))
                        ->numeric()
                        ->minValue(1)
                        ->required(),
                    TextInput::make('min_graduation_gpa')
                        ->label(__('academic.settings.fields.min_graduation_gpa'))
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(4)
                        ->step(0.01)
                        ->required(),
                ]),
        ]);
    }
}
