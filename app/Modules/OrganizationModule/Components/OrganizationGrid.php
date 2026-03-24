<?php

namespace App\Modules\AccountModule\Components;

use App\Managers\OrganizationManager;
use App\Managers\UserManager;
use App\Models\Organization;
use App\Models\User;
use Nette\Application\UI\Control;
use Nette\Localization\Translator;
use Nette\Bridges\ApplicationLatte\TemplateFactory;

final class OrganizationGrid extends Control
{
    public function __construct(private readonly OrganizationManager $organizationManager, private readonly UserManager $userManager, private readonly int $userId, private readonly Translator $translator, private readonly ?TemplateFactory $templateFactory = null,) {}

    protected function createTemplate(?string $class = null): \Nette\Application\UI\Template
    {
        $template = $this->templateFactory?->createTemplate($this);
        $template?->setTranslator($this->translator);
        return $template ?? parent::createTemplate($class);
    }

    public function render(): void
    {
        $template = $this->getTemplate();
        $template->setFile(__DIR__ . '/templates/organizationGrid.latte');

        /** @var User|null $user */
        $user = $this->userManager->findById($this->userId);
        if (!$user) {
            $template->organizations = [];
            $template->render();
            return;
        }

        $organizations = $this->organizationManager->findBy(['responsibleUser' => $user]);

        $fields = $this->organizationManager->getListFields();

        foreach ($fields as &$f) {
            if (isset($f['label'])) {
                $f['label'] = $this->translator->translate($f['label']);
            }
        }
        unset($f);

        $template->fields = $fields;
        $template->organizations = $organizations;

        $template->detailLink = fn(int $id) => $this->getPresenter()->link(':Organization:Organization:view', ['id' => $id]);
        $template->editLink = fn(int $id) => $this->getPresenter()->link(':Organization:Organization:edit', ['id' => $id]);
        $template->deleteLink = fn(int $id) => $this->link('delete!', ['id' => $id]);

        $template->render();
    }

    public function handleDelete(int $id): void
    {
        /** @var Organization|null $organization */
        $organization = $this->organizationManager->findById($id);

        if (!$organization) {
            $this->getPresenter()->flashMessage($this->translator->translate('Organization not found'), 'error');

            $this->getPresenter()->redirect('this');
        }

        if ($organization->getResponsibleUser()->getId() !== $this->userId) {
            $this->getPresenter()->flashMessage($this->translator->translate('Access denied'), 'error');

            $this->getPresenter()->redirect('this');
        }

        $this->organizationManager->delete($organization);

        $this->getPresenter()->flashMessage($this->translator->translate('Organization deleted'), 'success');

        if ($this->getPresenter()->isAjax()) {
            $this->redrawControl();
        } else {
            $this->getPresenter()->redirect(':Account:Account:default', ['tab' => 'organizations']);
        }
    }
}
