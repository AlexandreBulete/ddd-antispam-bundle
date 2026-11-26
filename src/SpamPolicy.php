<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle;

use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * How one form is guarded: its purpose (which signs its timing token and
 * names its reCAPTCHA action — a contact token is no comment token), its own
 * rate limiter, and how long a person takes at least, and at most.
 */
final readonly class SpamPolicy
{
    public function __construct(
        public string $purpose,
        public RateLimiterFactoryInterface $limiter,
        public int $minSeconds = 3,
        public int $maxAge = 86400,
    ) {
        if (preg_match('/^[a-z][a-z0-9_]*$/', $purpose) !== 1) {
            throw new \InvalidArgumentException(sprintf('A purpose is lowercase letters, digits and underscores, "%s" given.', $purpose));
        }
    }
}
