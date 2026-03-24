<?php

namespace App\Modules\AccountModule\Forms;

use App\Managers\UserManager;
use App\Modules\BaseModule\Forms\BaseForm;
use Nette\Localization\Translator;

final class AccountForm extends BaseForm
{
    public function __construct(UserManager $userManager, Translator $translator)
    {
        parent::__construct($userManager, $translator);
    }
}