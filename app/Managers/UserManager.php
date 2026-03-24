<?php

namespace App\Managers;

use App\Exceptions\DuplicateNameException;
use App\Models\Organization;
use App\Models\User;
use App\Modules\BaseModule\Managers\BaseManager;
use Doctrine\ORM\EntityManagerInterface;
use Nette\Security\Passwords;
use RuntimeException;

final class UserManager extends BaseManager
{
    protected string $entityClass = User::class;

    public function __construct(EntityManagerInterface $em, private readonly Passwords $passwords)
    {
        parent::__construct($em);
    }

    /**
     * @return array<string, array{
     *     type: string,
     *     getter?: string,
     *     setter?: string|null,
     *     label?: string|null,
     *     required?: bool,
     *     items?: array<int|string, mixed>,
     *     attributes?: array<string, mixed>
     * }>
     */
    public function getEditFields(): array
    {
        return array_merge(parent::getEditFields(), [
            'photo' => [
                'type' => 'upload',
                'label' => null,
                'getter' => 'getPhoto',
                'setter' => 'setPhoto',
            ],
            'email' => [
                'type' => 'email',
                'required' => true,
                'label' => 'Email',
                'getter' => 'getEmail',
                'setter' => 'setEmail',
            ],
            'firstName' => [
                'type' => 'text',
                'required' => true,
                'label' => 'First name',
                'getter' => 'getFirstName',
                'setter' => 'setFirstName',
            ],
            'lastName' => [
                'type' => 'text',
                'required' => true,
                'label' => 'Last name',
                'getter' => 'getLastName',
                'setter' => 'setLastName',
            ],
            'phone' => [
                'type' => 'text',
                'required' => false,
                'label' => 'Phone',
                'getter' => 'getPhone',
                'setter' => 'setPhone',
            ],
        ]);
    }

    public function register(string $email, string $plainPassword, string $firstName, string $lastName, ?string $phone = null, string $role = User::ROLE_PARTICIPANT): User
    {
        if ($this->findByEmail($email)) {
            throw new DuplicateNameException;
        }

        $user = new User();
        $user->setEmail($email);
        $user->setPassword($this->passwords->hash($plainPassword));
        $user->setFirstName($firstName);
        $user->setLastName($lastName);
        $user->setRole($role);

        if ($phone !== null) {
            $user->setPhone($phone);
        }

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function findByEmail(string $email): ?User
    {
        return $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
    }

    public function updatePasswordByEmail(string $email, string $plainPassword): void
    {
        $user = $this->findByEmail($email);
        if (!$user) {
            throw new RuntimeException(sprintf("User with email '%s' not found", $email));
        }

        $user->setPassword($this->passwords->hash($plainPassword));

        $this->em->persist($user);

        $this->em->flush();
    }

    /**
     * @throws RuntimeException
     */
    public function getUserOrganization(int $userId): Organization
    {
        $user = $this->em->getRepository(User::class)->find($userId);
        if (!$user) {
            throw new RuntimeException('User not found');
        }

        $org = $this->em->getRepository(Organization::class)->findOneBy(['responsibleUser' => $user,]);

        if (!$org) {
            throw new RuntimeException('Organization not found for this user');
        }

        return $org;
    }

    /**
     * @return Organization[]
     */
    public function getUserOrganizations(int $userId): array
    {
        $user = $this->em->getRepository(User::class)->find($userId);
        if (!$user) {
            throw new RuntimeException('User not found');
        }

        return $this->em->getRepository(Organization::class)
            ->findBy(['responsibleUser' => $user]);
    }
}
