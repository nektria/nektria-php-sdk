<?php

declare(strict_types=1);

namespace Nektria\Entity;

use Doctrine\ORM\Mapping as ORM;
use Nektria\Dto\Clock;

abstract class EventEntity implements EntityInterface
{
    /** @var uuid */
    #[ORM\Column(type: 'guid')]
    protected string $tenantId;

    #[ORM\Id]
    #[ORM\Column(type: 'micro_clock', options: ['precision' => 6])]
    protected Clock $timestamp;

    /**
     * @param uuid $tenantId
     */
    public function __construct(string $tenantId)
    {
        $this->tenantId = $tenantId;
        $this->timestamp = Clock::now();
    }

    public function fixTimeStamp(): void
    {
        usleep(2);
        $this->timestamp = Clock::now();
    }

    /**
     * @return non-empty-string
     */
    public function id(): string
    {
        return $this->timestamp->microDateTimeString();
    }

    public function refresh(): void {}

    /**
     * @return uuid
     */
    public function tenantId(): string
    {
        return $this->tenantId;
    }

    public function timestamp(): Clock
    {
        return $this->timestamp;
    }
}
