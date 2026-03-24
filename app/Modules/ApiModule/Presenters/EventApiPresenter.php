<?php

namespace App\Modules\ApiModule\Presenters;

use App\Managers\EventManager;
use App\Managers\UserManager;
use App\Models\Event;
use App\Models\Location;
use App\Models\Organization;
use App\Models\Sport;
use App\Models\User;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Nette\Application\BadRequestException;
use Nette\Http\IResponse;
use Throwable;

final class EventApiPresenter extends BaseApiPresenter
{
    public function __construct(private readonly EventManager $eventManager, private readonly UserManager $userManager, private readonly EntityManagerInterface $em)
    {
        parent::__construct();

        $this->requireAuth = false;
    }

    /**
     * GET /api/events
     */
    public function actionReadAll(): void
    {
        try {
            $query = $this->getHttpRequest()->getQuery('query');
            $sportIds = $this->getHttpRequest()->getQuery('sportIds') ?: [];
            $locationIds = $this->getHttpRequest()->getQuery('locationIds') ?: [];
            $organization = $this->getHttpRequest()->getQuery('organization');
            $dateFrom = $this->getHttpRequest()->getQuery('dateFrom');
            $dateTo = $this->getHttpRequest()->getQuery('dateTo');
            $capacityMin = $this->getHttpRequest()->getQuery('capacityMin');
            $capacityMax = $this->getHttpRequest()->getQuery('capacityMax');

            $page = max(1, (int) $this->getHttpRequest()->getQuery('page'));
            $limit = max(1, min(100, (int) $this->getHttpRequest()->getQuery('limit')));
            $offset = ($page - 1) * $limit;

            $dateFromObj = $dateFrom ? new DateTime($dateFrom) : null;
            $dateToObj = $dateTo ? new DateTime($dateTo) : null;

            $total = $this->eventManager->countSearch($query, $sportIds, $locationIds, $organization, $dateFromObj, $dateToObj, $capacityMin ? (int)$capacityMin : null, $capacityMax ? (int)$capacityMax : null);

            $events = $this->eventManager->search($query, $sportIds, $locationIds, $organization, $dateFromObj, $dateToObj, $capacityMin ? (int)$capacityMin : null, $capacityMax ? (int)$capacityMax : null, $limit, $offset);

            $data = array_map(fn($event) => [
                'id' => $event->getId(),
                'title' => $event->getTitle(),
                'description' => $event->getDescription(),
                'organization' => $event->getOrganization()->getName(),
                'capacity' => $event->getCapacity(),
                'participantsCount' => $event->getParticipants()->count(),
                'sport' => $event->getSport()->getName(),
                'location' => $event->getLocation()->getName(),
                'startsAt' => $event->getStartsAt()->format('Y-m-d H:i'),
                'endsAt' => $event->getEndsAt()->format('Y-m-d H:i'),
            ], $events);

            $this->sendSuccess([
                'meta' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit),
                ],
                'events' => $data,
            ]);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * GET /api/events/<id>
     */
    public function actionRead(int $id): void
    {
        try {
            $event = $this->eventManager->findById($id);
            if (!$event) {
                throw new BadRequestException('Event not found', IResponse::S404_NotFound);
            }

            $this->sendSuccess([
                'id' => $event->getId(),
                'title' => $event->getTitle(),
                'description' => $event->getDescription(),
                'organization' => $event->getOrganization()->getName(),
                'capacity' => $event->getCapacity(),
                'participantsCount' => $event->getParticipants()->count(),
                'sport' => $event->getSport()->getName(),
                'location' => $event->getLocation()->getName(),
                'startsAt' => $event->getStartsAt()->format('Y-m-d H:i'),
                'endsAt' => $event->getEndsAt()->format('Y-m-d H:i'),
            ]);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * POST /api/events
     */
    public function actionCreate(): void
    {
        try {
            /** @var User|null $user */
            $user = $this->userManager->findById((int)$this->user->getId());
            if (!$user || !$user->isOrganizer()) {
                $this->sendError('Only organizers can create events', IResponse::S403_Forbidden);
                return;
            }

            $raw = $this->getHttpRequest()->getRawBody();
            if (!is_string($raw)) {
                $this->sendError('Invalid JSON input');
                return;
            }

            $data = json_decode($raw, true);
            if (!is_array($data)) {
                $this->sendError('Malformed JSON');
                return;
            }

            $required = ['title', 'type', 'capacity', 'startsAt', 'endsAt', 'organizationId', 'locationId', 'sportId'];
            $missing = array_filter($required, fn($f) => empty($data[$f]));

            if ($missing) {
                $this->sendError('Missing required fields', IResponse::S400_BadRequest, ['missing' => $missing]);
                return;
            }

            $organization = $this->em->getRepository(Organization::class)->find((int)$data['organizationId']);
            $location = $this->em->getRepository(Location::class)->find((int)$data['locationId']);
            $sport = $this->em->getRepository(Sport::class)->find((int)$data['sportId']);

            if (!$organization || !$location || !$sport) {
                $this->sendError('Invalid organization, location or sport ID');
                return;
            }

            $event = new Event($organization);
            $event->setTitle($data['title']);
            $event->setDescription($data['description'] ?? '');
            $event->setType($data['type']);
            $event->setCapacity((int)$data['capacity']);
            $event->setLocation($location);
            $event->setSport($sport);
            $event->setStartsAt(new DateTime($data['startsAt']));
            $event->setEndsAt(new DateTime($data['endsAt']));

            $this->eventManager->save($event);

            $this->sendSuccess([
                'message' => 'Event created',
                'id' => $event->getId(),
            ], IResponse::S201_Created);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * PUT /api/events/<id>
     */
    public function actionUpdate(int $id): void
    {
        try {
            $event = $this->eventManager->findById($id);
            if (!$event) {
                throw new BadRequestException('Event not found', IResponse::S404_NotFound);
            }

            /** @var User|null $user */
            $user = $this->userManager->findById((int)$this->user->getId());
            if (!$user || !$user->isOrganizer() || $event->getOrganization()->getResponsibleUser()->getId() !== $user->getId()) {
                $this->sendError('Forbidden', IResponse::S403_Forbidden);
                return;
            }

            $raw = $this->getHttpRequest()->getRawBody();
            if (!is_string($raw)) {
                $this->sendError('Invalid JSON input');
                return;
            }

            $data = json_decode($raw, true);
            if (!is_array($data)) {
                $this->sendError('Malformed JSON');
                return;
            }

            if (isset($data['title'])) $event->setTitle($data['title']);
            if (isset($data['description'])) $event->setDescription($data['description']);
            if (isset($data['type'])) $event->setType($data['type']);
            if (isset($data['capacity'])) $event->setCapacity((int)$data['capacity']);
            if (!empty($data['startsAt'])) $event->setStartsAt(new DateTime($data['startsAt']));
            if (!empty($data['endsAt'])) $event->setEndsAt(new DateTime($data['endsAt']));

            if (isset($data['organizationId'])) {
                $organization = $this->em->getRepository(Organization::class)->find((int)$data['organizationId']);
                if ($organization) $event->setOrganization($organization);
            }

            if (isset($data['locationId'])) {
                $location = $this->em->getRepository(Location::class)->find((int)$data['locationId']);
                if ($location) $event->setLocation($location);
            }

            if (isset($data['sportId'])) {
                $sport = $this->em->getRepository(Sport::class)->find((int)$data['sportId']);
                if ($sport) $event->setSport($sport);
            }

            $this->eventManager->save($event);

            $this->sendSuccess(['message' => 'Event updated']);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }


    /**
     * DELETE /api/events/<id>
     */
    public function actionDelete(int $id): void
    {
        try {
            $event = $this->eventManager->findById($id);
            if (!$event) {
                throw new BadRequestException('Event not found', IResponse::S404_NotFound);
            }

            /** @var User|null $user */
            $user = $this->userManager->findById((int)$this->user->getId());
            if (!$user || !$user->isOrganizer() || $event->getOrganization()->getResponsibleUser()->getId() !== $user->getId()) {
                $this->sendError('Forbidden', IResponse::S403_Forbidden);
                return;
            }

            $this->eventManager->delete($event);
            $this->sendNoContent();
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }
}
