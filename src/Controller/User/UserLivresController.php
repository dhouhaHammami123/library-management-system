<?php

namespace App\Controller\User;

use App\Entity\Livre;
use App\Repository\LivreRepository;
use App\Repository\CategorieRepository;
use App\Repository\EditeurRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;

#[Route('/user/livres')]
class UserLivresController extends AbstractController
{
    public function __construct(private ManagerRegistry $doctrine) {}

    #[Route('/', name: 'user_livres')]
    public function index(
        Request $request,
        LivreRepository $livreRepository,
        CategorieRepository $categorieRepository,
        EditeurRepository $editeurRepository
    ): Response {
        // Récupération des critères de recherche
        $criteria = [
            'titre' => $request->query->get('titre'),
            'auteur' => $request->query->get('auteur'),
            'isbn' => $request->query->get('isbn'),
            'categorie' => $request->query->get('categorie'),
            'editeur' => $request->query->get('editeur'),
            'prix_min' => $request->query->get('prix_min'),
            'prix_max' => $request->query->get('prix_max'),
            'annee_min' => $request->query->get('annee_min'),
            'annee_max' => $request->query->get('annee_max'),
            'disponible' => $request->query->get('disponible'),
            'sort' => $request->query->get('sort', 'titre'),
            'order' => $request->query->get('order', 'ASC'),
        ];

        // Vérifier si au moins un critère de recherche est rempli (sauf sort et order)
        $searchCriteria = array_slice($criteria, 0, -2); // Enlève 'sort' et 'order'
        $hasSearch = !empty(array_filter($searchCriteria, fn($v) => !empty($v)));

        // Si une recherche est active, utiliser searchAvance, sinon afficher tous les livres
        if ($hasSearch) {
            $livres = $livreRepository->searchAvance($criteria);
        } else {
            // Afficher tous les livres par défaut (avec tri optionnel)
            $livres = $livreRepository->findBy([], [$criteria['sort'] => $criteria['order']]);
        }

        return $this->render('user/livres.html.twig', [
            'livres' => $livres,
            'categories' => $categorieRepository->findAll(),
            'editeurs' => $editeurRepository->findAll(),
            'criteria' => $criteria,
            'hasSearch' => $hasSearch,
        ]);
    }

    #[Route('/livre/{id}', name: 'livre_details')]
    public function details(Livre $livre): Response
    {
        return $this->render('user/livre_details.html.twig', [
            'livre' => $livre
        ]);
    }
}
