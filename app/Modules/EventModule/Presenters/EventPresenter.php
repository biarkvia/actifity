<?php

namespace App\Modules\EventModule\Presenters;

use App\Modules\BaseModule\Presenters\BasePresenter;
use App\Modules\EventModule\Forms\EventForm;
use Nette\Application\UI\Form;

final class EventPresenter extends BasePresenter
{
    public function __construct(private readonly EventForm $eventForm) {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $this->template->title = $this->translator->translate('Events');
    }

    public function renderCreate(): void
    {
        $this->template->title = $this->translator->translate('Creating new event');
        $this->template->form = $this['eventForm'];
        $this->template->isEdit = false;
    }

    public function renderEdit(int $id): void
    {
        $this->template->title = $this->translator->translate('Edit event');
        $this->template->form = $this['eventForm'];
        $this->template->isEdit = true;
    }

    protected function createComponentEventForm(): Form
    {
        return $this->eventForm->create($this->getParameter('id'), (int) $this->getUser()->getId());
    }
}
