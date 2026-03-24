<?php

namespace App\Modules\AccountModule\Presenters;

use App\Managers\EventManager;
use App\Managers\OrganizationManager;
use App\Managers\UserManager;
use App\Models\User;
use App\Modules\EventModule\Components\EventGrid;
use App\Modules\AccountModule\Components\OrganizationGrid;
use App\Modules\AccountModule\Forms\AccountForm;
use App\Modules\BaseModule\Presenters\BasePresenter;
use App\Modules\RegisterModule\Forms\VerifyForm;
use App\Modules\ReservationModule\Components\ReservationGrid;
use Nette\Application\UI\Form;
use Nette\Bridges\ApplicationLatte\TemplateFactory;
use Nette\Mail\Mailer;
use Nette\Mail\Message;
use Random\RandomException;
use Throwable;
use Tracy\Debugger;

final class AccountPresenter extends BasePresenter
{
    private AccountForm $accountForm;

    private UserManager $userManager;

    private EventManager $eventManager;

    private OrganizationManager $organizationManager;

    public function __construct(AccountForm $accountForm, UserManager $userManager, EventManager $eventManager, OrganizationManager $organizationManager, private readonly TemplateFactory $templateFactory, private readonly Mailer $mailer, private readonly VerifyForm $verifyForm)
    {
        parent::__construct();

        $this->accountForm = $accountForm;
        $this->userManager = $userManager;
        $this->eventManager = $eventManager;
        $this->organizationManager = $organizationManager;
    }

    public function renderDefault(): void
    {
        $this->template->title = $this->translator->translate('My account');

        $userId = (int) $this->getUser()->getId();

        /** @var User|null $user */
        $user = $this->userManager->findById($userId);

        $tab = $this->getParameter('tab', 'data');
        $this->template->activeTab = $tab;

        $this->template->account = $user;
        $this->template->form = $this->accountForm->create($userId, true);
        $this->template->currentPhoto = $user?->getPhoto() ?: '/uploads/users/default.png';

        $this->template->isOrganizer = $user?->isOrganizer() ?? false;

        $this->template->hasOrganization = $user && $this->organizationManager->hasOrganizationForUser($user);
    }


    public function renderEdit(): void
    {
        $this->template->title = $this->translator->translate('Edit account');

        $userId = (int) $this->getUser()->getId();

        /** @var User|null $user */
        $user = $this->userManager->findById($userId);

        $this->template->form = $this['editForm'];
        $this->template->currentPhoto = $user?->getPhoto() ?: '/uploads/users/default.png';
    }

    protected function createComponentEditForm(): Form
    {
        return $this->accountForm->create((int) $this->getUser()->getId());
    }

    public function handleDeleteAccount(): void
    {
        $userId = (int) $this->getUser()->getId();
        $user = $this->userManager->findById($userId);

        if ($user) {
            $this->userManager->delete($user);
            $this->getUser()->logout(true);
            $this->flashMessage($this->translator->translate('Your account has been deleted'), 'success');
            $this->redirect(':Home:Home:default');
        }
    }

    public function handleDeletePhoto(): void
    {
        $userId = (int) $this->getUser()->getId();

        /** @var User|null $user */
        $user = $this->userManager->findById($userId);
        if (!$user) {
            $this->error('User not found');
        }

        $path = $user->getPhoto();
        if ($path && $path !== '/uploads/default.png') {
            $abs = realpath(__DIR__ . '/../../../../www' . $path);
            if ($abs !== false && is_file($abs)) {
                @unlink($abs);
            }
        }

        $user->setPhoto(null);
        $this->userManager->save($user);

        $this->redirect('this');
    }

    protected function createComponentReservationGrid(): ReservationGrid
    {
        return new ReservationGrid($this->eventManager, $this->userManager, (int) $this->getUser()->getId(), $this->translator, $this->templateFactory);
    }

    public function renderReservations(): void
    {
        $this->template->title = $this->translator->translate('My reservations');
        $this->template->activeTab = 'reservations';
    }

    /**
     * @throws RandomException
     */
    public function handleChangeEmailRequest(string $newEmail): void
    {
        $userId = (int) $this->getUser()->getId();
        $user = $this->userManager->findById($userId);

        if (!$user) {
            $this->error('User not found');
        }

        if ($this->userManager->findByEmail($newEmail)) {
            $this->flashMessage($this->translator->translate('This email is already in use'), 'error');
            $this->redirect('this');
        }

        $session = $this->getSession()->getSection('change_email');
        $session->userId = $userId;
        $session->newEmail = $newEmail;
        $session->code = random_int(100000, 999999);
        $session->expires = time() + 300;

        $mail = (new Message())
            ->setFrom('Actifity App <your.email@gmail.com>')
            ->addTo($newEmail)
            ->setSubject($this->translator->translate('Confirm your new email'))
            ->setHtmlBody("
                <h2>{$this->translator->translate('Email change confirmation')}</h2>
                <p>{$this->translator->translate('Your verification code is:')} 
                <strong style='font-size: 1.5em; color: #007bff;'>{$session->code}</strong></p>
                <p>{$this->translator->translate('This code is valid for 5 minutes')}</p>
            ");

        try {
            $this->mailer->send($mail);
        } catch (Throwable $e) {
            Debugger::log($e, 'email');

            $this->flashMessage($this->translator->translate('We could not send the confirmation email, please try again later'), 'warning');

            $this->redirect('this');
        }

        $this->flashMessage($this->translator->translate('Verification code sent to your new email'), 'success');

        $this->redirect('verify');
    }

    public function renderVerify(): void
    {
        $this->template->title = $this->translator->translate('Verify your new email');
        $this->template->form = $this['verifyEmailForm'];
        $this->template->mode = 'change_email';

        $this->template->setFile(__DIR__ . '/../../RegisterModule/Presenters/templates/Register/verify.latte');
    }

    protected function createComponentVerifyEmailForm(): Form
    {
        return $this->verifyForm->create('change_email');
    }

    protected function createComponentOrganizationGrid(): OrganizationGrid
    {
        return new OrganizationGrid($this->organizationManager, $this->userManager, (int) $this->getUser()->getId(), $this->translator, $this->templateFactory);
    }

    protected function createComponentEventGrid(): EventGrid
    {
        return new EventGrid($this->eventManager, $this->userManager, (int) $this->getUser()->getId(), $this->translator, $this->mailer, $this->templateFactory);
    }

    /**
     * @throws RandomException
     */
    public function handleDeleteAccountRequest(): void
    {
        $userId = (int) $this->getUser()->getId();

        /** @var User|null $user */
        $user = $this->userManager->findById($userId);

        if (!$user) {
            $this->error('User not found');
        }

        $session = $this->getSession()->getSection('delete_account');
        $session->userId = $userId;
        $session->code = random_int(100000, 999999);
        $session->expires = time() + 300;

        $mail = (new Message())
            ->setFrom('Actifity App <your.email@gmail.com>')
            ->addTo($user->getEmail())
            ->setSubject($this->translator->translate('Confirm account deletion'))
            ->setHtmlBody("
            <h2>{$this->translator->translate('Account deletion confirmation')}</h2>
            <p>{$this->translator->translate('Your verification code is:')} 
            <strong style='font-size: 1.5em; color: #dc3545;'>{$session->code}</strong></p>
            <p>{$this->translator->translate('This code is valid for 5 minutes')}</p>
        ");

        try {
            $this->mailer->send($mail);
        } catch (Throwable $e) {
            Debugger::log($e, 'email');

            $this->flashMessage($this->translator->translate('We could not send the confirmation email, please try again later'), 'warning');

            $this->redirect('this');
        }

        $this->flashMessage($this->translator->translate('Verification code sent to your email'), 'success');

        $this->redirect('delete');
    }

    public function renderDelete(): void
    {
        $this->template->title = $this->translator->translate('Verify account deletion');
        $this->template->form = $this['deleteForm'];
        $this->template->mode = 'delete_account';
        $this->template->setFile(__DIR__ . '/../../RegisterModule/Presenters/templates/Register/verify.latte');
    }

    protected function createComponentDeleteForm(): Form
    {
        return $this->verifyForm->create('delete_account');
    }
}