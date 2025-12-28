<?php

namespace App\Domain\ValueObjects;

use InvalidArgumentException;

final readonly class Currency
{
    private const ISO_4217_PATTERN = '/^[A-Z]{3}$/';

    public function __construct(
        public string $code
    ) {
        if (!preg_match(self::ISO_4217_PATTERN, $this->code)) {
            throw new InvalidArgumentException(
                'Currency must be a valid ISO 4217 code (3 uppercase letters)'
            );
        }
    }

    public function equals(Currency $other): bool
    {
        return $this->code === $other->code;
    }

    public static function sar(): Currency
    {
        return new self('SAR');
    }
}



