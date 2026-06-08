<?php

namespace App\Enums;

class ExpenseType
{
    const PERSONAL = 'personal';
    const GROUP = 'group';

    public static function all()
    {
        return [
            self::PERSONAL,
            self::GROUP,
        ];
    }
}
