<?php
// src/Entity/Avis.php
namespace App\Entity;

use App\Repository\AvisRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AvisRepository::class)]
class Avis
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    private ?string $titre = null;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank]
    private ?string $contenu = null;

    #[ORM\Column]
    private ?bool $accepte = false;

    #[ORM\ManyToOne(inversedBy: "avis")]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $utilisateur = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
        $this->accepte = false;
    }

    // getters et setters
    public function getId(): ?int
    {
        return $this->id;
    }
    public function getTitre(): ?string
    {
        return $this->titre;
    }
    public function setTitre(string $titre): self
    {
        $this->titre = $titre;
        return $this;
    }
    public function getContenu(): ?string
    {
        return $this->contenu;
    }
    public function setContenu(string $contenu): self
    {
        $this->contenu = $contenu;
        return $this;
    }
    public function isAccepte(): ?bool
    {
        return $this->accepte;
    }
    public function setAccepte(bool $accepte): self
    {
        $this->accepte = $accepte;
        return $this;
    }
    public function getUtilisateur(): ?User
    {
        return $this->utilisateur;
    }
    public function setUtilisateur(User $utilisateur): self
    {
        $this->utilisateur = $utilisateur;
        return $this;
    }
    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }
}
