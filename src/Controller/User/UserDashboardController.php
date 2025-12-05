<?php

namespace App\Controller\User;

use App\Entity\Livre;
use App\Entity\Commande;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/user/dashboard')]
class UserDashboardController extends AbstractController
{
    public function __construct(private ManagerRegistry $doctrine) {}

    #[Route('/', name: 'user_dashboard')]
    public function index(): Response
    {
        $em = $this->doctrine->getManager();

        /** @var \Doctrine\ORM\EntityRepository $livresRepo */
        $livresRepo = $em->getRepository(Livre::class);

        $livres_total = $livresRepo->count([]); // Comme avant
        $recentLivres = $livresRepo->findBy([], ['id' => 'DESC'], 5);

        /** @var \Doctrine\ORM\EntityRepository $commandesRepo */
        $commandesRepo = $em->getRepository(Commande::class);

        // ✅ Compatible avec Intelephense : on utilise findBy + count
        $commandes_count = count($commandesRepo->findBy(['user' => $this->getUser()]));

        return $this->render('user/dashboard.html.twig', [
            'counts' => [
                'livres_total' => $livres_total,
                'livres_empruntes' => 0,
                'commandes' => $commandes_count,
                'favoris' => 0,
            ],
            'recentLivres' => $recentLivres,
        ]);
    }
}
