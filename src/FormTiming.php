<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle;

use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * When a form was shown, signed, carried by a hidden field: a person needs a
 * few seconds to write; a robot posts at once, or replays an old token. The
 * signature covers the form's purpose: a token taken from one form does not
 * pass another.
 */
final readonly class FormTiming
{
    public function __construct(
        private ClockInterface $clock,
        #[Autowire(param: 'kernel.secret')]
        private string $secret,
    ) {}

    public function issue(string $purpose): string
    {
        $at = (string) $this->clock->now()->getTimestamp();

        return $at . '.' . $this->sign($purpose, $at);
    }

    /**
     * Seconds since the token was issued; null when it is missing or forged.
     */
    public function elapsed(?string $token, string $purpose): ?int
    {
        if ($token === null || preg_match('/^(\d+)\.([a-f0-9]{64})$/', $token, $parts) !== 1) {
            return null;
        }
        if (!hash_equals($this->sign($purpose, $parts[1]), $parts[2])) {
            return null;
        }

        return $this->clock->now()->getTimestamp() - (int) $parts[1];
    }

    private function sign(string $purpose, string $at): string
    {
        return hash_hmac('sha256', $purpose . '-form|' . $at, $this->secret);
    }
}
