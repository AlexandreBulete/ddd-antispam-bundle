<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle;

use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * What the checks look at, apart from the text itself.
 */
final readonly class Submission
{
    public function __construct(
        public ?string $trap,
        public ?string $timingToken,
        public ?string $clientIp,
        public ?string $recaptchaToken = null,
    ) {}

    /**
     * From the `antispam` field of a submitted form (AntispamType).
     *
     * @param FormInterface<mixed> $antispam
     */
    public static function fromForm(FormInterface $antispam, Request $request): self
    {
        $field = static function (string $name) use ($antispam): ?string {
            if (!$antispam->has($name)) {
                return null;
            }
            $value = $antispam->get($name)->getData();

            return is_string($value) ? $value : null;
        };

        return new self($field('website'), $field('issued'), $request->getClientIp(), $field('recaptcha'));
    }
}
