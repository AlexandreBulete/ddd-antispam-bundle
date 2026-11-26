<?php

declare(strict_types=1);

namespace AlexandreBulete\DddAntispamBundle\Form;

use AlexandreBulete\DddAntispamBundle\FormTiming;
use AlexandreBulete\DddAntispamBundle\SpamGuard;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * The fields the checks need, in one unmapped field to add to any public
 * form:
 *
 *     $builder->add('antispam', AntispamType::class, ['purpose' => 'comment']);
 *
 * `website` is a trap a person never fills (it hides itself, so that a theme
 * forgetting it cannot expose it), `issued` when the form was shown, signed,
 * and `recaptcha` the token, when reCAPTCHA is on. Read them back with
 * Submission::fromForm($form->get('antispam'), $request).
 */
final class AntispamType extends AbstractType
{
    public function __construct(
        private readonly FormTiming $timing,
        private readonly SpamGuard $guard,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var string $purpose */
        $purpose = $options['purpose'];
        $builder
            ->add('website', TextType::class, [
                'required' => false,
                'label' => 'antispam.trap',
                'translation_domain' => 'messages',
                'attr' => ['autocomplete' => 'off', 'tabindex' => '-1'],
                'row_attr' => ['aria-hidden' => 'true', 'style' => 'position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden'],
            ])
            ->add('issued', HiddenType::class, ['data' => $this->timing->issue($purpose)]);

        if ($this->guard->recaptchaEnabled()) {
            $builder->add('recaptcha', HiddenType::class, ['attr' => ['data-antispam-recaptcha' => $purpose]]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('purpose');
        $resolver->setAllowedTypes('purpose', 'string');
        $resolver->setDefaults([
            'mapped' => false,
            'label' => false,
            'required' => false,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'antispam';
    }
}
