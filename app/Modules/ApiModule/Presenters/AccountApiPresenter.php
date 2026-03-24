<?php

namespace App\Modules\ApiModule\Presenters;

use App\Managers\UserManager;
use App\Models\User;
use Nette\Http\IResponse;
use Nette\Security\IIdentity;
use Throwable;

final class AccountApiPresenter extends BaseApiPresenter
{
    public function __construct(private readonly UserManager $userManager,) {
        parent::__construct();

        $this->requireAuth = true;
    }

    /**
     * GET /api/account
     */
    public function actionMe(): void
    {
        try {
            $identity = $this->getUser()->getIdentity();

            if (!$identity instanceof IIdentity) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            $userId = (int) $identity->getId();
            if (!$userId) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            /** @var User|null $user */
            $user = $this->userManager->findById($userId);
            if (!$user) {
                $this->sendError('User not found', IResponse::S404_NotFound);
                return;
            }

            $data = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'firstName' => $user->getFirstName(),
                'lastName' => $user->getLastName(),
                'phone' => $user->getPhone(),
                'isOrganizer' => $user->isOrganizer(),
            ];

            $this->sendSuccess(['account' => $data]);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * PUT /api/account
     * Warning! Email and password updates are handled exclusively via the UI with email verification
     */
    public function actionUpdate(): void
    {
        try {
            $userId = (int) $this->getUser()->getId();
            if (!$userId) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            $user = $this->userManager->findById($userId);
            if (!$user) {
                $this->sendError('User not found', IResponse::S404_NotFound);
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

            if (array_key_exists('email', $data) || array_key_exists('password', $data)) {
                $this->sendError('Email and password cannot be changed here. Use UI verification flow');
                return;
            }

            $updated = false;

            $map = [
                'firstName' => 'setFirstName',
                'lastName' => 'setLastName',
                'name' => 'setName',
                'bio' => 'setBio',
                'phone' => 'setPhone',
                'photo' => 'setPhoto',
            ];

            foreach ($map as $jsonKey => $setter) {
                if (array_key_exists($jsonKey, $data) && method_exists($user, $setter)) {
                    $user->{$setter}($data[$jsonKey]);
                    $updated = true;
                }
            }

            if (!$updated) {
                $this->sendError('Nothing to update or unsupported fields');
                return;
            }

            $this->userManager->save($user);

            $this->sendSuccess(['message' => 'Account updated']);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }
}
