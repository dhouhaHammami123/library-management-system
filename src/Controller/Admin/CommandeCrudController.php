<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;

class CommandeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Commande::class;
    }

    public function configureFields(string $pageName): iterable
    {
        return [
            IdField::new('id')->onlyOnIndex(),

            AssociationField::new('user')
                ->setLabel('Utilisateur'),

            DateTimeField::new('date')->setLabel('Date de commande'),

            NumberField::new('total')->setLabel('Total (€)'),

            ChoiceField::new('etat')
                ->setChoices([
                    'En attente' => 'En attente',
                    'Payée' => 'payée',
                    'Annulée' => 'annulée',
                    'Expédiée' => 'expédiée',
                ]),
        ];
    }
}
