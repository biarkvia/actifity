<?php

namespace App\Modules\ApiModule\Presenters;

use Nette\Application\AbortException;
use Nette\Application\UI\Presenter;
use Nette\Http\IResponse;
use Nette\Security\User;
use Throwable;
use Tracy\Debugger;

abstract class BaseApiPresenter extends Presenter
{
    /** @var User @inject */
    public User $user;

    protected bool $requireAuth = true;

    protected function startup(): void
    {
        parent::startup();

        if (ob_get_length()) {
            ob_clean();
        }

        $this->autoCanonicalize = false;
        $this->setView('');
        $this->setLayout(false);
        $this->getHttpResponse()->setHeader('Content-Type', 'application/json');

        if ($this->requireAuth && !$this->user->isLoggedIn()) {
            $this->sendError('Unauthorized', IResponse::S401_Unauthorized);
        }
    }

    protected function afterRender(): void
    {
        $this->terminate();
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function sendSuccess(array $data = [], int $code = IResponse::S200_OK): void
    {
        $this->getHttpResponse()->setCode($code);
        $this->sendJson([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    /**
     * @param array<string, mixed> $extra
     */
    protected function sendError(string $message, int $code = IResponse::S400_BadRequest, array $extra = []): void
    {
        $this->getHttpResponse()->setCode($code);

        $payload = [
            'status' => 'error',
            'code' => $code,
            'message' => $message,
        ];

        if ($extra) {
            $payload['details'] = $extra;
        }

        $this->sendJson($payload);
    }

    protected function sendNoContent(): void
    {
        $this->getHttpResponse()->setCode(IResponse::S204_NoContent);
        $this->terminate();
    }


    protected function processException(Throwable $e): void
    {
        if ($e instanceof AbortException) {
            return;
        }

        Debugger::log($e, 'security');

        $code = $e->getCode() ?: IResponse::S500_InternalServerError;
        $message = trim($e->getMessage()) ?: 'Internal Server Error';

        $this->sendError($message, $code);
    }
}
