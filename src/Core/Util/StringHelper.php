<?php

namespace App\Core\Util;

use Symfony\Component\String\UnicodeString;

class StringHelper
{
    public static function camelCaseToSnakeCase(string $input): string
    {
        return (new UnicodeString($input))->snake()->toString();
    }
}