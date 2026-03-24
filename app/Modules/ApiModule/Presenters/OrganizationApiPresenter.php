<?php

namespace App\Modules\ApiModule\Presenters;

use App\Managers\OrganizationManager;
use App\Managers\UserManager;
use App\Models\Organization;
use App\Models\User;
use Nette\Http\IResponse;
use Nette\Security\IIdentity;
use Throwable;

final class OrganizationApiPresenter extends BaseApiPresenter
{
    public function __construct(private readonly OrganizationManager $organizationManager, private readonly UserManager $userManager) {
        parent::__construct();

        $this->requireAuth = true;
    }

    /**
     * GET /api/organizations
     */
    public function actionReadAll(): void
    {
        try {
            /** @var User|null $user */
            $user = $this->userManager->findById((int) $this->getUser()->getId());
            if (!$user) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            $organizations = $this->organizationManager->findByUser($user);

            $data = array_map(fn(Organization $org) => [
                'id' => $org->getId(),
                'name' => $org->getName(),
                'description' => $org->getDescription(),
                'responsibleUser' => [
                    'id' => $org->getResponsibleUser()->getId(),
                    'email' => $org->getResponsibleUser()->getEmail(),
                    'name' => $org->getResponsibleUser()->getFullName(),
                ],
                'eventsCount' => $org->getEvents()->count(),
                'eventNames' => $org->getEventNames(),
            ], $organizations);

            $this->sendSuccess(['organizations' => $data]);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * GET /api/organizations/<id>
     */
    public function actionRead(int $id): void
    {
        try {
            $organization = $this->organizationManager->findById($id);
            if (!$organization) {
                $this->sendError('Organization not found', IResponse::S404_NotFound);
                return;
            }

            $this->sendSuccess([
                'id' => $organization->getId(),
                'name' => $organization->getName(),
                'description' => $organization->getDescription(),
                'responsibleUser' => [
                    'id' => $organization->getResponsibleUser()->getId(),
                    'email' => $organization->getResponsibleUser()->getEmail(),
                    'name' => $organization->getResponsibleUser()->getFullName(),
                ],
                'events' => array_map(fn($event) => [
                    'id' => $event->getId(),
                    'title' => $event->getTitle(),
                    'startsAt' => $event->getStartsAt()->format('Y-m-d H:i'),
                ], $organization->getEvents()->toArray()),
            ]);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * POST /api/organizations
     */
    public function actionCreate(): void
    {
        try {
            /** @var User|null $user */
            $user = $this->userManager->findById((int) $this->getUser()->getId());
            if (!$user || !$user->isOrganizer()) {
                $this->sendError('Only organizers can create organizations', IResponse::S403_Forbidden);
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

            if (empty($data['name'])) {
                $this->sendError('Name is required');
                return;
            }

            $organization = new Organization();
            $organization->setName($data['name']);
            $organization->setDescription($data['description'] ?? null);
            $organization->setResponsibleUser($user);

            $this->organizationManager->save($organization);

            $this->sendSuccess(['message' => 'Organization created', 'id' => $organization->getId()], IResponse::S201_Created);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * PUT /api/organizations/<id>
     */
    public function actionUpdate(int $id): void
    {
        try {
            /** @var Organization|null $organization */
            $organization = $this->organizationManager->findById($id);

            if (!$organization) {
                $this->sendError('Organization not found', IResponse::S404_NotFound);
                return;
            }

            $identity = $this->getUser()->getIdentity();
            if (!$identity instanceof IIdentity) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            $userId = (int) $identity->getId();

            /** @var User|null $user */
            $user = $this->userManager->findById($userId);
            if (!$user) {
                $this->sendError('User not found', IResponse::S404_NotFound);
                return;
            }

            $responsible = $organization->getResponsibleUser();
            if ($responsible->getId() !== $user->getId()) {
                $this->sendError('Forbidden: not your organization', IResponse::S403_Forbidden);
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

            $updated = false;

            if (!empty($data['name'])) {
                $organization->setName($data['name']);
                $updated = true;
            }

            if (array_key_exists('description', $data)) {
                $organization->setDescription($data['description']);
                $updated = true;
            }

            if (!$updated) {
                $this->sendError('Nothing to update');
                return;
            }

            $this->organizationManager->save($organization);
            $this->sendSuccess(['message' => 'Organization updated']);

        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * DELETE /api/organizations/<id>
     */
    public function actionDelete(int $id): void
    {
        try {
            $organization = $this->organizationManager->findById($id);
            if (!$organization) {
                $this->sendError('Organization not found', IResponse::S404_NotFound);
                return;
            }

            $identity = $this->getUser()->getIdentity();
            if (!$identity instanceof IIdentity) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            $userId = (int) $identity->getId();

            /** @var User|null $user */
            $user = $this->userManager->findById($userId);

            if (!$user) {
                $this->sendError('User not found', IResponse::S404_NotFound);
                return;
            }

            if ($organization->getResponsibleUser()->getId() !== $user->getId()) {
                $this->sendError('Forbidden: not your organization', IResponse::S403_Forbidden);
                return;
            }

            $this->organizationManager->delete($organization);
            $this->sendNoContent();
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }
}
