<?php

namespace App\Form;

use App\Entity\DeliverableCategory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class DeliverableCategoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => false,
                'attr' => ['placeholder' => 'Nom de la catégorie'],
            ])
            ->add('expectedCount', IntegerType::class, [
                'label' => false,
                'empty_data' => '1',
                'attr' => ['min' => 1, 'max' => 50, 'aria-label' => 'Nombre d\'images'],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => DeliverableCategory::class,
        ]);
    }
}
