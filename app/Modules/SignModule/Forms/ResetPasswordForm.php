<?php

namespace App\Modules\SignModule\Forms;

use App\Managers\UserManager;
use Nette\Application\UI\Form;
use Nette\Forms\Form as FormAlias;
use Nette\Localization\Translator;
use Nette\Mail\Mailer;
use Nette\Mail\Message;
use Random\RandomException;
use stdClass;
use Throwable;

final readonly class ResetPasswordForm
{
    public function __construct(private Translator $translator, private UserManager $userManager, private Mailer $mailer) {}

    public function create(): Form
    {
        $form = new Form;
        $form->setTranslator($this->translator);

        $form->addProtection($this->translator->translate('Security token expired. Please submit again'));

        $form->addText('email', $this->translator->translate('Email'))
            ->setRequired($this->translator->translate('Please enter a valid email address'))
            ->addRule(FormAlias::Email, $this->translator->translate('Please enter a valid email address'));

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

        $user = $this->userManager->findByEmail($values->email);
        if (!$user) {
            $presenter->flashMessage($this->translator->translate('User not found'), 'error');
            $presenter->redirect('this');
        }

        $code = random_int(100000, 999999);
        $session = $presenter->getSession()->getSection('reset_verification');
        $session->email = $values->email;
        $session->code = $code;
        $session->expires = time() + 300;
        $session->attempts = 0;

        $mail = new Message();
        $mail->setFrom('Actifity App <no-reply@example.com>')
            ->addTo($values->email)
            ->setSubject($this->translator->translate('Password reset code'))
            ->setHtmlBody("
                <h2>{$this->translator->translate('Your password reset code:')}</h2>
                <p><strong style='font-size:1.5em;color:#007bff;'>$code</strong></p>
                <p>{$this->translator->translate('This code is valid for 5 minutes')}</p>
            ");

        try {
            $this->mailer->send($mail);
        } catch (Throwable) {
            $presenter->flashMessage($this->translator->translate('Failed to send verification email'), 'error');

            $presenter->redirect('this');
        }

        $presenter->flashMessage($this->translator->translate('Verification code sent to your email. Please check your inbox'), 'success');

        $presenter->redirect(':Sign:Sign:verify');
    }
}
