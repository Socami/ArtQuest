<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProfileType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('pseudo', TextType::class, [
                'label' => 'Pseudo',
                'attr' => ['autocomplete' => 'username'],
            ])
            // Radio buttons, shown as a 4 × 2 grid of images by profile/edit.html.twig.
            ->add('avatar', ChoiceType::class, [
                'label' => 'Avatar',
                'expanded' => true,
                'choices' => array_combine(
                    array_map(static fn (int $i): string => 'Avatar '.$i, range(1, \count(User::AVATARS))),
                    User::AVATARS,
                ),
                'invalid_message' => 'Choisis un des avatars proposés.',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
