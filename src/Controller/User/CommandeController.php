<?php

namespace App\Controller\User;

use App\Entity\Commande;
use App\Entity\CommandeItem;
use App\Entity\Livre;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Doctrine\ORM\EntityManagerInterface;


#[Route('/user/commandes')]
class CommandeController extends AbstractController
{
    public function __construct(private ManagerRegistry $doctrine) {}

    #[Route('/valider', name: 'commande_valider')]
    public function valider(SessionInterface $session): Response
    {
        $panier = $session->get('panier', []);

        if (!$panier) {
            return $this->redirectToRoute('panier_show');
        }

        $em = $this->doctrine->getManager();
        $commande = new Commande();
        $commande->setUser($this->getUser());

        $repo = $em->getRepository(Livre::class);

        foreach ($panier as $id => $qty) {
            $livre = $repo->find($id);
            if (!$livre) continue;

            // 📌 Création de l'item
            $item = new CommandeItem();
            $item->setLivre($livre)
                ->setQuantite($qty)
                ->setPrix($livre->getPu());

            // Ajout dans la commande
            $commande->addItem($item);

            $em->persist($item);

            // 📉 Mise à jour du stock
            $nouvelleQte = $livre->getQte() - $qty;
            if ($nouvelleQte < 0) $nouvelleQte = 0;

            $livre->setQte($nouvelleQte);
            $em->persist($livre); // IMPORTANT
        }

        // Calcul du total
        $commande->calculerTotal();

        // Sauvegarde commande
        $em->persist($commande);
        $em->flush();

        // Vider panier
        $session->remove('panier');

        return $this->redirectToRoute('commande_liste');
    }


    // 🎯 Liste des commandes de l'utilisateur
    #[Route('/', name: 'commande_liste')]
    public function liste(): Response
    {
        $repo = $this->doctrine->getManager()->getRepository(Commande::class);

        $commandes = $repo->findBy(
            ['user' => $this->getUser()],
            ['date' => 'DESC']
        );

        return $this->render('user/commandes.html.twig', [
            'commandes' => $commandes,
        ]);
    }
    #[Route('/annuler/{id}', name: 'user_cancel_commande')]
    public function annuler(Commande $commande): Response
    {
        // Vérifier que la commande appartient à l'utilisateur
        if ($commande->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException("Vous ne pouvez pas annuler cette commande.");
        }

        // Vérifier que l'état permet une annulation
        if (!in_array($commande->getEtat(), ['payée', 'en cours'])) {
            $this->addFlash('error', "Cette commande ne peut plus être annulée.");
            return $this->redirectToRoute('commande_liste');
        }

        // Changer l'état
        $commande->setEtat('annulée');

        // Remboursement du stock
        $em = $this->doctrine->getManager();
        foreach ($commande->getItems() as $item) {
            $livre = $item->getLivre();
            $livre->setQte($livre->getQte() + $item->getQuantite());
            $em->persist($livre);
        }

        $em->persist($commande);
        $em->flush();

        $this->addFlash('success', "La commande #{$commande->getId()} a été annulée avec succès.");

        return $this->redirectToRoute('commande_liste');
    }
    #[Route('/payer/{id}', name: 'user_payer_commande')]
    public function payer(Commande $commande, Request $request, EntityManagerInterface $em): Response
    {
        // Vérifier que l'utilisateur est propriétaire
        if ($commande->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // Soumission du formulaire
        if ($request->isMethod('POST')) {

            // Paiement fake = on valide directement
            $commande->setEtat('payée');

            $em->persist($commande);
            $em->flush();

            $this->addFlash('success', "Paiement effectué ! La commande est maintenant payée.");

            // ❗❗ REDIRECTION CORRECTE
            return $this->redirectToRoute('commande_liste');
        }

        return $this->render('user/payer.html.twig', [
            'commande' => $commande
        ]);
    }
}
