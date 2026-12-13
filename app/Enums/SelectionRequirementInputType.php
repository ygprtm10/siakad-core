<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Input types supported by SPMB selection requirements (Syarat Seleksi).
 */
enum SelectionRequirementInputType: string implements HasLabel
{
    case FileUpload = 'file_upload';
    case OptionChoice = 'option_choice';
    case TextInput = 'text_input';
    case Link = 'link';
    case Signature = 'signature';

    /**
     * Get the localized display label for this requirement input type.
     */
    public function getLabel(): string
    {
        return __('spmb.selection_references.selection_requirements.input_types.'.$this->value);
    }
}
