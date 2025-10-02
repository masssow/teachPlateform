<?php

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

final class AvailabilitySlotFormType extends AbstractType
{
public function buildForm(FormBuilderInterface $b, array $options): void
{
// On utilise <input type=datetime-local> côté Twig.
// Ici on reçoit des ISO UTC (string) via JSON → mapping fait dans le contrôleur.
$b
->add('startUtc', TextType::class, ['mapped' => false])
->add('endUtc', TextType::class, ['mapped' => false]);
}
}