<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts\Fields;

final class TextareaField extends AccountField
{
    public function template(): string
    {
        return 'textarea';
    }
}
