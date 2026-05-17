<?php

namespace Subscription\Infrastructure\Clock;

use Subscription\Domain\Clock\Clock;

final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable();
    }
}
