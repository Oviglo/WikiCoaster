<?php

namespace App\Controller;

use App\Entity\Coaster;
use App\Form\CoasterType;
use App\Repository\CategoryRepository;
use App\Repository\CoasterRepository;
use App\Repository\ParkRepository;
use App\Security\Voter\CoasterVoter;
use App\Service\DescriptionGeneratorService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class CoasterController extends AbstractController
{
    #[IsGranted("ROLE_USER")]
    #[Route('/coaster/add')]
    public function add(
        EntityManagerInterface $em,
        Request $request,
        // #[CurrentUser()] User $user
    ): Response
    {
        // Création d'une entité
        // $entity = new Coaster();
        // $entity->setName('Blue Fire');

        // $em->persist($entity); // Ajoute l'entité dans le manager
        // $em->flush(); // Exécute les requêtes

        // Utilisateur connecté
        $user = $this->getUser();

        $entity = new Coaster;
        $entity->setAuthor($user);
        // CoasterType::class => 'App\Form\CoasterType'
        $form = $this->createForm(CoasterType::class, $entity);
        // Récupère les valeurs (POST) envoyées depuis le formulaire
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($entity);
            $em->flush();

            return $this->redirectToRoute('app_coaster_index');
        }

        return $this->render('coaster/add.html.twig', [
            'coasterForm' => $form,
        ]);
    }

    #[Route('coaster/')]
    // Injection de dépendance
    public function index(
        CoasterRepository $coasterRepository,
        ParkRepository $parkRepository,
        CategoryRepository $categoryRepository,
        Request $request,
    ): Response
    {
        /** @var Coaster[] */
        $coasters = $coasterRepository->findFiltered(
            (int) $request->query->get('park'),
            (int) $request->query->get('category'),
        );
        
        return $this->render('coaster/index.html.twig', [
            'coasters' => $coasters,
            'parks' => $parkRepository->findAll(),
            'categories' => $categoryRepository->findAll(),
        ]);
    }

    #[Route('coaster/{id}/edit')]
    // Param converter
    public function edit(Coaster $entity, EntityManagerInterface $em, Request $request): Response
    {
        $this->denyAccessUnlessGranted(CoasterVoter::EDIT, $entity);
        $form = $this->createForm(CoasterType::class, $entity);
        // Récupère les valeurs (POST) envoyées depuis le formulaire
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            return $this->redirectToRoute('app_coaster_index');
        }

        return $this->render('coaster/edit.html.twig', [
            'coasterForm' => $form,
        ]);
    }

    #[Route('coaster/{id}/delete')]
    public function delete(Coaster $coaster, EntityManagerInterface $em, Request $request): Response
    {
        if ($this->isCsrfTokenValid(
            'delete'.$coaster->getId(),
            $request->request->get('_token')
        )) {
            $em->remove($coaster);
            $em->flush();

            return $this->redirectToRoute('app_coaster_index');
        }


        return $this->render('coaster/delete.html.twig', [
            'coaster' => $coaster,
        ]);
    }

    #[Route('/coaster/{id}/generate-description')]
    public function generateDescription(
        Coaster $coaster,
        DescriptionGeneratorService $dgs,
        EntityManagerInterface $em
    ): Response
    {
        $dgs->generateForCoaster($coaster);
        $em->flush();

        return $this->redirectToRoute('app_coaster_index');
    }
}
