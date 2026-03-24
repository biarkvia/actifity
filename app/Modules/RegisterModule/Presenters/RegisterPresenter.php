<?php

namespace App\Modules\RegisterModule\Presenters;

use App\Modules\BaseModule\Presenters\BasePresenter;
use App\Modules\RegisterModule\Forms\RegisterForm;
use App\Modules\RegisterModule\Forms\VerifyForm;
use Nette\Application\UI\Form;

final class RegisterPresenter extends BasePresenter
{
    public function __construct(private readonly RegisterForm $registerForm, private readonly VerifyForm $verifyForm)
    {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $this->template->title = $this->translator->translate('Register');
        $this->template->form = $this['registerForm'];
    }

    public function renderVerify(): void
    {
        $this->template->title = $this->translator->translate('Email verification');
        $this->template->form = $this['verifyForm'];
        $this->template->mode = 'register';
    }

    protected function createComponentVerifyForm(): Form
    {
        return $this->verifyForm->create('register');
    }

    protected function createComponentRegisterForm(): Form
    {
        return $this->registerForm->create();
    }
}