<?php
// src/Controller/AvisController.php
namespace App\Controller;

use App\Entity\Avis;
use App\Form\AvisType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AvisController extends AbstractController
{
    #[Route('/avis/nouveau', name: 'avis_nouveau')]
    public function nouveau(Request $request, EntityManagerInterface $em): Response
    {
        $avis = new Avis();
        $avis->setUtilisateur($this->getUser()); // utilisateur connecté
        $avis->setAccepte(false);

        $form = $this->createForm(AvisType::class, $avis);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($avis);
            $em->flush();

            $this->addFlash('success', 'Votre avis a été soumis et attend l’approbation de l’admin.');
            return $this->redirectToRoute('user_dashboard'); // ou une page de confirmation
        }

        return $this->render('avis/nouveau.html.twig', [
            'form' => $form->createView(),
        ]);
    }
    #[Route('/avis', name: 'avis_liste')]
    public function listeAvis(EntityManagerInterface $em): Response
    {
        $avis = $em->getRepository(Avis::class)->findBy([
            'accepte' => true
        ], ['createdAt' => 'DESC']);

        return $this->render('avis/liste.html.twig', [
            'avis' => $avis
        ]);
    }
}
