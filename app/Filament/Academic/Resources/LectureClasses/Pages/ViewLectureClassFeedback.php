<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassFeedbackService;
use App\Services\Academic\LectureClassRosterService;
use BackedEnum;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ViewLectureClassFeedback extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected string $view = 'filament.academic.pages.lecture-classes.view-lecture-class-feedback';

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_feedback.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_feedback.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_feedback.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_feedback.navigation_label');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record)
            && auth()->user()?->hasAnyRole([UserRole::SuperAdmin->value, UserRole::AcademicAdmin->value]);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(['record' => $this->record]), 403);

        return [
            'summary' => app(LectureClassRosterService::class)->buildClassSummaryViewData($this->record),
            'comments' => app(LectureClassFeedbackService::class)->comments($this->record),
            'labels' => __('academic.class_data.class_feedback'),
        ];
    }
}
