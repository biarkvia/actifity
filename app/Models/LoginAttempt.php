<?php

namespace App\Models;

use DateTime;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'login_attempt')]
class LoginAttempt
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 150)]
    private string $email;

    #[ORM\Column(type: 'integer')]
    private int $failCount = 0;

    #[ORM\Column(type: 'datetime')]
    private DateTime $lastAttempt;

    #[ORM\Column(type: 'datetime', nullable: true)]
    private ?DateTime $blockedUntil = null;

    public function __construct(string $email)
    {
        $this->email = mb_strtolower($email);
        $this->lastAttempt = new DateTime();
    }

    /**
     * @return string
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * @return int
     */
    public function getFailCount(): int
    {
        return $this->failCount;
    }

    /**
     * @param int $failCount
     * @return void
     */
    public function setFailCount(int $failCount): void
    {
        $this->failCount = $failCount;
    }

    /**
     * @return void
     */
    public function incrementFailCount(): void
    {
        $this->failCount++;
    }

    /**
     * @return DateTime
     */
    public function getLastAttempt(): DateTime
    {
        return $this->lastAttempt;
    }

    /**
     * @param DateTime $lastAttempt
     * @return void
     */
    public function setLastAttempt(DateTime $lastAttempt): void
    {
        $this->lastAttempt = $lastAttempt;
    }

    /**
     * @return DateTime|null
     */
    public function getBlockedUntil(): ?DateTime
    {
        return $this->blockedUntil;
    }

    /**
     * @param DateTime|null $blockedUntil
     * @return void
     */
    public function setBlockedUntil(?DateTime $blockedUntil): void
    {
        $this->blockedUntil = $blockedUntil;
    }

    /**
     * @return bool true, если заблокирован
     */
    public function isCurrentlyBlocked(): bool
    {
        return $this->blockedUntil !== null && $this->blockedUntil > new DateTime();
    }

    /**
     * @return void
     */
    public function reset(): void
    {
        $this->failCount = 0;
        $this->blockedUntil = null;
        $this->lastAttempt = new DateTime();
    }
}
