<?php

namespace App\Modules\OrganizationModule\Presenters;

use App\Modules\BaseModule\Presenters\BasePresenter;
use App\Modules\OrganizationModule\Forms\OrganizationForm;
use Nette\Application\UI\Form;

final class OrganizationPresenter extends BasePresenter
{
    public function __construct(private readonly OrganizationForm $organizationForm) {
        parent::__construct();
    }

    public function renderDefault(): void
    {
        $this->template->title = $this->translator->translate('Organizations');
    }

    public function renderCreate(): void
    {
        $this->template->title = $this->translator->translate('Creating new organization');
        $this->template->form = $this['organizationForm'];
        $this->template->isEdit = false;
    }

    public function renderEdit(int $id): void
    {
        $this->template->title = $this->translator->translate('Edit organization');
        $this->template->form = $this['organizationForm'];
        $this->template->isEdit = true;
    }

    protected function createComponentOrganizationForm(): Form
    {
        return $this->organizationForm->create($this->getParameter('id'));
    }
}
