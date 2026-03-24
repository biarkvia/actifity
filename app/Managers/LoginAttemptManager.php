<?php

namespace App\Managers;

use App\Models\LoginAttempt;
use App\Modules\BaseModule\Managers\BaseManager;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Tracy\Debugger;

final class LoginAttemptManager extends BaseManager
{
    protected string $entityClass = LoginAttempt::class;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct($em);
    }

    public function registerFailedAttempt(string $email): void
    {
        $email = mb_strtolower($email);
        $attempt = $this->em->getRepository(LoginAttempt::class)->find($email) ?? new LoginAttempt($email);

        if ($attempt->getBlockedUntil() !== null && $attempt->getBlockedUntil() <= new DateTime()) {
            $attempt->reset();
        }

        $attempt->setFailCount($attempt->getFailCount() + 1);
        $attempt->setLastAttempt(new DateTime());

        if ($attempt->getFailCount() >= 10) {
            $attempt->setBlockedUntil((new DateTime())->modify('+10 minutes'));

            Debugger::log(sprintf('Account %s blocked for 10 minutes due to repeated failed login attempts', $email), 'security');
        }

        $this->em->persist($attempt);
        $this->em->flush();
    }

    public function resetAttempts(string $email): void
    {
        $email = mb_strtolower($email);
        $attempt = $this->em->getRepository(LoginAttempt::class)->find($email);

        if ($attempt) {
            $this->em->remove($attempt);
            $this->em->flush();
        }
    }

    public function isBlocked(string $email): bool
    {
        $email = mb_strtolower($email);
        $attempt = $this->em->getRepository(LoginAttempt::class)->find($email);

        if (!$attempt) {
            return false;
        }

        if ($attempt->getBlockedUntil() !== null && $attempt->getBlockedUntil() <= new DateTime()) {
            $this->em->remove($attempt);
            $this->em->flush();
            return false;
        }

        return $attempt->getBlockedUntil() !== null && $attempt->getBlockedUntil() > new DateTime();
    }

    public function getBlockedUntil(string $email): ?DateTime
    {
        $email = mb_strtolower($email);
        $attempt = $this->em->getRepository(LoginAttempt::class)->find($email);
        return $attempt?->getBlockedUntil();
    }
}
