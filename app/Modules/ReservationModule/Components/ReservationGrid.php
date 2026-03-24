<?php

namespace App\Modules\ReservationModule\Components;

use App\Managers\EventManager;
use App\Managers\UserManager;
use App\Models\Event;
use App\Models\User;
use Nette\Application\UI\Control;
use Nette\Localization\Translator;
use Nette\Bridges\ApplicationLatte\TemplateFactory;

final class ReservationGrid extends Control
{
    public function __construct(private readonly EventManager $eventManager, private readonly UserManager $userManager, private readonly int $userId, private readonly Translator $translator, private readonly ?TemplateFactory $templateFactory = null) {}

    protected function createTemplate(?string $class = null): \Nette\Application\UI\Template
    {
        $template = $this->templateFactory?->createTemplate($this);
        $template?->setTranslator($this->translator);
        return $template ?? parent::createTemplate($class);
    }

    public function render(): void
    {
        $template = $this->getTemplate();
        $template->setFile(__DIR__ . '/templates/reservationGrid.latte');
        $template->detailLink = fn(int $id) => $this->getPresenter()->link(':Reservation:Reservation:view', ['id' => $id]);

        $fields = $this->eventManager->getEditFields();

        foreach ($fields as &$f) {
            if (isset($f['label'])) {
                $f['label'] = $this->translator->translate($f['label']);
            }
        }
        unset($f);

        $template->fields = array_filter($fields, fn($f, $key) => isset($f['getter']) && $key !== 'id', ARRAY_FILTER_USE_BOTH);

        $template->reservations = $this->eventManager->getUserReservedEvents($this->userId);

        $template->render();
    }

    public function handleCancel(int $eventId): void
    {
        $presenter = $this->getPresenter();

        /** @var User|null $user */
        $user = $this->userManager->findById($this->userId);

        /** @var Event|null $event */
        $event = $this->eventManager->findById($eventId);

        if (!$user) {
            $presenter->flashMessage($this->translator->translate('User not found'), 'error');

            $presenter->redirect('this');
        }

        if (!$event) {
            $presenter->flashMessage($this->translator->translate('Event not found'), 'error');

            $presenter->redirect('this');
        }

        $isReserved = false;
        foreach ($event->getParticipants() as $participant) {
            if ($participant->getId() === $user->getId()) {
                $isReserved = true;
                break;
            }
        }

        if (!$isReserved) {
            $presenter->flashMessage($this->translator->translate('You have no active reservation for this event'), 'error');

            $presenter->redirect('this');
        }

        $event->removeParticipant($user);
        $this->eventManager->save($event);

        $presenter->flashMessage($this->translator->translate('Your reservation has been cancelled'), 'success');

        if ($presenter->isAjax()) {
            $this->redrawControl();
        } else {
            $presenter->redirect(':Account:Account:default', ['tab' => 'reservations']);
        }
    }
}