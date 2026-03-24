<?php

namespace App\Modules\HomeModule\Presenters;

use App\Managers\EventManager;
use App\Modules\BaseModule\Presenters\BasePresenter;
use App\Modules\HomeModule\Forms\EventSearchForm;
use Nette\Application\UI\Form;

final class HomePresenter extends BasePresenter
{
    public function __construct(private readonly EventSearchForm $eventSearchForm, private readonly EventManager $eventManager) {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $this->template->translator = $this->translator;
        $this->template->title = $this->translator->translate('Home Page');
        $this->template->form = $this['eventSearchForm'];
        $this->template->sports = $this->eventManager->getSportPairs();
        $this->template->locations = $this->eventManager->getLocationPairs();

        $this->template->user = $this->getUser();

        $popular = $this->eventManager->getMostPopularEvents(3);

        if ($popular === []) {
            $popular = $this->eventManager->getUpcomingEvents(3);
        }

        $this->template->popularEvents = $popular;
    }

    protected function createComponentEventSearchForm(): Form
    {
        return $this->eventSearchForm->create($this->eventManager->getSportPairs(), $this->eventManager->getLocationPairs());
    }

    public function handleReserve(int $id): void
    {
        $this->redirect(':Reservation:Reservation:reserve', ['id' => $id]);
    }

    public function handleCancelReservation(int $id): void
    {
        $this->redirect(':Reservation:Reservation:cancelReservation', ['id' => $id]);
    }
}