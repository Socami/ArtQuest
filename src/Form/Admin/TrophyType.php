<?php

namespace App\Form\Admin;

use App\Entity\Trophy;
use App\Enum\Rarity;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Constraints\NotNull;

class TrophyType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $maxSize = round(UploadedFile::getMaxFilesize() / 1_048_576, 1).' Mo';
        $imageConstraints = [
            new Image(
                maxSize: UploadedFile::getMaxFilesize(),
                mimeTypesMessage: 'Ce fichier n\'est pas une image.',
                maxSizeMessage: 'L\'image est trop lourde. Maximum : '.$maxSize.'.',
                uploadIniSizeErrorMessage: 'L\'image est trop lourde. Maximum : '.$maxSize.'.',
            ),
        ];
        if ($options['image_required']) {
            $imageConstraints[] = new NotNull(message: 'Choisis une image.');
        }

        $builder
            ->add('name', TextType::class, [
                'label' => 'Nom',
            ])
            ->add('rarity', EnumType::class, [
                'label' => 'Rareté',
                'class' => Rarity::class,
                'choice_label' => static fn (Rarity $rarity): string => $rarity->label(),
            ])
            ->add('title', TextType::class, [
                'label' => 'Titre débloqué',
            ])
            // Not mapped: the controller stores the file with FileUploader and sets the file name.
            ->add('imageFile', FileType::class, [
                'label' => 'Image',
                'mapped' => false,
                'required' => $options['image_required'],
                'help' => $options['image_required'] ? null : 'Laisse vide pour garder l\'image actuelle.',
                'attr' => ['accept' => 'image/*'],
                'constraints' => $imageConstraints,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Trophy::class,
            'image_required' => true,
        ]);
        $resolver->setAllowedTypes('image_required', 'bool');
    }
}
