<?php

namespace App\Controller;

use App\Repository\TeacherProfileRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(TeacherProfileRepository $teacherRepo): Response
    {
        $teachers = $teacherRepo->findAll();
        return $this->render('home/index.html.twig', [
            'teachers' => $teachers,
        ]);
    }
}
