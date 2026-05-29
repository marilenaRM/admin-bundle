<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\SoftDelete;

interface SoftDeletableInterface
{
    public function getDeletedAt(): ?\DateTimeImmutable;

    public function setDeletedAt(?\DateTimeImmutable $deletedAt): static;
}
