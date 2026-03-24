<?php

namespace App\Modules\ApiModule\Presenters;

use App\Managers\EventManager;
use App\Managers\UserManager;
use App\Models\User;
use Nette\Application\BadRequestException;
use Nette\Http\IResponse;
use Throwable;

final class ReservationApiPresenter extends BaseApiPresenter
{
    public function __construct(private readonly EventManager $eventManager, private readonly UserManager $userManager)
    {
        parent::__construct();
    }

    /**
     * GET /api/reservations?page=1&limit=20
     */
    public function actionReadAll(): void
    {
        try {
            $page = max(1, (int) $this->getHttpRequest()->getQuery('page'));
            $limit = max(1, min(100, (int) $this->getHttpRequest()->getQuery('limit')));
            $offset = ($page - 1) * $limit;

            $total = $this->eventManager->countSearch(null, [], [], null, null, null, null, null);

            $events = $this->eventManager->search(
                null, [], [], null, null, null, null, null, $limit, $offset);

            $data = array_map(fn($event) => [
                'id' => $event->getId(),
                'title' => $event->getTitle(),
                'organization' => $event->getOrganization()->getName(),
                'capacity' => $event->getCapacity(),
                'participants' => $event->getParticipants()->count(),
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
                'reservations' => $data,
            ]);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * GET /api/reservations/<id>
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
                'organization' => $event->getOrganization()->getName(),
                'capacity' => $event->getCapacity(),
                'participants' => $event->getParticipants()->count(),
                'startsAt' => $event->getStartsAt()->format('Y-m-d H:i'),
                'endsAt' => $event->getEndsAt()->format('Y-m-d H:i'),
            ]);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * POST /api/reservations/<id>
     */
    public function actionCreate(int $id): void
    {
        try {
            $userId = (int) $this->getUser()->getId();

            if (!$userId) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            $event = $this->eventManager->findById($id);
            if (!$event) {
                throw new BadRequestException('Event not found', IResponse::S404_NotFound);
            }

            /** @var User|null $user */
            $user = $this->userManager->findById($userId);
            if (!$user) {
                throw new BadRequestException('User not found', IResponse::S404_NotFound);
            }

            if ($event->getParticipants()->contains($user)) {
                $this->sendError('Already reserved', IResponse::S409_Conflict);
                return;
            }

            if ($event->getParticipants()->count() >= $event->getCapacity()) {
                $this->sendError('Event full');
                return;
            }

            $event->addParticipant($user);
            $this->eventManager->save($event);

            $this->sendSuccess(['message' => 'Reservation created'], IResponse::S201_Created);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * DELETE /api/reservations/<id>
     */
    public function actionDelete(int $id): void
    {
        try {
            $userId = (int) $this->getUser()->getId();

            if (!$userId) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            $event = $this->eventManager->findById($id);
            if (!$event) {
                throw new BadRequestException('Event not found', IResponse::S404_NotFound);
            }

            /** @var User|null $user */
            $user = $this->userManager->findById($userId);
            if (!$user) {
                throw new BadRequestException('User not found', IResponse::S404_NotFound);
            }

            if (!$event->getParticipants()->contains($user)) {
                $this->sendError('No active reservation');
                return;
            }

            $event->removeParticipant($user);
            $this->eventManager->save($event);

            $this->sendNoContent();
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }
}
