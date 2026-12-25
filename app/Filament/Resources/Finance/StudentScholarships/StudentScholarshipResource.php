<?php

namespace App\Filament\Resources\Finance\StudentScholarships;

use App\Enums\FeederFinancingCode;
use App\Filament\Resources\Finance\StudentScholarships\Pages\CreateStudentScholarship;
use App\Filament\Resources\Finance\StudentScholarships\Pages\EditStudentScholarship;
use App\Filament\Resources\Finance\StudentScholarships\Pages\ListStudentScholarships;
use App\Models\Academic\Student;
use App\Models\Finance\StudentScholarship;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament resource for assigning active scholarships and KIP-K waivers to enrolled students.
 */
class StudentScholarshipResource extends Resource
{
    protected static ?string $model = StudentScholarship::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.student_scholarships.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('finance.student_scholarships.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('finance.student_scholarships.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('finance.student_scholarships.sections.assignment'))
                ->columns(2)
                ->schema([
                    Select::make('student_id')
                        ->label(__('finance.student_scholarships.fields.student'))
                        ->options(static fn (): array => Student::query()
                            ->withoutUnitScope()
                            ->orderBy('nim')
                            ->get()
                            ->mapWithKeys(static fn (Student $student): array => [
                                $student->getKey() => sprintf('%s — %s', $student->nim, $student->full_name),
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                    Select::make('scholarship_id')
                        ->label(__('finance.student_scholarships.fields.scholarship'))
                        ->relationship('scholarship', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('start_period_id')
                        ->label(__('finance.student_scholarships.fields.start_period'))
                        ->relationship('startPeriod', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('end_period_id')
                        ->label(__('finance.student_scholarships.fields.end_period'))
                        ->helperText(__('finance.student_scholarships.fields.end_period_helper'))
                        ->relationship('endPeriod', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Toggle::make('is_active')
                        ->label(__('finance.student_scholarships.fields.is_active'))
                        ->default(true),
                    TextInput::make('notes')
                        ->label(__('finance.student_scholarships.fields.notes'))
                        ->maxLength(255),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.nim')
                    ->label(__('finance.student_scholarships.fields.nim'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.full_name')
                    ->label(__('finance.student_scholarships.fields.student'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('scholarship.name')
                    ->label(__('finance.student_scholarships.fields.scholarship'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('scholarship.feeder_financing_code')
                    ->label(__('finance.scholarships.fields.feeder_financing_code'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => FeederFinancingCode::tryFrom((string) $state)?->getLabel() ?? (string) $state)
                    ->color(static fn (?string $state): string|array|null => FeederFinancingCode::tryFrom((string) $state)?->getColor() ?? 'gray'),
                TextColumn::make('startPeriod.name')
                    ->label(__('finance.student_scholarships.fields.start_period'))
                    ->sortable(),
                TextColumn::make('endPeriod.name')
                    ->label(__('finance.student_scholarships.fields.end_period'))
                    ->placeholder(__('finance.student_scholarships.ongoing')),
                IconColumn::make('is_active')
                    ->label(__('finance.student_scholarships.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('scholarship_id')
                    ->label(__('finance.student_scholarships.fields.scholarship'))
                    ->relationship('scholarship', 'name')
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentScholarships::route('/'),
            'create' => CreateStudentScholarship::route('/create'),
            'edit' => EditStudentScholarship::route('/{record}/edit'),
        ];
    }
}
