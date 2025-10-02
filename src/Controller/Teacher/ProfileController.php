<?php

namespace App\Controller\Teacher;

use App\Entity\TeacherProfile;
use App\Http\JsonResponder;
use App\Security\CurrentTeacherProvider;
use App\Domain\Profile\AllowedProfileCatalogInterface; 
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;

#[Route('/teacher', name: 'teacher_')]
#[IsGranted('ROLE_TEACHER')]
final class ProfileController extends AbstractController
{
    use JsonResponder;

    public function __construct(
        private CurrentTeacherProvider $currentTeacher,
        private EntityManagerInterface $em,
        private AllowedProfileCatalogInterface $allowed,
    ) {}

    #[Route('/profile', name: 'profile_patch', methods: ['PATCH'])]
    public function patch(Request $request): JsonResponse
    {
        /** @var TeacherProfile $profile */
        $profile = $this->currentTeacher->requireTeacherProfile();

        // Parse JSON en sécurité
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return new JsonResponse(['error' => 'Corps JSON invalide'], 400);
        }
        if (!\is_array($payload)) {
            return new JsonResponse(['error' => 'Corps JSON invalide'], 400);
        }

        // PATCH partiel — n’appliquer que les clés présentes
        if (\array_key_exists('bio', $payload)) {
            $profile->setBio(\trim((string) ($payload['bio'] ?? '')));
        }

        if (\array_key_exists('languages', $payload)) {
            // normalisation
            $languages = \array_values(\array_filter(\array_map(
                static fn($v) => \trim((string) $v),
                (array) $payload['languages']
            ), static fn($v) => $v !== ''));

            // ✅ intersexe avec la whitelist du port domaine
            $allowedCodes = \array_column($this->allowed->languages(), 'code'); // ['ar','fr',...]
            $languages = \array_values(\array_intersect($languages, $allowedCodes));

            $profile->setLanguages($languages);
        }

        if (\array_key_exists('subjects', $payload)) {
            $subjects = \array_values(\array_filter(\array_map(
                static fn($v) => \trim((string) $v),
                (array) $payload['subjects']
            ), static fn($v) => $v !== ''));

            // ✅ support optionnel d’une whitelist de sujets si l’adapter l’expose
            if (\array_key_exists('subjects', $payload)) {
                $subjects = \array_values(\array_filter(\array_map(
                    static fn($v) => \trim((string) $v),
                    (array) $payload['subjects']
                ), static fn($v) => $v !== ''));

                // Optionnel : filtrage si l’implémentation propose réellement un catalogue de sujets
                $allowedSubjects = \method_exists($this->allowed, 'subjects')
                    ? \call_user_func([$this->allowed, 'subjects'])
                    : null;

                if (\is_array($allowedSubjects) && $allowedSubjects !== []) {
                    // Accepte soit ['Tajwid','Hifz', ...] soit [['code'=>'Tajwid'], ...]
                    $first = \reset($allowedSubjects);
                    $allowedSubjectCodes = \is_array($first)
                        ? \array_column($allowedSubjects, 'code')
                        : $allowedSubjects;

                    $subjects = \array_values(\array_intersect($subjects, $allowedSubjectCodes));
                }

                $profile->setSubjects($subjects);
            }


            $profile->setSubjects($subjects);
        }

        if (\array_key_exists('pricePerHour', $payload)) {
            $priceCents = $payload['pricePerHour'];
            if (!\is_int($priceCents) || $priceCents < 0) {
                return new JsonResponse(['error' => 'pricePerHour doit être un entier ≥ 0 (centimes)'], 422);
            }
            $profile->setPricePerHour($priceCents);
        }

        if (\array_key_exists('timezone', $payload)) {
            $tz = (string) $payload['timezone'];
            if ($tz !== '') { // si vide, on ignore (ne pas écraser la valeur existante)
                if (!\in_array($tz, \DateTimeZone::listIdentifiers(), true)) {
                    return new JsonResponse(['error' => 'Fuseau horaire invalide'], 422);
                }
                $profile->setTimezone($tz);
            }
        }

        // TODO meetingUrl : garder en no-op tant que le champ n’est pas en place
        // if (\array_key_exists('meetingUrl', $payload)) {
        //     $url = \trim((string) ($payload['meetingUrl'] ?? ''));
        //     if (\method_exists($profile, 'setMeetingUrl')) {
        //         $profile->setMeetingUrl($url !== '' ? $url : null);
        //     }
        // }

        $this->em->flush();

        return new JsonResponse(['success' => true], 200);
    }
}
