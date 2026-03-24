<?php

namespace App\Security;

use App\Managers\LoginAttemptManager;
use Doctrine\Persistence\ManagerRegistry;
use Nette\Security\Passwords;
use Nette\Security\Authenticator;
use Nette\Security\AuthenticationException;
use Nette\Security\IIdentity;
use Nette\Security\SimpleIdentity;
use App\Models\User;
use Nette\Localization\Translator;
use Tracy\Debugger;

final readonly class UserAuthenticator implements Authenticator
{
    public function __construct(private ManagerRegistry $doctrine, private Passwords $passwords, private LoginAttemptManager $loginAttemptManager, private Translator $translator) {}

    public function authenticate(string $username, string $password): IIdentity
    {
        $email = trim(mb_strtolower($username));

        if ($this->loginAttemptManager->isBlocked($email)) {
            $until = $this->loginAttemptManager->getBlockedUntil($email)?->format('H:i:s');
            throw new AuthenticationException(sprintf($this->translator->translate('Too many failed attempts. Try again at %s.'), $until), self::Failure);
        }

        $user = $this->doctrine->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if (!$user || !$this->passwords->verify($password, $user->getPasswordHash())) {
            $this->loginAttemptManager->registerFailedAttempt($email);

            Debugger::log(sprintf('Failed login attempt for %s', $email), 'security');

            throw new AuthenticationException($this->translator->translate('Invalid credentials'), self::InvalidCredential);
        }

        $this->loginAttemptManager->resetAttempts($email);

        if ($this->passwords->needsRehash($user->getPasswordHash())) {
            $user->setPassword($this->passwords->hash($password));
            $this->doctrine->getManager()->flush();
        }

        $roles = method_exists($user, 'getRoles') ? $user->getRoles() : ['user'];

        return new SimpleIdentity($user->getId(), $roles, [
            'email' => $user->getEmail(),
            'name' => method_exists($user, 'getName') ? $user->getName() : null,
        ]);
    }
}