<?php

namespace App\Enums;

class TransactionType
{
    const RECEIVED = 'received';
    const PAID = 'paid';

    public static function all()
    {
        return [
            self::RECEIVED,
            self::PAID,
        ];
    }
}