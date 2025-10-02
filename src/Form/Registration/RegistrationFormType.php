<?php

namespace App\Form\Registration;

use App\Enum\UserType;
use Symfony\Component\Form\AbstractType;
use App\Registration\DTO\RegistrationRequest;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

class RegistrationFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {

        /** @var UserType $type */
        $type = $options['user_type'];

        $builder
            ->add('firstname', TextType::class)
            ->add('lastname', TextType::class)
            ->add('email', EmailType::class)
            ->add('phone', TextType::class, ['required' => false])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => true,
                'first_options'  => ['label' => 'Mot de passe'],
                'second_options' => ['label' => 'Confirmation'],
            ])
            // champs anti-spam
            ->add('_hp', HiddenType::class, ['mapped' => true])
            ->add('_t0', HiddenType::class, ['mapped' => true]);

        if ($type === UserType::TEACHER) {
            $builder
                ->add('teacherBio', TextareaType::class, ['required' => false, 'label' => 'Présentation'])
                ->add('teacherLanguages', TextType::class, [
                    'required' => false,
                    'label' => 'Langues (ex: Arabe, Français)',
                    'help' => 'Séparez par des virgules',
                ])
                ->add('teacherPricePerHour', IntegerType::class, [
                    'required' => false,
                    'label' => 'Tarif horaire (€)',
                ]);
            // plus tard gérer les matières (subjects) :
            // ->add('teacherSubjects', TextType::class, ['required'=>false, 'help'=>'ex: Tajwid, Hifz (séparés par virgules)'])
        }
        if ($type === UserType::STUDENT) {
            $builder
                ->add('studentLevel', ChoiceType::class, [
                    'choices' => [
                        'Débutant' => 'beginner',
                        'Intermédiaire' => 'intermediate',
                        'Avancé' => 'advanced'
                    ],
                    'required' => false
                ])
                ->add('studentAge', IntegerType::class, ['required' => false]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => RegistrationRequest::class,
            'csrf_protection' => true,
            'user_type' => UserType::STUDENT, // valeur par défaut
        ]);

        $resolver->setAllowedTypes('user_type', [UserType::class]);
    }
}
