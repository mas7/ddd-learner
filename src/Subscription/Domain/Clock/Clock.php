<?php

namespace Subscription\Domain\Clock;

interface Clock
{
    public function now(): \DateTimeImmutable;
}
