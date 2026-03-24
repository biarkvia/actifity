<?php

namespace App\Managers;

use App\Models\User;
use App\Modules\BaseModule\Managers\BaseManager;
use App\Models\Organization;

final class OrganizationManager extends BaseManager
{
    protected string $entityClass = Organization::class;

    /**
     * @param array<string, mixed> $criteria
     * @param array<string, 'ASC'|'DESC'>|null $orderBy
     * @return list<Organization>
     */
    public function findBy(array $criteria, ?array $orderBy = null): array
    {
        /** @var list<Organization> $result */
        $result = $this->em->getRepository($this->entityClass)->findBy($criteria, $orderBy ?? []);
        return $result;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getListFields(): array
    {
        return [
            'name' => [
                'type' => 'text',
                'getter' => 'getName',
                'label' => 'Name',
            ],
            'events' => [
                'type' => 'text',
                'getter' => 'getEventNames',
                'label' => 'Events',
            ],
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getEditFields(): array
    {
        return parent::getEditFields() + [
                'name' => [
                    'type' => 'text',
                    'getter' => 'getName',
                    'setter' => 'setName',
                    'label' => 'Name',
                    'required' => true,
                    'attributes' => ['maxlength' => 150],
                ],
                'description' => [
                    'type' => 'textarea',
                    'getter' => 'getDescription',
                    'setter' => 'setDescription',
                    'label' => 'Description',
                    'required' => false,
                    'attributes' => ['rows' => 4, 'placeholder' => 'Short description of your organization'],
                ],
            ];
    }

    public function hasOrganizationForUser(User $user): bool
    {
        return (bool) $this->em
            ->getRepository($this->entityClass)
            ->findOneBy(['responsibleUser' => $user]);
    }

    /**
     * @param User $user
     * @return list<Organization>
     */
    public function findByUser(User $user): array
    {
        /** @var list<Organization> $result */
        $result = $this->em->getRepository($this->entityClass)->findBy(['responsibleUser' => $user], ['name' => 'ASC']);

        return $result;
    }

    /**
     * @return Organization|null
     */
    public function findById(int $id): ?object
    {
        return $this->em->getRepository(Organization::class)->find($id);
    }
}
