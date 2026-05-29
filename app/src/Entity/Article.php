<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Sensiolabs\LumineAdminBundle\SoftDelete\SoftDeletableInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Article implements SoftDeletableInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank]
    private string $title = '';

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $deletedAt = null;

    public function getId(): ?int { return $this->id; }

    public function getTitle(): string { return $this->title; }

    public function setTitle(string $title): static { $this->title = $title; return $this; }

    public function getDeletedAt(): ?\DateTimeImmutable { return $this->deletedAt; }

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static { $this->deletedAt = $deletedAt; return $this; }
}
