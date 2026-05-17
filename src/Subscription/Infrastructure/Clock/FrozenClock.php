<?php

namespace Subscription\Infrastructure\Clock;

use Subscription\Domain\Clock\Clock;

final class FrozenClock implements Clock
{
    public function __construct(private \DateTimeImmutable $now) {}

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }

    public function advance(\DateInterval $interval): void
    {
        $this->now = $this->now->add($interval);
    }

    public function setTo(\DateTimeImmutable $time): void
    {
        $this->now = $time;
    }
}
