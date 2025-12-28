<?php

namespace App\Application\Services;

interface ClockInterface
{
    public function now(): \DateTimeImmutable;
}

