<?php

namespace App\Modules\SignModule\Presenters;

use App\Modules\BaseModule\Presenters\BasePresenter;
use App\Modules\RegisterModule\Forms\VerifyForm;
use App\Modules\SignModule\Forms\NewPasswordForm;
use App\Modules\SignModule\Forms\ResetPasswordForm;
use App\Modules\SignModule\Forms\SignForm;
use Nette\Application\UI\Form;
use Nette\Forms\Controls\HiddenField;

final class SignPresenter extends BasePresenter
{
    public function __construct(private readonly SignForm $signForm, private readonly VerifyForm $verifyForm, private readonly ResetPasswordForm $resetPasswordForm, private readonly NewPasswordForm $newPasswordForm) {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $this->template->title = $this->translator->translate('Login');
        $this->template->form = $this['loginForm'];
    }

    protected function createComponentLoginForm(): Form
    {
        return $this->signForm->create();
    }

    public function renderLogin(): void
    {
        $this->template->title = $this->translator->translate('Login verification');
        $this->template->form = $this['verifyFormLogin'];
        $this->template->mode = 'login';

        $this->template->setFile(__DIR__ . '/../../RegisterModule/Presenters/templates/Register/verify.latte');
    }

    public function renderReset(): void
    {
        $this->template->title = $this->translator->translate('Reset password');
        $this->template->form = $this['resetPasswordForm'];

        $this->template->setFile(__DIR__ . '/templates/Sign/reset.latte');
    }

    public function renderVerify(): void
    {
        $this->template->title = $this->translator->translate('Password reset verification');
        $this->template->form = $this['verifyFormReset'];
        $this->template->mode = 'reset_verification';

        $this->template->setFile(__DIR__ . '/../../RegisterModule/Presenters/templates/Register/verify.latte');
    }

    protected function createComponentVerifyFormLogin(): Form
    {
        return $this->verifyForm->create('login');
    }

    protected function createComponentVerifyFormReset(): Form
    {
        return $this->verifyForm->create('reset_verification');
    }

    protected function createComponentResetPasswordForm(): Form
    {
        return $this->resetPasswordForm->create();
    }

    public function renderNew(string $email): void
    {
        $this->template->title = $this->translator->translate('Create new password');
        $this->template->email = $email;

        /** @var Form $form */
        $form = $this['newPasswordForm'];

        /** @var HiddenField $emailControl */
        $emailControl = $form['email'];
        $emailControl->setDefaultValue($email);

        $this->template->form = $form;
        $this->template->setFile(__DIR__ . '/templates/Sign/new.latte');
    }

    protected function createComponentNewPasswordForm(): Form
    {
        return $this->newPasswordForm->create();
    }
}