<?php

declare(strict_types=1);

namespace Nektria\Entity;

use Doctrine\ORM\Mapping as ORM;
use Nektria\Dto\Clock;
use Nektria\Util\Annotation\IgnoreProperty;
use Nektria\Util\StringUtil;

#[ORM\MappedSuperclass]
#[ORM\ChangeTrackingPolicy('DEFERRED_EXPLICIT')]
abstract class Entity implements EntityInterface
{
    /** @var uuid */
    #[IgnoreProperty]
    #[ORM\Id]
    #[ORM\Column(type: 'guid')]
    public protected(set) string $id;

    #[IgnoreProperty]
    #[ORM\Column(type: 'clock')]
    protected Clock $createdAt;

    #[IgnoreProperty]
    #[ORM\Column(type: 'clock')]
    protected Clock $updatedAt;

    /**
     * @param uuid|null $id
     */
    public function __construct(?string $id = null)
    {
        $this->id = $id ?? StringUtil::uuid4();
        $this->createdAt = Clock::now();
        $this->updatedAt = $this->createdAt;
    }

    /**
     * @return non-empty-string
     */
    public function __toString(): string
    {
        return $this->id;
    }

    public function createdAt(): Clock
    {
        return $this->createdAt;
    }

    /**
     * @return uuid
     */
    public function id(): string
    {
        return $this->id;
    }

    public function refresh(): void
    {
        $this->updatedAt = Clock::now();
    }

    public function updatedAt(): Clock
    {
        return $this->updatedAt;
    }
}
