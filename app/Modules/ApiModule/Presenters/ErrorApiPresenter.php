<?php

namespace App\Modules\ApiModule\Presenters;

use Nette\Application\BadRequestException;
use Nette\Application\UI\Presenter;
use Throwable;

final class ErrorApiPresenter extends Presenter
{
    protected function startup(): void
    {
        parent::startup();

        $this->autoCanonicalize = false;
    }

    public function renderDefault(): void
    {
        if (ob_get_length()) {
            ob_clean();
        }

        $exception = $this->getParameter('exception');
        $code = 500;
        $message = 'Internal Server Error';

        if ($exception instanceof BadRequestException) {
            $code = $exception->getCode() ?: 400;
            $message = $exception->getMessage() ?: 'Bad Request';
        } elseif ($exception instanceof Throwable) {
            $code = $exception->getCode() ?: 500;
            $message = $exception->getMessage() ?: 'Unexpected Error';
        }

        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'status' => 'error',
            'code' => $code,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }
}
