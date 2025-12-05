<?php

namespace App\Repository;

use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

//    /**
//     * @return Livre[] Returns an array of Livre objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('l.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Livre
//    {
//        return $this->createQueryBuilder('l')
//            ->andWhere('l.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }

    /**
     * Recherche avancée de livres avec filtres multiples
     */
    public function searchAvance(array $criteria): array
    {
        $qb = $this->createQueryBuilder('l')
            ->leftJoin('l.auteurs', 'a')
            ->leftJoin('l.editeur', 'e')
            ->leftJoin('l.categorie', 'c');

        // Recherche par titre
        if (!empty($criteria['titre'])) {
            $qb->andWhere('l.titre LIKE :titre')
                ->setParameter('titre', '%' . $criteria['titre'] . '%');
        }

        // Recherche par auteur
        if (!empty($criteria['auteur'])) {
            $qb->andWhere('a.nom LIKE :auteur OR a.prenom LIKE :auteur')
                ->setParameter('auteur', '%' . $criteria['auteur'] . '%');
        }

        // Recherche par ISBN
        if (!empty($criteria['isbn'])) {
            $qb->andWhere('l.isbn LIKE :isbn')
                ->setParameter('isbn', '%' . $criteria['isbn'] . '%');
        }

        // Filtre par catégorie
        if (!empty($criteria['categorie'])) {
            $qb->andWhere('c.id = :categorie')
                ->setParameter('categorie', $criteria['categorie']);
        }

        // Filtre par éditeur
        if (!empty($criteria['editeur'])) {
            $qb->andWhere('e.id = :editeur')
                ->setParameter('editeur', $criteria['editeur']);
        }

        // Filtre par prix minimum
        if (!empty($criteria['prix_min'])) {
            $qb->andWhere('l.pu >= :prix_min')
                ->setParameter('prix_min', $criteria['prix_min']);
        }

        // Filtre par prix maximum
        if (!empty($criteria['prix_max'])) {
            $qb->andWhere('l.pu <= :prix_max')
                ->setParameter('prix_max', $criteria['prix_max']);
        }

        // Filtre par année de publication (min)
        if (!empty($criteria['annee_min'])) {
            $qb->andWhere('YEAR(l.datepub) >= :annee_min')
                ->setParameter('annee_min', $criteria['annee_min']);
        }

        // Filtre par année de publication (max)
        if (!empty($criteria['annee_max'])) {
            $qb->andWhere('YEAR(l.datepub) <= :annee_max')
                ->setParameter('annee_max', $criteria['annee_max']);
        }

        // Filtre disponibilité
        if (isset($criteria['disponible']) && $criteria['disponible'] === '1') {
            $qb->andWhere('l.qte > 0');
        }

        // Tri des résultats
        $orderBy = $criteria['sort'] ?? 'titre';
        $order = $criteria['order'] ?? 'ASC';

        switch ($orderBy) {
            case 'prix':
                $qb->orderBy('l.pu', $order);
                break;
            case 'date':
                $qb->orderBy('l.datepub', $order);
                break;
            case 'nouveaute':
                $qb->orderBy('l.createdAt', 'DESC');
                break;
            default:
                $qb->orderBy('l.titre', $order);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Récupère toutes les catégories pour le formulaire
     */
    public function getAllCategories(): array
    {
        return $this->createQueryBuilder('l')
            ->select('DISTINCT c.id, c.designation')
            ->leftJoin('l.categorie', 'c')
            ->orderBy('c.designation', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère tous les éditeurs pour le formulaire
     */
    public function getAllEditeurs(): array
    {
        return $this->createQueryBuilder('l')
            ->select('DISTINCT e.id, e.nom')
            ->leftJoin('l.editeur', 'e')
            ->orderBy('e.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
