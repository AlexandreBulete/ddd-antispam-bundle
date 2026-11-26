<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * `antispam_recaptcha_site_key()`: the public key, null when reCAPTCHA is
 * off — for `@DddAntispam/recaptcha.html.twig`.
 */
final class AntispamExtension extends AbstractExtension
{
    public function __construct(
        #[Autowire(param: 'antispam.recaptcha.site_key')]
        private readonly ?string $siteKey = null,
    ) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('antispam_recaptcha_site_key', fn (): ?string => $this->siteKey)];
    }
}
