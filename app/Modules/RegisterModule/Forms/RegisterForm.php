<?php

namespace App\Modules\RegisterModule\Forms;

use App\Managers\UserManager;
use Nette\Application\UI\Form;
use Nette\Forms\Form as FormAlias;
use Nette\Localization\Translator;
use Nette\Mail\Message;
use Nette\Mail\Mailer;
use Random\RandomException;
use stdClass;
use Throwable;
use Tracy\Debugger;

final readonly class RegisterForm
{
    public function __construct(private UserManager $userManager, private Translator $translator, private Mailer $mailer) {}

    public function create(): Form
    {
        $form = new Form;

        $form->setTranslator($this->translator);

        $form->addProtection($this->translator->translate('Security token expired. Please submit again'));

        $form->addCheckbox('isOrganizer', $this->translator->translate('I am an organizer'));

        $form->addText('firstName', $this->translator->translate('First name'))
            ->setRequired($this->translator->translate('First name is required'));

        $form->addText('lastName', $this->translator->translate('Last name'))
            ->setRequired($this->translator->translate('Last name is required'));

        $form->addText('phone', $this->translator->translate('Phone'))
            ->setRequired(false)
            ->addRule(FormAlias::Pattern, $this->translator->translate('Please enter a valid phone number'), '^\+?[0-9\s-]+$');

        $form->addText('email', $this->translator->translate('Email'))
            ->setRequired()
            ->addRule(FormAlias::Email, $this->translator->translate('Please enter a valid email address'))
            ->addRule(function ($input) {
                $exists = $this->userManager->findByEmail($input->value);
                return !$exists;
            }, $this->translator->translate('Email is already registered'));

        $form->addPassword('password', $this->translator->translate('Password'))
            ->setRequired()
            ->addRule(FormAlias::MinLength, $this->translator->translate('Password must be at least 8 characters long'), 8);

        $form->addPassword('passwordVerify', $this->translator->translate('Repeat password'))
            ->setRequired()
            ->addRule(FormAlias::Equal, $this->translator->translate('Passwords must match'), $form['password']);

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
        if ($presenter === null) {
            return;
        }

        $limitSession = $presenter->getSession()->getSection('registration_limit');
        $now = time();

        if (isset($limitSession->blockedUntil) && $limitSession->blockedUntil <= $now) {
            unset($limitSession->blockedUntil, $limitSession->attempts);
        }

        if (isset($limitSession->blockedUntil) && $limitSession->blockedUntil > $now) {
            $minutes = ceil(($limitSession->blockedUntil - $now) / 60);
            $presenter->flashMessage(sprintf($this->translator->translate('Too many attempts. Please try again in %d minutes'), $minutes), 'error');
            $presenter->redirect('this');
        }

        $limitSession->attempts = ($limitSession->attempts ?? 0) + 1;

        if ($limitSession->attempts >= 5) {
            $limitSession->blockedUntil = $now + 20 * 60;
            $limitSession->attempts = 0;
            $presenter->flashMessage($this->translator->translate('You have reached the limit of verification emails. Please wait 20 minutes'), 'error');
            $presenter->redirect('this');
        }

        if ($this->userManager->findByEmail($values->email)) {
            $presenter->flashMessage($this->translator->translate('Email is already registered'), 'error');
            $presenter->redirect('this');
        }

        $session = $presenter->getSession()->getSection('registration');
        $session->data = [
            'email' => $values->email,
            'password' => $values->password,
            'firstName' => $values->firstName,
            'lastName' => $values->lastName,
            'phone' => $values->phone,
            'isOrganizer' => $values->isOrganizer ?? false,
        ];

        unset($session->code, $session->expires);
        $verificationCode = random_int(100000, 999999);
        $session->code = $verificationCode;
        $session->expires = time() + 300;

        $emailMessage = new Message();
        $emailMessage->setFrom('Actifity App <your.email@gmail.com>')
            ->addTo($values->email)
            ->setSubject($this->translator->translate('Email verification code'))
            ->setHtmlBody("
            <h2>{$this->translator->translate('Welcome to our platform!')}</h2>
            <p>{$this->translator->translate('Your verification code is:')} 
            <strong style='font-size: 1.5em; color: #007bff;'>$verificationCode</strong></p>
            <p>{$this->translator->translate('This code is valid for 5 minutes')}</p>
        ");

        try {
            $this->mailer->send($emailMessage);
        } catch (Throwable $e) {
            Debugger::log($e, 'email');

            $presenter->flashMessage($this->translator->translate('Failed to send verification email. Please try again later'), 'error');

            $presenter->redirect('this');
        }

        $presenter->flashMessage($this->translator->translate('Verification code has been sent to your email'), 'success');

        $presenter->redirect(':Register:Register:verify');
    }
}
