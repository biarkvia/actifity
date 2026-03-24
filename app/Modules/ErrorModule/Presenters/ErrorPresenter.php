<?php

namespace App\Modules\ErrorModule\Presenters;

use App\Modules\BaseModule\Presenters\BasePresenter;
use Nette\Application\BadRequestException;
use Nette\Bridges\ApplicationLatte\Template;
use Throwable;

final class ErrorPresenter extends BasePresenter
{
    public function renderDefault(): void
    {
        $this->template->title = $this->translator->translate('Error Page');

        $exception = $this->getParameter('exception');

        if ($exception instanceof BadRequestException) {
            $code = $exception->getCode();
        } elseif ($exception instanceof Throwable) {
            $code = (int) $exception->getCode() ?: 500;
        } else {
            $code = 404;
        }

        $this->getHttpResponse()->setCode($code);

        $this->template->httpCode = $code;

        $templatesDir = __DIR__ . '/templates/Error';
        $file = $templatesDir . "/{$code}.latte";

        if (!is_file($file)) {
            $file = $templatesDir . '/' . ($code >= 400 && $code < 500 ? '4xx.latte' : '5xx.latte');
        }

        $template = $this->template;

        $template->setFile($file);
    }
}
