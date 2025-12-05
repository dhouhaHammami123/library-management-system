<?php

namespace App\Controller\User;


use App\Entity\Emprunt;
use App\Entity\Livre;
use App\Repository\EmpruntRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/user/emprunts')]
#[IsGranted('ROLE_USER')]
class EmpruntController extends AbstractController
{
    #[Route('/', name: 'emprunt_liste')]
    public function liste(EmpruntRepository $empruntRepo): Response
    {
        $user = $this->getUser();
        $emprunts = $empruntRepo->findBy(['user' => $user], ['dateEmprunt' => 'DESC']);

        return $this->render('user/emprunt/liste.html.twig', [
            'emprunts' => $emprunts,
        ]);
    }

    #[Route('/emprunter/{id}', name: 'emprunt_create')]
    public function emprunter(Livre $livre, EntityManagerInterface $em): Response
    {
        // Vérifier si le livre est disponible (quantité > 0)
        if (!$livre->isDisponible()) {
            $this->addFlash('danger', 'Ce livre n\'est plus disponible en stock.');
            return $this->redirectToRoute('user_livres');
        }

        // Vérifier si l'utilisateur n'a pas déjà emprunté ce livre
        $user = $this->getUser();
        $empruntExistant = $em->getRepository(Emprunt::class)->findOneBy([
            'user' => $user,
            'livre' => $livre,
            'dateRetourReelle' => null
        ]);

        if ($empruntExistant) {
            $this->addFlash('warning', 'Vous avez déjà emprunté ce livre.');
            return $this->redirectToRoute('emprunt_liste');
        }

        // Créer l'emprunt
        $emprunt = new Emprunt();
        $emprunt->setUser($user);
        $emprunt->setLivre($livre);
        $emprunt->setDateEmprunt(new \DateTime());
        $emprunt->setDateRetourPrevue(new \DateTime('+14 days')); // 2 semaines
        $emprunt->setStatut('en_cours');

        // Décrémenter la quantité du livre
        $livre->decrementeStock();

        $em->persist($emprunt);
        $em->flush();

        $this->addFlash('success', 'Le livre a été emprunté avec succès ! À retourner avant le ' . $emprunt->getDateRetourPrevue()->format('d/m/Y'));
        return $this->redirectToRoute('emprunt_liste');
    }

    #[Route('/retourner/{id}', name: 'emprunt_retour')]
    public function retourner(Emprunt $emprunt, EntityManagerInterface $em): Response
    {
        // Vérifier que c'est bien l'emprunt de l'utilisateur connecté
        if ($emprunt->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // Vérifier si le livre n'a pas déjà été retourné
        if ($emprunt->getDateRetourReelle()) {
            $this->addFlash('warning', 'Ce livre a déjà été retourné.');
            return $this->redirectToRoute('emprunt_liste');
        }

        // Effectuer le retour
        $emprunt->setDateRetourReelle(new \DateTime());
        $emprunt->setStatut('retourne');

        // Incrémenter la quantité du livre
        $livre = $emprunt->getLivre();
        $livre->incrementeStock();

        $em->flush();

        $this->addFlash('success', 'Le livre a été retourné avec succès !');
        return $this->redirectToRoute('emprunt_liste');
    }
}
