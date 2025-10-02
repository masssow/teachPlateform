<?php
// src/Controller/Teacher/AvailabilityController.php
namespace App\Controller\Teacher;

use DateTimeZone;
use DateTimeImmutable;
use App\Http\JsonResponder;
use App\Entity\TeacherProfile;
use App\Entity\AvailabilitySlot;
use App\Security\CurrentTeacherProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use App\Repository\AvailabilitySlotRepository;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

#[Route('/teacher', name: 'teacher_')]
#[IsGranted('ROLE_TEACHER')]
final class AvailabilityController extends AbstractController
{
    use JsonResponder;

    public function __construct(
        private CurrentTeacherProvider $currentTeacher,
        private EntityManagerInterface $em,
        private AvailabilitySlotRepository $slotRepo,
    ) {}

    #[Route('/availability', name: 'availability_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        /** @var TeacherProfile $teacher */
        $teacher = $this->currentTeacher->requireTeacherProfile();

        $payload  = json_decode($request->getContent(), true) ?? [];
        $startIso = (string)($payload['startUtc'] ?? '');
        $endIso   = (string)($payload['endUtc'] ?? '');

        try {
            $utc   = new DateTimeZone('UTC');
            $start = (new DateTimeImmutable($startIso))->setTimezone($utc);
            $end   = (new DateTimeImmutable($endIso))->setTimezone($utc);
        } catch (\Throwable) {
            return $this->fail('Format de date invalide (ISO UTC requis).');
        }

        if ($start >= $end) {
            return $this->fail('Début doit être antérieur à la fin.');
        }

        $minutes = (int)(($end->getTimestamp() - $start->getTimestamp()) / 60);
        if ($minutes < 15 || $minutes > 480) {
            return $this->fail('Durée invalide (entre 15 et 480 minutes).');
        }

        $sixMonthsAhead = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->modify('+6 months');
        if ($start > $sixMonthsAhead) {
            return $this->fail('Créneau trop éloigné (max 6 mois).');
        }

        if ($this->slotRepo->existsOverlap($teacher, $start, $end)) {
            return $this->fail('Chevauchement détecté avec un créneau existant.');
        }

        // ✅ Création et enregistrement du créneau (TeacherProfile + flags explicites)
        $slot = (new AvailabilitySlot())
            ->setTeacherProfile($teacher)     // <-- relation vers TeacherProfile
            ->setStartAt($start)
            ->setEndAt($end)
            ->setIsRecurring(false)
            ->setIsBooked(false);

        $this->em->persist($slot);
        $this->em->flush();

        $tz         = new DateTimeZone($teacher->getTimezone() ?: 'UTC');
        $startLocal = $start->setTimezone($tz)->format('Y-m-d H:i');
        $endLocal   = $end->setTimezone($tz)->format('Y-m-d H:i');

        return $this->ok([
            'slot' => [
                'id'         => $slot->getId(),
                'startLocal' => $startLocal,
                'endLocal'   => $endLocal,
                'isBooked'   => false,
            ],
        ]);
    }

    #[Route('/availability', name: 'availability_delete', methods: ['DELETE'])]
    public function delete(Request $request): JsonResponse
    {
        /** @var TeacherProfile $teacher */
        $teacher = $this->currentTeacher->requireTeacherProfile();

        $id = (int)($request->query->get('id') ?? 0);
        if ($id <= 0) {
            return $this->fail('Paramètre id manquant.');
        }

        $slot = $this->em->getRepository(AvailabilitySlot::class)->find($id);
        if (!$slot || $slot->getTeacher()?->getId() !== $teacher->getId()) {
            return $this->fail('Créneau introuvable.', status: 404);
        }

        if (method_exists($slot, 'isBooked') && $slot->isBooked()) {
            return $this->fail('Impossible de supprimer un créneau réservé.');
        }

        $this->em->remove($slot);
        $this->em->flush();

        return $this->ok();
    }
}
