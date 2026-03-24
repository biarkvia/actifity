<?php

namespace App\Modules\BaseModule\Managers;

use Doctrine\ORM\EntityManagerInterface;

abstract class BaseManager
{
    protected EntityManagerInterface $em;

    /** @var class-string */
    protected string $entityClass;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    public function getEntityManager(): EntityManagerInterface
    {
        return $this->em;
    }

    public function findById(int $id): ?object
    {
        return $this->em->getRepository($this->entityClass)->find($id);
    }

    public function save(object $entity, bool $flush = true): void
    {
        $this->em->persist($entity);
        if ($flush) {
            $this->em->flush();
        }
    }

    public function remove(object $entity, bool $flush = true): void
    {
        $this->em->remove($entity);
        if ($flush) {
            $this->em->flush();
        }
    }

    /**
     * @return array<string, array{
     *     type: string,
     *     getter?: string,
     *     setter?: string|null,
     *     label?: string,
     *     required?: bool,
     *     items?: array<int|string, mixed>,
     *     attributes?: array<string, mixed>
     * }>
     */
    public function getEditFields(): array
    {
        return [
            'id' => [
                'type' => 'hidden',
                'getter' => 'getId',
                'setter' => null,
            ],
        ];
    }

    /**
     * @param array<string, 'ASC'|'DESC'>|null $orderBy
     * @return array<object>
     */
    public function getAll(?array $orderBy = null): array
    {
        return $this->em->getRepository($this->entityClass)->findBy([], $orderBy ?? []);
    }

    public function delete(object $entity): void
    {
        $this->em->remove($entity);
        $this->em->flush();
    }

    /**
     * @param int[] $ids
     * @return array<object>
     */
    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        return $this->em
            ->getRepository($this->entityClass)
            ->findBy(['id' => $ids]);
    }
}
