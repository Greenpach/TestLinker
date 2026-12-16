<?php

namespace App\Modules\Catalog\Enums;

enum Platform: string
{
    case Android = 'android';
    case Ios = 'ios';
    case Web = 'web';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
