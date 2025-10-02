<?php
// src/Controller/Catalog/TeacherBrowseController.php
namespace App\Controller\Catalog;

use App\Entity\TeacherProfile;
use App\Repository\TeacherProfileRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;

#[Route('/teachers', name: 'catalog_teacher_')]
final class TeacherBrowseController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, TeacherProfileRepository $repository): Response
    {
        $filters = [
            'subject'  => $request->query->get('subject'),
            'language' => $request->query->get('language'),
            'q'        => $request->query->get('q'),
            // penser pagination: 'page' => max(1, (int)$request->query->get('page', 1)),
        ];

        $teachers = $repository->findWithFiltersAndAvailability($filters);

        return $this->render('teacher/index.html.twig', [
            'teachers' => $teachers,
            'filters'  => $filters,
        ]);
    }

    #[Route('/{id}', name: 'app_teachershow', methods: ['GET'])]
    public function show(
        #[MapEntity(expr: 'repository.findWithAvailability(id)')] ?TeacherProfile $teacher
    ): Response {
        if (!$teacher) {
            throw $this->createNotFoundException('Professeur non trouvé');
        }

        return $this->render('teacher/show.html.twig', [
            'teacher' => $teacher,
        ]);
    }
}
