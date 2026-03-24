<?php

namespace App\Modules\ApiModule\Presenters;

use Nette\Http\IResponse;
use Nette\Security\AuthenticationException;
use Nette\Security\IIdentity;
use Throwable;

final class SignApiPresenter extends BaseApiPresenter
{
    public function __construct() {
        parent::__construct();

        $this->requireAuth = false;
    }

    /**
     * POST /api/auth/login
     */
    public function actionLogin(): void
    {
        try {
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

            if (empty($data['email']) || empty($data['password'])) {
                $this->sendError('Email and password are required');
                return;
            }

            try {
                $this->user->login($data['email'], $data['password']);
            } catch (AuthenticationException) {
                $this->sendError('Invalid credentials', IResponse::S401_Unauthorized);
                return;
            }

            $identity = $this->user->getIdentity();
            if (!$identity instanceof IIdentity) {
                $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
                return;
            }

            $this->sendSuccess([
                'message' => 'Login successful',
                'sessionId' => session_id(),
                'user' => [
                    'id' => $identity->getId(),
                    'email' => $identity->email ?? null,
                    'name' => trim(($identity->firstName ?? '') . ' ' . ($identity->lastName ?? '')),
                ],
            ]);
        } catch (Throwable $e) {
            $this->processException($e);
        }
    }

    /**
     * GET /api/auth/me
     */
    public function actionMe(): void
    {
        if (!$this->user->isLoggedIn()) {
            $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
            return;
        }

        $identity = $this->user->getIdentity();
        if (!$identity instanceof IIdentity) {
            $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
            return;
        }

        $this->sendSuccess([
            'id' => $identity->getId(),
            'email' => $identity->email ?? null,
            'firstName' => $identity->firstName ?? null,
            'lastName' => $identity->lastName ?? null,
            'roles' => $identity->roles ?? [],
        ]);
    }

    /**
     * POST /api/auth/logout
     */
    public function actionLogout(): void
    {
        if (!$this->user->isLoggedIn()) {
            $this->sendError('Not logged in');
            return;
        }

        $this->user->logout(true);
        $this->sendSuccess(['message' => 'Logged out']);
    }
}
