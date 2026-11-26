<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle;

/**
 * The checks a submission goes through, cheapest first. None needs a third
 * party by default; reCAPTCHA only adds to them when enabled.
 */
final readonly class SpamGuard
{
    public function __construct(
        private FormTiming $timing,
        private ?RecaptchaVerifier $recaptcha = null,
    ) {}

    public function judge(Submission $submission, SpamPolicy $policy): Verdict
    {
        if ($submission->trap !== null && $submission->trap !== '') {
            return Verdict::Robot;
        }

        $elapsed = $this->timing->elapsed($submission->timingToken, $policy->purpose);
        if ($elapsed === null || $elapsed < $policy->minSeconds || $elapsed > $policy->maxAge) {
            return Verdict::Robot;
        }

        if (!$policy->limiter->create($submission->clientIp ?? 'unknown')->consume()->isAccepted()) {
            return Verdict::TooMany;
        }

        if ($this->recaptcha !== null && !$this->recaptcha->passes($submission->recaptchaToken, $policy->purpose, $submission->clientIp)) {
            return Verdict::Suspicious;
        }

        return Verdict::Clean;
    }

    public function recaptchaEnabled(): bool
    {
        return $this->recaptcha !== null;
    }
}
