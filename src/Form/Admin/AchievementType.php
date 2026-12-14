<?php

namespace App\Form\Admin;

use App\Entity\Achievement;
use App\Enum\AchievementType as AchievementTypeEnum;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class AchievementType extends AbstractType
{
    private const DIFFICULTIES = [10 => 'facile', 25 => 'moyen', 50 => 'difficile'];

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'attr' => ['rows' => 3],
            ])
            ->add('type', EnumType::class, [
                'label' => 'Type',
                'class' => AchievementTypeEnum::class,
                'choice_label' => static fn (AchievementTypeEnum $type): string => $type->label(),
            ])
            ->add('goal', IntegerType::class, [
                'label' => 'Objectif',
                'help' => 'Le nombre à atteindre. Pour « Livrables maximum », c\'est le maximum de livrables du projet.',
                'attr' => ['min' => 1],
            ])
            ->add('points', ChoiceType::class, [
                'label' => 'Points',
                'invalid_message' => 'Choisis 10, 25 ou 50 points.',
                'choices' => array_combine(
                    array_map(static fn (int $p): string => $p.' points ('.self::DIFFICULTIES[$p].')', Achievement::POINTS),
                    Achievement::POINTS,
                ),
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Achievement::class,
        ]);
    }
}
