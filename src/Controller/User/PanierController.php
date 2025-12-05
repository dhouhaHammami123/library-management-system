<?php

namespace App\Controller\User;

use App\Entity\Livre;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[Route('/user/panier')]
class PanierController extends AbstractController
{
    public function __construct(private ManagerRegistry $doctrine) {}

    #[Route('/', name: 'panier_show')]
    public function show(SessionInterface $session): Response
    {
        $panier = $session->get('panier', []);
        $repo   = $this->doctrine->getManager()->getRepository(Livre::class);

        $items = [];
        $total = 0;

        foreach ($panier as $id => $qty) {
            $livre = $repo->find($id);
            if (!$livre) continue;

            $items[] = [
                'livre' => $livre,
                'qty'   => $qty,
                'total' => $livre->getPu() * $qty,
            ];

            $total += $livre->getPu() * $qty;
        }

        return $this->render('user/panier.html.twig', [
            'items' => $items,
            'total' => $total,
        ]);
    }

    #[Route('/add/{id}', name: 'panier_add')]
    public function add(SessionInterface $session, Livre $livre): Response
    {
        $panier = $session->get('panier', []);
        $id = $livre->getId();

        if (!isset($panier[$id])) {
            $panier[$id] = 1;
        } else {
            $panier[$id]++;
        }

        $session->set('panier', $panier);

        return $this->redirectToRoute('panier_show');
    }

    #[Route('/remove/{id}', name: 'panier_remove')]
    public function remove(SessionInterface $session, Livre $livre): Response
    {
        $panier = $session->get('panier', []);
        $id = $livre->getId();

        if (isset($panier[$id])) {
            unset($panier[$id]);
        }

        $session->set('panier', $panier);

        return $this->redirectToRoute('panier_show');
    }

    #[Route('/clear', name: 'panier_clear')]
    public function clear(SessionInterface $session): Response
    {
        $session->remove('panier');

        return $this->redirectToRoute('panier_show');
    }
}
