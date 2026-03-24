<?php

namespace App\Modules\EventModule\Components;

use App\Managers\EventManager;
use App\Managers\UserManager;
use App\Models\Event;
use App\Models\User;
use Nette\Application\UI\Control;
use Nette\Application\UI\Form;
use Nette\Bridges\ApplicationLatte\TemplateFactory;
use Nette\Localization\Translator;
use Nette\Mail\Mailer;
use Nette\Mail\Message;
use Throwable;
use Tracy\Debugger;

final class EventGrid extends Control
{
    public function __construct(private readonly EventManager $eventManager, private readonly UserManager $userManager, private readonly int $userId, private readonly Translator $translator, private readonly Mailer $mailer, private readonly ?TemplateFactory $templateFactory = null) {}

    protected function createTemplate(?string $class = null): \Nette\Application\UI\Template
    {
        $template = $this->templateFactory?->createTemplate($this);
        $template?->setTranslator($this->translator);
        return $template ?? parent::createTemplate($class);
    }

    public function render(): void
    {
        $template = $this->getTemplate();
        $template->setFile(__DIR__ . '/templates/eventGrid.latte');

        /** @var User|null $user */
        $user = $this->userManager->findById($this->userId);

        if (!$user || !$user->isOrganizer()) {
            $template->events = [];
            $template->fields = [];
            $template->render();
            return;
        }

        $organizations = $user->getOrganizations();
        $orgIds = [];
        foreach ($organizations as $org) {
            $orgIds[] = $org->getId();
        }

        $events = [];
        if (!empty($orgIds)) {
            $events = $this->eventManager->findBy(['organization' => $orgIds]);
        }

        $fields = $this->eventManager->getListFields();

        foreach ($fields as &$f) {
            if (isset($f['label'])) {
                $f['label'] = $this->translator->translate($f['label']);
            }
        }
        unset($f);

        $template->fields = array_filter($fields, fn($f, $key) => isset($f['getter']) && $key !== 'id', ARRAY_FILTER_USE_BOTH);

        $template->events = $events;

        $template->detailLink = fn(int $id) => $this->getPresenter()->link(':Reservation:Reservation:view', ['id' => $id]);
        $template->editLink = fn(int $id) => $this->getPresenter()->link(':Event:Event:edit', ['id' => $id]);

        $template->render();
    }

    public function handleDelete(int $eventId): void
    {
        $presenter = $this->getPresenter();

        /** @var Event|null $event */
        $event = $this->eventManager->findById($eventId);

        if (!$event) {
            $presenter->flashMessage($this->translator->translate('Event not found'), 'error');
            $presenter->redirect('this');
        }

        $this->eventManager->remove($event);

        $presenter->flashMessage($this->translator->translate('Event deleted'), 'success');

        if ($presenter->isAjax()) {
            $this->redrawControl();
        } else {
            $presenter->redirect(':Account:Account:default', ['tab' => 'events']);
        }
    }

    public function handleNotifyParticipants(int $eventId): void
    {
        $presenter = $this->getPresenter();

        /** @var Event|null $event */
        $event = $this->eventManager->findById($eventId);
        if (!$event) {
            $presenter->flashMessage($this->translator->translate('Event not found'), 'error');
            $this->redrawControl();
            return;
        }

        $presenter->payload->notifyModal = [
            'eventId' => $eventId,
            'title' => $event->getTitle(),
            'participants' => array_map(
                fn($u) => ['email' => $u->getEmail(), 'name' => $u->getFullName()],
                $event->getParticipants()->toArray()
            ),
        ];

        $presenter->sendPayload();
    }

    public function handleSendNotification(int $eventId, string $message): void
    {
        $presenter = $this->getPresenter();

        /** @var Event|null $event */
        $event = $this->eventManager->findById($eventId);
        if (!$event) {
            $presenter->flashMessage($this->translator->translate('Event not found'), 'error');
            $this->redrawControl();
            return;
        }

        foreach ($event->getParticipants() as $participant) {
            $email = (new Message())
                ->setFrom('Actifity App <no-reply@actifity.app>')
                ->addTo($participant->getEmail())
                ->setSubject($this->translator->translate('Notification from organizer'))
                ->setHtmlBody(
                    sprintf(
                        '<p>%s</p><hr><p><em>%s</em></p>',
                        nl2br(htmlspecialchars($message)),
                        htmlspecialchars($event->getTitle())
                    )
                );

            try {
                $this->mailer->send($email);
            } catch (Throwable $e) {
                Debugger::log($e, 'email');
            }
        }

        $presenter->flashMessage($this->translator->translate('Notification sent to all participants'), 'success');

        $presenter->redirect(':Account:Account:default', ['tab' => 'events']);
    }

    protected function createComponentNotifyForm(): Form
    {
        $form = new Form;
        $form->addHidden('eventId');
        $form->addTextArea('message')
            ->setRequired('Please enter a message');

        $form->onSuccess[] = function ($form, $values): void {
            $this->handleSendNotification((int)$values->eventId, $values->message);
        };

        return $form;
    }
}
