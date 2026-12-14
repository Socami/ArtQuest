<?php

namespace App\Form;

use App\Entity\Project;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ProjectType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom du projet',
                'attr' => ['placeholder' => 'Ex. : Fanart Zelda'],
            ])
            ->add('deadline', DateType::class, [
                'label' => 'Deadline',
                'input' => 'datetime_immutable',
            ])
            ->add('categories', CollectionType::class, [
                'label' => false,
                'entry_type' => DeliverableCategoryType::class,
                'allow_add' => true,
                'allow_delete' => true,
                // Calls addCategory() and removeCategory(), which set the project of each category.
                'by_reference' => false,
                'error_bubbling' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Project::class,
        ]);
    }
}
