<?php

namespace App\Controller\Admin;

use App\Entity\Avis;
use App\Entity\Commande;
use App\Entity\User;
use App\Entity\Livre;
use App\Entity\Auteur;
use App\Entity\Editeur;
use App\Entity\Categorie;
use App\Entity\Emprunt;
use App\Repository\LivreRepository;
use App\Repository\CommandeRepository;
use App\Repository\UserRepository;
use App\Repository\EmpruntRepository;
use App\Repository\AvisRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    private AdminUrlGenerator $adminUrlGenerator;

    public function __construct(
        AdminUrlGenerator $adminUrlGenerator,
        private LivreRepository $livreRepository,
        private CommandeRepository $commandeRepository,
        private UserRepository $userRepository,
        private EmpruntRepository $empruntRepository,
        private AvisRepository $avisRepository
    ) {
        $this->adminUrlGenerator = $adminUrlGenerator;
    }

    #[Route('/admin', name: 'admin')]
    public function index(): Response
    {
        // Calcul des statistiques
        $stats = $this->calculateStatistics();

        // Affiche le template avec les statistiques
        return $this->render('admin/dashboard.html.twig', [
            'stats' => $stats,
        ]);
    }

    private function calculateStatistics(): array
    {
        // Statistiques générales
        $totalLivres = $this->livreRepository->count([]);
        $totalUsers = $this->userRepository->count([]);
        $totalCommandes = $this->commandeRepository->count([]);
        $totalEmprunts = $this->empruntRepository->count([]);

        // Livres en rupture de stock
        $livresEnRupture = $this->livreRepository->createQueryBuilder('l')
            ->where('l.qte = 0')
            ->select('COUNT(l.id)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        $livresDisponibles = $totalLivres - $livresEnRupture;

        // Chiffre d'affaires total
        $chiffreAffaires = $this->commandeRepository->createQueryBuilder('c')
            ->select('SUM(c.total)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Commandes du mois en cours
        $commandesMoisActuel = $this->commandeRepository->createQueryBuilder('c')
            ->where('c.date >= :startOfMonth')
            ->setParameter('startOfMonth', new \DateTime('first day of this month'))
            ->select('COUNT(c.id)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Emprunts en cours (non retournés) - CORRIGÉ
        $empruntsEnCours = $this->empruntRepository->createQueryBuilder('e')
            ->where('e.dateRetourReelle IS NULL')
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Emprunts en retard - BONUS
        $empruntsEnRetard = $this->empruntRepository->createQueryBuilder('e')
            ->where('e.dateRetourReelle IS NULL')
            ->andWhere('e.dateRetourPrevue < :now')
            ->setParameter('now', new \DateTime())
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult() ?? 0;

        // Top 5 des livres les plus commandés
        $topLivres = $this->livreRepository->createQueryBuilder('l')
            ->leftJoin('l.commandeItems', 'ci')
            ->groupBy('l.id')
            ->orderBy('COUNT(ci.id)', 'DESC')
            ->setMaxResults(5)
            ->select('l.titre, l.pu, COUNT(ci.id) as total_commandes')
            ->getQuery()
            ->getResult();

        // Dernières commandes
        $dernieresCommandes = $this->commandeRepository->findBy(
            [],
            ['date' => 'DESC'],
            5
        );

        // Catégories les plus populaires
        $categoriesPopulaires = $this->commandeRepository->createQueryBuilder('c')
            ->leftJoin('c.items', 'ci')
            ->leftJoin('ci.livre', 'l')
            ->leftJoin('l.categorie', 'cat')
            ->groupBy('cat.id')
            ->orderBy('COUNT(ci.id)', 'DESC')
            ->setMaxResults(5)
            ->select('cat.designation, COUNT(ci.id) as total')
            ->getQuery()
            ->getResult();

        // Derniers emprunts
        $derniersEmprunts = $this->empruntRepository->findBy(
            [],
            ['dateEmprunt' => 'DESC'],
            5
        );

        // Nouveaux utilisateurs ce mois (si User a un champ createdAt)
        try {
            $nouveauxUsers = $this->userRepository->createQueryBuilder('u')
                ->where('u.createdAt >= :startOfMonth')
                ->setParameter('startOfMonth', new \DateTime('first day of this month'))
                ->select('COUNT(u.id)')
                ->getQuery()
                ->getSingleScalarResult() ?? 0;
        } catch (\Exception $e) {
            $nouveauxUsers = 0; // Si User n'a pas de createdAt
        }

        return [
            'totalLivres' => $totalLivres,
            'totalUsers' => $totalUsers,
            'totalCommandes' => $totalCommandes,
            'totalEmprunts' => $totalEmprunts,
            'livresDisponibles' => $livresDisponibles,
            'livresEnRupture' => $livresEnRupture,
            'chiffreAffaires' => $chiffreAffaires,
            'commandesMoisActuel' => $commandesMoisActuel,
            'empruntsEnCours' => $empruntsEnCours,
            'empruntsEnRetard' => $empruntsEnRetard, // AJOUTÉ
            'topLivres' => $topLivres,
            'dernieresCommandes' => $dernieresCommandes,
            'derniersEmprunts' => $derniersEmprunts, // AJOUTÉ
            'categoriesPopulaires' => $categoriesPopulaires,
            'nouveauxUsers' => $nouveauxUsers,
        ];
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Library - Admin Dashboard');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::linkToRoute('Mon profil', 'fa fa-user', 'app_profile');
        yield MenuItem::section('Catalogue');
        yield MenuItem::linkToCrud('Livres', 'fa fa-book', Livre::class);
        yield MenuItem::linkToCrud('Auteurs', 'fa fa-user', Auteur::class);
        yield MenuItem::linkToCrud('Éditeurs', 'fa fa-building', Editeur::class);
        yield MenuItem::linkToCrud('Catégories', 'fa fa-list', Categorie::class);
        yield MenuItem::section('Gestion');
        yield MenuItem::linkToCrud('Utilisateurs', 'fa fa-users', User::class);
        yield MenuItem::linkToCrud('Commandes', 'fa fa-shopping-cart', Commande::class);

        yield MenuItem::linkToCrud('Avis', 'fas fa-comments', Avis::class);
    }
}
