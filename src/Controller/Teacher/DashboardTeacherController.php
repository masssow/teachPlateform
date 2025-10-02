<?php
// src/Controller/Teacher/TeacherDashboardController.php
namespace App\Controller\Teacher;

use App\Entity\TeacherProfile;
use App\Security\CurrentTeacherProvider;
use App\Repository\AvailabilitySlotRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/teacher', name: 'app_teacher_')]
#[IsGranted('ROLE_TEACHER')]
final class DashboardTeacherController extends AbstractController
{
    public function __construct(private CurrentTeacherProvider $currentTeacher) {}

    #[Route('/dashboard', name: 'dashboard', methods: ['GET'])]
    public function dashboard(AvailabilitySlotRepository $slotRepo): Response
    {
        /** @var TeacherProfile $profile */
        $profile = $this->currentTeacher->requireTeacherProfile();

        $user          = $profile->getUser();
        $displayName   = $user?->getFullName() ?: 'Mon profil';
        $timezone      = $profile->getTimezone() ?: 'UTC';

        // ✅ pricePerHour attendu en CENTIMES (int)
        $hourlyRateCents = $profile->getPricePerHour(); // peut être null si non saisi

        // $profileCompletion = $this->computeProfileCompletion($profile);

        $profile = $this->currentTeacher->requireTeacherProfile();

        $slots = $slotRepo->findAllForTeacher($profile);


        return $this->render('teacher/dashboard.html.twig', [
            'teacher_display_name'        => $displayName,
            'profile'        => $profile,
            'slots'          => $slots,
            'bookings'       => [],
            'languages_choices' => [],
            'subjects_choices'  => [],
            'timezone_choices'            => $timezone,
            'teacher_profile_completion'  => $profile,   // float 0..1
            'teacher_hourly_rate_cents'   => $hourlyRateCents,     // int|null (centimes)
        ]);
    }

    private function computeProfileCompletion(TeacherProfile $profile): float
    {
        // Adapte la liste si tu ajoutes d'autres champs clés
        $checks = [
            (bool) $profile->getBio(),
            !empty($profile->getLanguages()),
            !empty($profile->getSubjects()),
            (bool) $profile->getPricePerHour(), // int (centimes) attendu
            (bool) $profile->getTimezone(),
        ];

        $total = \count($checks);
        if ($total === 0) {
            return 0.0;
        }
        $score = \array_sum(\array_map(static fn($b) => $b ? 1 : 0, $checks));
        return $score / $total;
    }
}
