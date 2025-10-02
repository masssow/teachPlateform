<?php

// src/Form/
namespace App\Form;


use App\Entity\TeacherProfile;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\{
TextareaType, ChoiceType, TimezoneType, TextType
};
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TeacherProfileFormType extends AbstractType
{
public function buildForm(FormBuilderInterface $b, array $options): void
{
$b
->add('bio', TextareaType::class, ['required' => false, 'attr' => ['rows' => 4]])
->add('languages', ChoiceType::class, [
'choices' => $options['languages_choices'],
'multiple' => true,
'expanded' => false,
])
->add('subjects', ChoiceType::class, [
'choices' => $options['subjects_choices'],
'multiple' => true,
])
// On expose un champ "pricePerHourEuro" en string, transformé en centimes côté contrôleur
->add('pricePerHourEuro', TextType::class, [
'mapped' => false,
])
->add('timezone', TimezoneType::class, [
'placeholder' => 'Select timezone',
]);
}

public function configureOptions(OptionsResolver $r): void
{
$r->setDefaults([
'data_class' => TeacherProfile::class,
'languages_choices' => [], // injecte depuis le contrôleur
'subjects_choices' => [],
'csrf_protection' => false, // on utilise un header X-CSRF-TOKEN avec fetch
]);
}
}