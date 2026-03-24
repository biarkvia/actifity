<?php

namespace App\Modules\SignModule\Forms;

use App\Managers\UserManager;
use Nette\Application\AbortException;
use Nette\Application\UI\Form;
use Nette\Forms\Form as FormAlias;
use Nette\Localization\Translator;
use stdClass;
use Throwable;

final readonly class NewPasswordForm
{
    public function __construct(private Translator $translator, private UserManager $userManager) {}

    public function create(): Form
    {
        $form = new Form;
        $form->setTranslator($this->translator);

        $form->addPassword('password', $this->translator->translate('New password'))
            ->setRequired($this->translator->translate('Please enter a new password'))
            ->addRule(FormAlias::MinLength, $this->translator->translate('Password must be at least 8 characters long'), 8);

        $form->addPassword('passwordConfirm', $this->translator->translate('Confirm password'))
            ->setRequired($this->translator->translate('Please confirm your new password'))
            ->addRule(FormAlias::Equal, $this->translator->translate('Passwords do not match'), $form['password']);

        $form->addHidden('email');

        $form->addSubmit('save', $this->translator->translate('Save new password'));

        $form->onSuccess[] = [$this, 'formSucceeded'];

        return $form;
    }

    public function formSucceeded(Form $form, stdClass $values): void
    {
        $presenter = $form->getPresenter();
        if ($presenter === null) return;

        try {
            $this->userManager->updatePasswordByEmail($values->email, $values->password);

            $presenter->flashMessage($this->translator->translate('Password successfully updated! You can now log in'), 'success');

            $presenter->redirect(':Sign:Sign:default');

        } catch (Throwable $e) {
            if (!$e instanceof AbortException) {
                $presenter->flashMessage($this->translator->translate('Failed to update password'), 'error');

                $presenter->redirect('this');
            } else {
                throw $e;
            }
        }
    }
}
