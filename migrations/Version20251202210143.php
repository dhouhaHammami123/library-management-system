<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251202210143 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande ADD etat VARCHAR(20) NOT NULL, DROP statut, CHANGE user_id user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE commande_item CHANGE commande_id commande_id INT DEFAULT NULL, CHANGE livre_id livre_id INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE commande ADD statut VARCHAR(50) NOT NULL, DROP etat, CHANGE user_id user_id INT NOT NULL');
        $this->addSql('ALTER TABLE commande_item CHANGE commande_id commande_id INT NOT NULL, CHANGE livre_id livre_id INT NOT NULL');
    }
}
