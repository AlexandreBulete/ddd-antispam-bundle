<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Spam checks for public forms, without a third party: a trap field, a
 * signed timing token, a rate limit per address — and reCAPTCHA v3 when
 * enabled. Plus rules on the text itself (links, banned words).
 *
 * @phpstan-type AntispamConfig array{recaptcha: array{enabled: bool, site_key: string, secret: string, min_score: float}}
 */
final class DddAntispamBundle extends AbstractBundle
{
    protected string $extensionAlias = 'antispam';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('recaptcha')
                    ->canBeEnabled()
                    ->info('Google reCAPTCHA v3, invisible. Adds to the default checks, never replaces them. Loads a Google script: mention it in the privacy policy.')
                    ->children()
                        ->scalarNode('site_key')->defaultValue('')->end()
                        ->scalarNode('secret')->defaultValue('')->end()
                        ->floatNode('min_score')->defaultValue(0.5)->min(0.0)->max(1.0)->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * @param array<mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        /** @var AntispamConfig $config */
        $recaptcha = $config['recaptcha'];
        $container->parameters()->set('antispam.recaptcha.site_key', $recaptcha['enabled'] ? $recaptcha['site_key'] : null);
        $container->import($this->getPath() . '/config/services.php');

        if ($recaptcha['enabled']) {
            $container->services()
                ->set(RecaptchaVerifier::class)
                ->autowire()
                ->arg('$secret', $recaptcha['secret'])
                ->arg('$minScore', $recaptcha['min_score']);
            $container->services()->get(SpamGuard::class)->arg('$recaptcha', service(RecaptchaVerifier::class));
        }
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->prependExtensionConfig('framework', [
            'translator' => ['paths' => [$this->getPath() . '/translations']],
        ]);
    }
}
