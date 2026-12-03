<?php

namespace App\Form;

use App\Entity\Room;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * @extends AbstractType<Room>
 */
class RoomType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Название'])
            ->add('slug', TextType::class, [
                'label' => 'Slug',
                'help' => 'Латиница, цифры и дефис, например aurora.',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Описание',
                'attr' => ['rows' => 4],
            ])
            ->add('capacity', IntegerType::class, [
                'label' => 'Вместимость, человек',
                'attr' => ['min' => 1],
            ])
            ->add('pricePerHour', IntegerType::class, [
                'label' => 'Цена за час, ₽',
                'attr' => ['min' => 0],
            ])
            ->add('imageUrl', TextType::class, [
                'label' => 'Ссылка на фото',
                'help' => 'Можно локальный путь /images/rooms/aurora.svg или абсолютный URL.',
                'required' => false,
            ])
            ->add('isActive', CheckboxType::class, [
                'label' => 'Доступна для бронирования',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Room::class,
        ]);
    }
}
