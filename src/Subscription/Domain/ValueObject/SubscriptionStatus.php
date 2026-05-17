<?php

namespace Subscription\Domain\ValueObject;

enum SubscriptionStatus: string
{
    case Trialing = 'trialing';
    case Active   = 'active';
    case PastDue  = 'past_due';
    case Canceled = 'canceled';

    public function canTransitionTo(self $next): bool
    {
        return match (true) {
            $this === self::Trialing && $next === self::Active   => true,
            $this === self::Trialing && $next === self::Canceled => true,
            $this === self::Active   && $next === self::PastDue  => true,
            $this === self::Active   && $next === self::Canceled => true,
            $this === self::PastDue  && $next === self::Active   => true,
            $this === self::PastDue  && $next === self::Canceled => true,
            default => false,
        };
    }

    public function assertCanTransitionTo(self $next): void
    {
        if (!$this->canTransitionTo($next)) {
            throw new \DomainException(
                "Cannot transition from {$this->value} to {$next->value}."
            );
        }
    }
}
