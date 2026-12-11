<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Categorizes admission documents by submission stage (registration or re-registration).
 */
enum AdmissionDocumentStage: string implements HasColor, HasLabel
{
    case Registration = 'registration';
    case Reregistration = 'reregistration';

    /**
     * Get the localized label for this document stage.
     */
    public function getLabel(): string
    {
        return __('admission.document_stages.'.$this->value);
    }

    /**
     * Get the badge color for this document stage.
     */
    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Registration => 'info',
            self::Reregistration => 'warning',
        };
    }
}
