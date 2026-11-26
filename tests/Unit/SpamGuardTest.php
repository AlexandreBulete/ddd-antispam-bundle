<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle\Tests\Unit;

use AlexandreBulete\DddAntispamBundle\FormTiming;
use AlexandreBulete\DddAntispamBundle\RecaptchaVerifier;
use AlexandreBulete\DddAntispamBundle\Submission;
use AlexandreBulete\DddAntispamBundle\SpamGuard;
use AlexandreBulete\DddAntispamBundle\SpamPolicy;
use AlexandreBulete\DddAntispamBundle\Verdict;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class SpamGuardTest extends TestCase
{
    private MockClock $clock;
    private FormTiming $timing;
    private SpamPolicy $policy;

    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-11-24 10:00:00');
        $this->timing = new FormTiming($this->clock, 'test-secret');
    }

    #[Test]
    public function a_person_writing_for_a_while_passes(): void
    {
        $token = $this->timing->issue('contact');
        $this->clock->sleep(40);

        self::assertSame(Verdict::Clean, $this->guard()->judge(new Submission(null, $token, '192.0.2.1'), $this->policy));
    }

    #[Test]
    public function a_filled_trap_a_hasty_or_forged_form_are_robots(): void
    {
        $token = $this->timing->issue('contact');
        $guard = $this->guard();

        self::assertSame(Verdict::Robot, $guard->judge(new Submission(null, $token, '192.0.2.1'), $this->policy), 'sent at once');
        $this->clock->sleep(40);
        self::assertSame(Verdict::Robot, $guard->judge(new Submission('https://spam.example', $token, '192.0.2.1'), $this->policy), 'trap filled');
        self::assertSame(Verdict::Robot, $guard->judge(new Submission(null, substr($token, 0, -1) . (str_ends_with($token, '0') ? '1' : '0'), '192.0.2.1'), $this->policy), 'forged');
        self::assertSame(Verdict::Robot, $guard->judge(new Submission(null, null, '192.0.2.1'), $this->policy), 'no token');
        $this->clock->sleep(86400);
        self::assertSame(Verdict::Robot, $guard->judge(new Submission(null, $token, '192.0.2.1'), $this->policy), 'replayed a day later');
    }

    #[Test]
    public function an_address_sending_too_often_is_held_back(): void
    {
        $token = $this->timing->issue('contact');
        $this->clock->sleep(40);
        $guard = $this->guard(limit: 2);

        $verdicts = [];
        foreach (range(1, 3) as $attempt) {
            $verdicts[] = $guard->judge(new Submission(null, $token, '192.0.2.1'), $this->policy);
        }
        self::assertSame([Verdict::Clean, Verdict::Clean, Verdict::TooMany], $verdicts);
        self::assertSame(Verdict::TooMany, $guard->judge(new Submission(null, $token, '192.0.2.1'), $this->policy));
        self::assertSame(Verdict::Clean, $guard->judge(new Submission(null, $token, '198.51.100.7'), $this->policy), 'another address');
    }

    #[Test]
    public function a_low_recaptcha_score_makes_it_suspicious(): void
    {
        $token = $this->timing->issue('contact');
        $this->clock->sleep(40);
        $answers = [
            new JsonMockResponse(['success' => true, 'score' => 0.9, 'action' => 'contact']),
            new JsonMockResponse(['success' => true, 'score' => 0.1, 'action' => 'contact']),
            new JsonMockResponse(['success' => true, 'score' => 0.9, 'action' => 'login']),
        ];
        $recaptcha = new RecaptchaVerifier(new MockHttpClient($answers), new NullLogger(), 'secret', 0.5);
        $guard = $this->guard(recaptcha: $recaptcha);

        self::assertSame(Verdict::Clean, $guard->judge(new Submission(null, $token, '192.0.2.1', 'token'), $this->policy));
        self::assertSame(Verdict::Suspicious, $guard->judge(new Submission(null, $token, '192.0.2.1', 'token'), $this->policy));
        self::assertSame(Verdict::Suspicious, $guard->judge(new Submission(null, $token, '192.0.2.1', 'token'), $this->policy), 'other action');
        self::assertSame(Verdict::Suspicious, $guard->judge(new Submission(null, $token, '192.0.2.1'), $this->policy), 'no token');
    }

    private function guard(int $limit = 5, ?RecaptchaVerifier $recaptcha = null): SpamGuard
    {
        $limiter = new RateLimiterFactory(['id' => 'contact', 'policy' => 'sliding_window', 'limit' => $limit, 'interval' => '1 hour'], new InMemoryStorage());
        $this->policy = new SpamPolicy('contact', $limiter, 3, 86400);

        return new SpamGuard($this->timing, $recaptcha);
    }

    #[Test]
    public function a_token_from_another_form_does_not_pass(): void
    {
        $token = $this->timing->issue('comment');
        $this->clock->sleep(40);
        $guard = $this->guard();

        self::assertSame(Verdict::Robot, $guard->judge(new Submission(null, $token, '192.0.2.1'), $this->policy));
    }
}
