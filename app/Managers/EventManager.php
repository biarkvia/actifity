<?php

namespace App\Managers;

use App\Models\Event;
use App\Models\Location;
use App\Models\Sport;
use App\Modules\BaseModule\Managers\BaseManager;
use DateTime;
use DateTimeInterface;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;

final class EventManager extends BaseManager
{
    protected string $entityClass = Event::class;

    public function __construct(EntityManagerInterface $em)
    {
        parent::__construct($em);
    }

    /**
     * @param array<string, mixed> $criteria
     * @param array<string, 'ASC'|'DESC'>|null $orderBy
     * @return list<Event>
     */
    public function findBy(array $criteria, ?array $orderBy = null): array
    {
        /** @var list<Event> $result */
        $result = $this->em->getRepository($this->entityClass)->findBy($criteria, $orderBy ?? []);
        return $result;
    }

    /**
     * @param int $id
     * @return Event|null
     */
    public function findById(int $id): ?Event
    {
        return $this->em->getRepository(Event::class)->find($id);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getListFields(): array
    {
        return [
            'title' => [
                'type' => 'text',
                'getter' => 'getTitle',
                'label' => 'Name',
            ],
            'type' => [
                'type' => 'text',
                'getter' => 'getType',
                'label' => 'Type',
            ],
            'startsAt' => [
                'type' => 'datetime',
                'getter' => 'getStartsAt',
                'label' => 'Starts at',
            ],
            'endsAt' => [
                'type' => 'datetime',
                'getter' => 'getEndsAt',
                'label' => 'Ends at',
            ],
            'capacity' => [
                'type' => 'number',
                'getter' => 'getCapacity',
                'label' => 'Capacity',
            ],
            'organization' => [
                'type' => 'relation',
                'getter' => 'getOrganizationName',
                'label' => 'Organization',
            ],
            'location' => [
                'type' => 'relation',
                'getter' => 'getLocationName',
                'label' => 'Location',
            ],
            'sport' => [
                'type' => 'relation',
                'getter' => 'getSportName',
                'label' => 'Sport',
            ],
        ];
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
        return array_merge(parent::getEditFields(), [
            'sport' => [
                'type' => 'select',
                'required' => true,
                'label' => 'Sport:',
                'getter' => 'getSport',
                'setter' => 'setSport',
                'items' => $this->getSportPairs(),
                'attributes' => [
                    'hidden' => true,
                ],
            ],
            'location' => [
                'type' => 'select',
                'required' => true,
                'label' => 'Location:',
                'getter' => 'getLocation',
                'setter' => 'setLocation',
                'items' => $this->getLocationPairs(),
                'attributes' => [
                    'hidden' => true,
                ],
            ],
            'startsAt' => [
                'type' => 'text',
                'required' => true,
                'label' => 'Date range:',
                'getter' => 'getStartsAt',
                'setter' => 'setStartsAt',
                'attributes' => [
                    'type' => 'datetime-local',
                ],
            ],
        ]);
    }

    /**
     * @param string|null $query
     * @param array<int>|null $sportIds
     * @param array<int>|null $locationIds
     * @param string|null $organization
     * @param DateTimeInterface|null $dateFrom
     * @param DateTimeInterface|null $dateTo
     * @param int|null $capacityMin
     * @param int|null $capacityMax
     * @param int|null $limit
     * @param int|null $offset
     * @return Event[]
     */
    public function search(?string $query, ?array $sportIds, ?array $locationIds, ?string $organization, ?DateTimeInterface $dateFrom, ?DateTimeInterface $dateTo, ?int $capacityMin, ?int $capacityMax, ?int $limit = null, ?int $offset = null): array
    {
        $repo = $this->em->getRepository(Event::class);

        $qb = $repo->createQueryBuilder('e')
            ->join('e.sport', 's')
            ->join('e.location', 'l')
            ->join('e.organization', 'o')
            ->addSelect('s', 'l');

        if ($query) {
            $qb->andWhere('LOWER(e.title) LIKE :q OR LOWER(e.description) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($query) . '%');
        }

        if (!empty($sportIds)) {
            $qb->andWhere('s.id IN (:sportIds)')
                ->setParameter('sportIds', $sportIds);
        }

        if (!empty($locationIds)) {
            $qb->andWhere('l.id IN (:locationIds)')
                ->setParameter('locationIds', $locationIds);
        }

        if ($organization) {
            $qb->andWhere('LOWER(o.name) LIKE :org')
                ->setParameter('org', '%' . mb_strtolower($organization) . '%');
        }

        if ($dateFrom) {
            $qb->andWhere('e.startsAt >= :dateFrom')
                ->setParameter('dateFrom', $dateFrom);
        }

        if ($dateTo) {
            $qb->andWhere('e.endsAt <= :dateTo')
                ->setParameter('dateTo', $dateTo);
        }

        if ($capacityMin !== null) {
            $qb->andWhere('e.capacity >= :capMin')
                ->setParameter('capMin', $capacityMin);
        }

        if ($capacityMax !== null) {
            $qb->andWhere('e.capacity <= :capMax')
                ->setParameter('capMax', $capacityMax);
        }

        if ($limit !== null) {
            $qb->setMaxResults($limit);
        }

        if ($offset !== null) {
            $qb->setFirstResult($offset);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @param string|null $query
     * @param array<int>|null $sportIds
     * @param array<int>|null $locationIds
     * @param string|null $organization
     * @param DateTimeInterface|null $dateFrom
     * @param DateTimeInterface|null $dateTo
     * @param int|null $capacityMin
     * @param int|null $capacityMax
     * @return int
     */
    public function countSearch(?string $query, ?array $sportIds, ?array $locationIds, ?string $organization, ?DateTimeInterface $dateFrom, ?DateTimeInterface $dateTo, ?int $capacityMin, ?int $capacityMax): int
    {
        $repo = $this->em->getRepository(Event::class);

        $qb = $repo->createQueryBuilder('e')
            ->select('COUNT(DISTINCT e.id)')
            ->join('e.sport', 's')
            ->join('e.location', 'l')
            ->join('e.organization', 'o');

        if ($query) {
            $qb->andWhere('LOWER(e.title) LIKE :q OR LOWER(e.description) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower($query) . '%');
        }

        if (!empty($sportIds)) {
            $qb->andWhere('s.id IN (:sportIds)')
                ->setParameter('sportIds', $sportIds);
        }

        if (!empty($locationIds)) {
            $qb->andWhere('l.id IN (:locationIds)')
                ->setParameter('locationIds', $locationIds);
        }

        if ($organization) {
            $qb->andWhere('LOWER(o.name) LIKE :org')
                ->setParameter('org', '%' . mb_strtolower($organization) . '%');
        }

        if ($dateFrom) {
            $qb->andWhere('e.startsAt >= :dateFrom')
                ->setParameter('dateFrom', $dateFrom);
        }

        if ($dateTo) {
            $qb->andWhere('e.endsAt <= :dateTo')
                ->setParameter('dateTo', $dateTo);
        }

        if ($capacityMin !== null) {
            $qb->andWhere('e.capacity >= :capMin')
                ->setParameter('capMin', $capacityMin);
        }

        if ($capacityMax !== null) {
            $qb->andWhere('e.capacity <= :capMax')
                ->setParameter('capMax', $capacityMax);
        }

        return (int)$qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<int, string>
     */
    public function getSportPairs(): array
    {
        $repo = $this->em->getRepository(Sport::class);
        $items = $repo->findBy([], ['name' => 'ASC']);

        $out = [];
        foreach ($items as $sport) {
            $out[$sport->getId()] = $sport->getName();
        }

        return $out;
    }

    /**
     * @return array<int, string>
     */
    public function getLocationPairs(): array
    {
        $repo = $this->em->getRepository(Location::class);
        $items = $repo->findBy([], ['name' => 'ASC']);

        $out = [];
        foreach ($items as $location) {
            $out[$location->getId()] = $location->getName();
        }

        return $out;
    }

    /**
     * @param int $userId
     * @return Event[]
     */
    public function getUserReservedEvents(int $userId): array
    {
        $repo = $this->em->getRepository(Event::class);

        return $repo->createQueryBuilder('e')
            ->join('e.eventParticipants', 'ep')
            ->addSelect('ep')
            ->where('ep.user = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('e.startsAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function cancelUserReservation(int $userId, int $eventId): bool
    {
        $qb = $this->em->createQueryBuilder()
            ->delete('App\Models\EventParticipant', 'ep')
            ->where('ep.user = :user')
            ->andWhere('ep.event = :event')
            ->setParameter('user', $userId)
            ->setParameter('event', $eventId);

        $result = $qb->getQuery()->execute();

        return $result > 0;
    }

    /**
     * @return Event[]
     * @throws \Exception
     */
    public function getMostPopularEvents(int $limit = 3): array
    {
        $now = new DateTime('now', new DateTimeZone('Europe/Prague'));

        return $this->em->createQueryBuilder()
            ->select('e')
            ->from(Event::class, 'e')
            ->innerJoin('e.eventParticipants', 'ep')
            ->where('e.startsAt >= :now')
            ->setParameter('now', $now)
            ->groupBy('e.id')
            ->orderBy('COUNT(ep.id)', 'DESC')
            ->addOrderBy('e.startsAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Event[]
     * @throws \Exception
     */
    public function getUpcomingEvents(int $limit = 3): array
    {
        $now = new DateTime('now', new DateTimeZone('Europe/Prague'));

        return $this->em->createQueryBuilder()
            ->select('e')
            ->from(Event::class, 'e')
            ->where('e.startsAt >= :now')
            ->setParameter('now', $now)
            ->orderBy('e.startsAt', 'ASC')
            ->addOrderBy('e.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return string[]
     */
    public function getEventTypes(): array
    {
        $repo = $this->em->getRepository(Event::class);
        $qb = $repo->createQueryBuilder('e')
            ->select('DISTINCT e.type')
            ->orderBy('e.type', 'ASC');

        return array_column($qb->getQuery()->getArrayResult(), 'type');
    }

    /**
     * @return string[]
     */
    public function getLocationNames(): array
    {
        $repo = $this->em->getRepository(Location::class);
        $locations = $repo->createQueryBuilder('l')
            ->select('DISTINCT l.name')
            ->orderBy('l.name', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_column($locations, 'name');
    }

    /**
     * @return string[]
     */
    public function getSportNames(): array
    {
        $repo = $this->em->getRepository(Sport::class);
        $sports = $repo->createQueryBuilder('s')
            ->select('DISTINCT s.name')
            ->orderBy('s.name', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_column($sports, 'name');
    }
}