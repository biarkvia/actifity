<?php

namespace App\Modules\OrganizationModule\Forms;

use App\Managers\OrganizationManager;
use App\Models\Organization;
use App\Models\User;
use App\Modules\BaseModule\Presenters\BasePresenter;
use Nette\Application\UI\Form;
use Nette\Localization\Translator;
use RuntimeException;

final readonly class OrganizationForm
{
    public function __construct(private OrganizationManager $organizationManager, private Translator $translator) {}

    public function create(?int $id = null): Form
    {
        $form = new Form;
        $form->setTranslator($this->translator);

        $form->addText('name', $this->translator->translate('Name'))
            ->setRequired()
            ->setHtmlAttribute('maxlength', 150)
            ->setHtmlAttribute('placeholder', $this->translator->translate('Enter organization name'));

        $form->addTextArea('description', $this->translator->translate('Description'))
            ->setHtmlAttribute('rows', 4)
            ->setHtmlAttribute('placeholder', $this->translator->translate('Short description of your organization'));

        $form->addSubmit('save', $this->translator->translate('Save'));

        $organization = null;
        if ($id !== null) {
            $organization = $this->organizationManager->findById($id);
            if (!$organization instanceof Organization) {
                throw new RuntimeException($this->translator->translate('Organization not found'));
            }

            $form->setDefaults([
                'name' => $organization->getName(),
                'description' => $organization->getDescription(),
            ]);
        }

        $form->onSuccess[] = function (Form $form, array $values) use ($organization): void {
            /** @var BasePresenter $presenter */
            $presenter = $form->getPresenter();

            if (!$organization) {
                $organization = new Organization();

                $userId = (int) $presenter->getUser()->getId();

                /** @var User|null $user */
                $user = $this->organizationManager
                    ->getEntityManager()
                    ->getRepository(User::class)
                    ->find($userId);

                if (!$user) {
                    throw new RuntimeException($this->translator->translate('Responsible user not found'));
                }

                $organization->setResponsibleUser($user);
            }

            $organization->setName($values['name']);
            $organization->setDescription($values['description'] ?: null);

            $this->organizationManager->save($organization);

            $message = $organization->getId() ? $this->translator->translate('Organization updated successfully!') : $this->translator->translate('Organization created successfully!');

            $presenter->flashMessage($message, 'success');

            $presenter->redirect('edit', ['id' => $organization->getId()]);
        };

        return $form;
    }
}
