<?php

namespace App\Modules\SignModule\Forms;

use App\Managers\UserManager;
use Nette\Application\UI\Form;
use Nette\Forms\Form as FormAlias;
use Nette\Localization\Translator;
use Nette\Mail\Mailer;
use Nette\Mail\Message;
use Nette\Security\AuthenticationException;
use Nette\Security\User;
use Random\RandomException;
use stdClass;
use Throwable;

final readonly class SignForm
{
    public function __construct(private Translator $translator, private User $user, private UserManager $userManager, private Mailer $mailer) {}

    public function create(): Form
    {
        $form = new Form;

        $form->setTranslator($this->translator);

        $form->addProtection($this->translator->translate('Security token expired. Please submit again'));

        $form->addText('email', $this->translator->translate('Email'))
            ->setRequired()
            ->addRule(FormAlias::Email, $this->translator->translate('Please enter a valid email address'));

        $form->addPassword('password', $this->translator->translate('Password'))
            ->setRequired();

        $form->addSubmit('send', $this->translator->translate('Send verification code'));

        $form->onSuccess[] = [$this, 'formSucceeded'];

        return $form;
    }

    /**
     * @throws RandomException
     */
    public function formSucceeded(Form $form, stdClass $values): void
    {
        $presenter = $form->getPresenter();
        if ($presenter === null) return;

        $userEntity = $this->userManager->findByEmail($values->email);
        if (!$userEntity) {
            $presenter->flashMessage($this->translator->translate('Invalid credentials'), 'error');

            $presenter->redirect('this');
        }

        try {
            /** @phpstan-ignore-next-line */
            $this->user->getAuthenticator()->authenticate($values->email, $values->password);
        } catch (AuthenticationException) {
            $presenter->flashMessage($this->translator->translate('Invalid credentials'), 'error');

            $presenter->redirect('this');
        }

        $now = time();

        if (!$userEntity->isAdmin()) {
            $limitSection = $presenter->getSession()->getSection('login_limit');
            $now = time();

            if (isset($limitSection->blockedUntil) && $limitSection->blockedUntil > $now) {
                $minutes = ceil(($limitSection->blockedUntil - $now) / 60);
                $presenter->flashMessage(sprintf($this->translator->translate('Too many attempts. Please try again in %d minutes'), $minutes), 'error');
                $presenter->redirect('this');
            }

            $limitSection->count = ($limitSection->count ?? 0) + 1;
            if ($limitSection->count > 5) {
                $limitSection->blockedUntil = $now + 20 * 60;
                $limitSection->count = 0;
                $presenter->flashMessage($this->translator->translate('Too many verification requests. Please wait 20 minutes'), 'error');
                $presenter->redirect('this');
            }
        }

        $verificationCode = random_int(100000, 999999);
        $session = $presenter->getSession()->getSection('verification');
        $session->email = $values->email;
        $session->password = $values->password;
        $session->code = $verificationCode;
        $session->expires = $now + 300;
        $session->mode = 'login';
        $session->attempts = 0;

        $emailMessage = new Message();
        $emailMessage->setFrom('Actifity App <your.email@gmail.com>')
            ->addTo($values->email)
            ->setSubject($this->translator->translate('Login verification code'))
            ->setHtmlBody("
                <h2>{$this->translator->translate('Your login verification code:')}</h2>
                <p><strong style='font-size: 1.5em; color: #007bff;'>$verificationCode</strong></p>
                <p>{$this->translator->translate('This code is valid for 5 minutes')}</p>
            ");

        try {
            $this->mailer->send($emailMessage);
        } catch (Throwable) {
            $presenter->flashMessage($this->translator->translate('Failed to send verification email'), 'error');
            $presenter->redirect('this');
        }

        $presenter->flashMessage($this->translator->translate('Verification code sent to your email. Please check your inbox'), 'success');

        $presenter->redirect(':Sign:Sign:login');
    }
}