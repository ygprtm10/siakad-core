<?php

namespace App\Filament\Academic\Support;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Services\Academic\FinalThesisSettingsService;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

abstract class ThesisSettingsPage extends Page
{
    protected const SECTION = '';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected string $view = 'filament.academic.pages.final-theses.settings';

    #[Locked]
    public array $config = [];

    public array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return FinalThesisResource::getNavigationGroup();
    }

    public static function getNavigationParentItem(): ?string
    {
        return FinalThesisResource::getNavigationParentItem();
    }

    public static function canAccess(): bool
    {
        return FinalThesisResource::canManage()
            && auth()->user()?->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value]);
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_settings.'.static::SECTION);
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $service = app(FinalThesisSettingsService::class);
        $this->config = $service->read();
        $items = static::SECTION === 'rules' ? $service->rules($this->config) : $this->config[static::SECTION];
        $this->form->fill(['items' => $items]);
    }

    public function form(Schema $schema): Schema
    {
        $labels = __('academic.thesis_settings');
        $fields = [];
        if (static::SECTION !== 'rules') {
            $inputs = [TextInput::make('name')->label($labels['name'])->required()->maxLength(120)];
            if (static::SECTION === 'stages') {
                $inputs[] = Toggle::make('has_exam')->label($labels['exam'])->default(false);
            }
            $fields[] = Repeater::make('items')->hiddenLabel()->defaultItems(0)
                ->addActionLabel($labels['add'])->columns(count($inputs))->schema($inputs);
        } else {
            $options = fn ($key) => array_column($this->config[$key], 'name', 'name');
            $weight = fn ($key) => TextInput::make($key)->label($labels['weight'])
                ->numeric()->required()->minValue(0)->maxValue(100)->step(0.01)->suffix('%');
            foreach ($this->config['stages'] as $i => $stage) {
                $inputs = [$weight("items.$i.weight_pct")];
                if ($stage['has_exam']) {
                    $inputs[] = Select::make("items.$i.requirements")->label($labels['requirements'])
                        ->multiple()->searchable()->options($options('requirements'));
                }
                $inputs[] = Repeater::make("items.$i.elements")->label($labels['elements'])
                    ->columns(2)->columnSpanFull()->defaultItems(0)->addActionLabel($labels['add'])
                    ->schema([
                        Select::make('name')->label($labels['name'])->required()->searchable()->options($options('elements')),
                        $weight('weight_pct'),
                    ]);
                $fields[] = Section::make($stage['name'])->columns(2)->schema($inputs);
            }
        }

        return $schema->statePath('data')->components($fields);
    }

    public function save(FinalThesisSettingsService $service): void
    {
        abort_unless(static::canAccess(), 403);
        $service->save(static::SECTION, $this->form->getState()['items'] ?? [], $this->config['revision']);
        $this->mount();
        Notification::make()->success()->title(__('academic.thesis_settings.saved'))->send();
    }

    protected function getViewData(): array
    {
        return ['publishing' => static::SECTION === 'rules', 'labels' => __('academic.thesis_settings')];
    }
}
