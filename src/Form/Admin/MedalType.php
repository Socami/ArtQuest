<?php

namespace App\Form\Admin;

use App\Entity\Medal;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ColorType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MedalType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
            ])
            ->add('minScore', IntegerType::class, [
                'label' => 'Score minimum',
                'help' => 'Score = livrables + jours entre la création et la deadline. La médaille au plus haut score minimum atteint est attribuée.',
                'attr' => ['min' => 0],
            ])
            ->add('color', ColorType::class, [
                'label' => 'Couleur',
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Medal::class,
        ]);
    }
}
