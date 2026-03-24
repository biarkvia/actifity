<?php

namespace App\Modules\ReservationModule\Presenters;

use App\Managers\EventManager;
use App\Managers\UserManager;
use App\Models\User;
use App\Modules\BaseModule\Presenters\BasePresenter;
use App\Models\Event;
use DateTime;
use Exception;
use Nette\Http\Session;
use Nette\Http\SessionSection;
use Nette\Mail\Mailer;
use Nette\Mail\Message;
use Nette\Utils\Paginator;
use Throwable;
use Tracy\Debugger;

final class ReservationPresenter extends BasePresenter
{
    /** @var Event[] */
    private array $events = [];
    private Paginator $paginator;

    private SessionSection $filterSession;

    public function __construct(private readonly EventManager $eventManager, private readonly UserManager $userManager, Session $session, private readonly Mailer $mailer) {
        parent::__construct();

        $this->paginator = new Paginator();

        $this->filterSession = $session->getSection('reservationFilters');
    }

    /**
     * @param array<int>|null $sport
     * @param array<int>|null $location
     * @throws Exception
     */
    public function actionDefault(?string $query = null, ?array $sport = null, ?array $location = null, ?string $organization = null, ?string $dateFrom = null, ?string $dateTo = null, ?int $capacityMin = null, ?int $capacityMax = null, int $page = 1): void {
        $fromObj = $dateFrom ? new DateTime($dateFrom) : null;
        $toObj = $dateTo ? new DateTime($dateTo) : null;
        $sport = $sport ? : [];
        $location = $location ? : [];

        $this->filterSession->filters = [
            'query' => $query,
            'sport' => $sport,
            'location' => $location,
            'organization' => $organization,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'capacityMin' => $capacityMin,
            'capacityMax' => $capacityMax,
            'page' => $page,
        ];

        $total = $this->eventManager->countSearch($query, $sport, $location, $organization, $fromObj, $toObj, $capacityMin, $capacityMax);

        $this->paginator->setItemCount($total)->setItemsPerPage(6)->setPage($page);

        $this->events = $this->eventManager->search($query, $sport, $location, $organization, $fromObj, $toObj, $capacityMin, $capacityMax, $this->paginator->getLength(), $this->paginator->getOffset());
    }

    public function renderDefault(): void
    {
        $this->template->events = $this->events;
        $this->template->paginator = $this->paginator;
        $this->template->title = $this->translator->translate('Reservation');
    }

    public function actionView(int $id): void
    {
        $event = $this->eventManager->findById($id);

        if (!$event) {
            $this->error($this->translator->translate('Event not found'));
        }

        /** @var Event $event */
        $this->template->title = $event->getTitle();
        $this->template->event = $event;
        $this->template->currentUser = $this->userManager->findById((int) $this->getUser()->getId());
    }

    public function actionReserve(int $id, ?string $backlink = null, ?string $from = null): void
    {
        $userId = (int) $this->getUser()->getId();
        if (!$userId) {
            $this->flashMessage($this->translator->translate('You need to be logged in to make a reservation'), 'warning');
            $this->redirect('Reservation:default');
        }

        /** @var Event|null $event */
        $event = $this->eventManager->findById($id);
        if (!$event) {
            $this->flashMessage($this->translator->translate('Event not found'), 'error');
            $this->redirect('Reservation:default');
        }

        /** @var User|null $user */
        $user = $this->userManager->findById($userId);
        if (!$user) {
            $this->flashMessage($this->translator->translate('User not found'), 'error');
            $this->redirect('Reservation:default');
        }

        if ($event->getParticipants()->contains($user)) {
            $this->flashMessage($this->translator->translate('You have already reserved this event'), 'success');
            $this->redirect('Reservation:default');
        }

        if ($event->getParticipants()->count() >= $event->getCapacity()) {
            $this->flashMessage($this->translator->translate('Sorry, this event is already full'), 'warning');
            $this->redirect('Reservation:default');
        }

        $event->addParticipant($user);
        $this->eventManager->save($event);

        $this->flashMessage($this->translator->translate('Your reservation has been successfully confirmed!'), 'success');

        $this->sendNotification(
            $user->getEmail(),
            $this->translator->translate('Reservation confirmed'),
            sprintf(
                '<p>%s %s,</p><p>%s "%s" %s</p>',
                htmlspecialchars($user->getFirstName()),
                htmlspecialchars($user->getLastName()),
                $this->translator->translate('Your reservation for the event'),
                htmlspecialchars($event->getTitle()),
                $this->translator->translate('has been confirmed!')
            )
        );

        $this->sendNotification(
            $event->getOrganization()->getResponsibleUser()->getEmail(),
            $this->translator->translate('New participant joined your event'),
            sprintf(
                '<p>%s %s %s "%s".</p>',
                htmlspecialchars($user->getFirstName()),
                htmlspecialchars($user->getLastName()),
                $this->translator->translate('has joined your event'),
                htmlspecialchars($event->getTitle())
            )
        );

        if ($backlink) {
            $this->restoreRequest($backlink);
            return;
        }

        if ($from && strtolower($from) === 'home') {
            $this->redirect(':Home:Home:default');
        }

        if ($this->filterSession->filters) {
            $this->redirect('Reservation:default', $this->filterSession->filters);
        }

        $this->redirect('Reservation:default');
    }

    public function actionCancelReservation(int $id, ?string $backlink = null): void
    {
        $userId = (int) $this->getUser()->getId();
        if (!$userId) {
            $this->flashMessage($this->translator->translate('You must be logged in to cancel your reservation'), 'warning');
            $this->redirect('Reservation:default');
        }

        /** @var Event|null $event */
        $event = $this->eventManager->findById($id);

        if (!$event) {
            $this->flashMessage($this->translator->translate('Event not found'), 'error');
            $this->redirect('Reservation:default');
        }

        /** @var User|null $user */
        $user = $this->userManager->findById($userId);
        if (!$user) {
            $this->flashMessage($this->translator->translate('User not found'), 'error');
            $this->redirect('Reservation:default');
        }

        $participants = $event->getParticipants()->toArray();
        $hasReservation = false;

        foreach ($participants as $participant) {
            if ($participant->getId() === $user->getId()) {
                $hasReservation = true;
                break;
            }
        }

        if ($hasReservation === false) {
            $this->flashMessage($this->translator->translate('You have no active reservation for this event'), 'error');
            $this->redirect('Reservation:default');
        }

        $event->removeParticipant($user);
        $this->eventManager->save($event);

        $this->flashMessage($this->translator->translate('Your reservation has been cancelled'), 'success');

        $this->sendNotification(
            $user->getEmail(),
            $this->translator->translate('Reservation cancelled'),
            sprintf(
                '<p>%s %s,</p><p>%s "%s".</p>',
                htmlspecialchars($user->getFirstName()),
                htmlspecialchars($user->getLastName()),
                $this->translator->translate('You have cancelled your reservation for the event'),
                htmlspecialchars($event->getTitle())
            )
        );

        $this->sendNotification(
            $event->getOrganization()->getResponsibleUser()->getEmail(),
            $this->translator->translate('Participant left your event'),
            sprintf(
                '<p>%s %s %s "%s".</p>',
                htmlspecialchars($user->getFirstName()),
                htmlspecialchars($user->getLastName()),
                $this->translator->translate('has left the event'),
                htmlspecialchars($event->getTitle())
            )
        );

        if ($backlink) {
            $this->restoreRequest($backlink);
            return;
        }

        $this->redirect('Reservation:default');
    }

    public function renderView(int $id): void
    {
        /** @var Event|null $event */
        $event = $this->eventManager->findById($id);
        if (!$event) {
            $this->error($this->translator->translate('Event not found'));
        }

        $this->template->event = $event;
        $this->template->currentUser = $this->userManager->findById((int) $this->getUser()->getId());
        $this->template->title = $event->getTitle();
        $this->template->backlink = $this->getParameter('backlink');

        if ($this->isAjax() || isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            $this->setLayout(false);
        }
    }


    private function sendNotification(string $to, string $subject, string $body): void
    {
        $message = (new Message())
            ->setFrom('Actifity App <no-reply@actifity.app>')
            ->addTo($to)
            ->setSubject($subject)
            ->setHtmlBody($body);

        try {
            $this->mailer->send($message);
        } catch (Throwable $e) {
            Debugger::log($e, 'email');
        }
    }
}