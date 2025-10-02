<?php

namespace App\DataFixtures;

use Faker\Factory;
use App\Entity\User;
use App\Entity\Booking;
use App\Entity\Subject;
use App\Entity\TeacherProfile;
use App\Entity\StudentProfile;
use App\Entity\AvailabilitySlot;
use App\Enum\UserType; // ⬅️ import enum
use Doctrine\Persistence\ObjectManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $hasher) {}

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        $arabicFirstNames = ['Mohamed', 'Ahmed', 'Omar', 'Youssef', 'Ali', 'Fatima', 'Aïcha', 'Hassan'];
        $senegaleseLastNames = ['Diop', 'Ba', 'Ndiaye', 'Fall', 'Sow', 'Sy', 'Gueye', 'Faye'];
        $countries = ['Sénégal', 'Maroc', 'Tunisie', 'Égypte', 'Algérie'];

        // 1. Subjects
        $subjectsList = [
            ['Quran',   'Apprentissage de la récitation correcte du Coran.'],
            ['Tajwid',  'Étude des règles de prononciation du Coran.'],
            ['Hifz',    'Mémorisation du Coran pour les étudiants avancés.'],
            ['Lecture', 'Initiation à la lecture arabe du Coran.'],
        ];

        $subjectEntities = [];
        foreach ($subjectsList as [$name, $desc]) {
            $subject = new Subject();
            $subject->setName($name);
            $subject->setDescription($desc);
            $manager->persist($subject);
            $subjectEntities[] = $subject;
        }

        // 2. Étudiants
        $students = [];
        for ($i = 1; $i <= 3; $i++) {
            $student = new User();
            $student->setEmail("etudiant$i@demo.com");
            $student->setFirstName($faker->randomElement($arabicFirstNames));
            $student->setLastName($faker->randomElement($senegaleseLastNames));
            $student->setType(UserType::STUDENT); // ⬅️ IMPORTANT : remplace setRoles()
            $student->setPassword($this->hasher->hashPassword($student, 'password'));
            $student->setIsVerified(true);
            $student->setCountry($faker->randomElement($countries));
            $student->setCreatedAt(new \DateTimeImmutable());

            $manager->persist($student);
            $students[] = $student;

            $profile = new StudentProfile();
            $profile->setUser($student);                  // nullable=false → indispensable
            $profile->setLevel('Débutant');
            // $profile->setAge( ... ) si tu veux
            $manager->persist($profile);
        }

        // 3. Profs
        $teachers = [];
        for ($j = 1; $j <= 5; $j++) {
            $teacher = new User();
            $teacher->setEmail("professeur$j@demo.com");
            $teacher->setFirstName($faker->randomElement($arabicFirstNames));
            $teacher->setLastName($faker->randomElement($senegaleseLastNames));
            $teacher->setType(UserType::TEACHER); // ⬅️ IMPORTANT : remplace setRoles()
            $teacher->setPassword($this->hasher->hashPassword($teacher, 'password'));
            $teacher->setIsVerified(true);
            $teacher->setCountry($faker->randomElement($countries));
            $teacher->setCreatedAt(new \DateTimeImmutable());

            $manager->persist($teacher);
            $teachers[] = $teacher;

            $profile = new TeacherProfile();
            $profile->setUser($teacher); // nullable=false → indispensable
            $profile->setSubjects([$subjectsList[array_rand($subjectsList)][0]]); // ex: "Tajwid"
            $profile->setLanguages(['Arabe', 'Français']); // JSON array
            $profile->setBio('Prof expérimenté en Tajwid et Hifz.');
            $profile->setPricePerHour((float) mt_rand(10, 20));
            $profile->setKycStatus('VERIFIED'); // ⬅️ harmonisé avec le Twig (VERIFIED/PENDING/REJECTED)
            $profile->setCreatedAt(new \DateTimeImmutable());

            $manager->persist($profile);

            for ($k = 0; $k < 3; $k++) {
                $slot = new AvailabilitySlot();
                $slot->setTeacher($teacher);
                $slot->setStartAt(new \DateTimeImmutable("+$k days 10:00"));
                $slot->setEndAt(new \DateTimeImmutable("+$k days 11:00"));
                $slot->setIsRecurring(false);
                $slot->setIsBooked(false);
                $manager->persist($slot);
            }
        }

        $manager->flush();

        // 4. Bookings
        foreach ($students as $student) {
            foreach ($teachers as $teacher) {
                foreach ($teacher->getAvailabilitySlots() as $slot) {
                    if (!$slot->isBooked()) {
                        $booking = new Booking();
                        $booking->setStudent($student);
                        $booking->setTeacher($teacher);
                        $booking->setSlot($slot);
                        $booking->setStatus('confirmed');
                        $booking->setCreatedAt(new \DateTimeImmutable());
                        $booking->setStripeSessionId('sess_' . bin2hex(random_bytes(4)));
                        $booking->setVisioLink('https://meet.jit.si/' . uniqid('quran-teach-'));
                        $booking->setVisioProvider('jitsi');

                        $slot->setIsBooked(true);
                        $manager->persist($booking);
                        break; // un booking par élève par prof
                    }
                }
            }
        }

        $manager->flush();
    }
}
