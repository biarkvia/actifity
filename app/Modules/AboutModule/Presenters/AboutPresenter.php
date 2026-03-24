<?php

namespace App\Modules\AboutModule\Presenters;

use App\Modules\BaseModule\Presenters\BasePresenter;

final class AboutPresenter extends BasePresenter
{
    public function renderDefault(): void
    {
        $this->template->title = $this->translator->translate('About the app');
    }
}