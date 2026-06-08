<?php

namespace App\Enums;

class SplitStatus
{
    const PENDING = 'pending';
    const PARTIAL = 'partial';
    const SETTLED = 'settled';

    public static function all()
    {
        return [
            self::PENDING,
            self::PARTIAL,
            self::SETTLED,
        ];
    }
}
