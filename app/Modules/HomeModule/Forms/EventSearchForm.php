<?php

namespace App\Modules\HomeModule\Forms;

use App\Managers\EventManager;
use DateTime;
use Exception;
use Nette\Application\UI\Form;
use Nette\Localization\Translator;
use Nette\Application\UI\Presenter;
use stdClass;

final readonly class EventSearchForm
{
    public function __construct(private Translator $translator) {}

    /**
     * @param array<int|string, string> $sports
     * @param array<int|string, string> $locations
     */
    public function create(array $sports, array $locations): Form
    {
        $form = new Form();

        $form->addText('query', '')
            ->setHtmlAttribute('placeholder', $this->translator->translate('What are you looking for?'));

        $form->addMultiSelect('sport', $this->translator->translate('Type of sport:'), $sports)
            ->setHtmlAttribute('hidden', true)
            ->setRequired(false);

        $form->addMultiSelect('location', $this->translator->translate('City or location:'), $locations)
            ->setHtmlAttribute('hidden', true)
            ->setRequired(false);

        $form->addText('organization', $this->translator->translate('Organization:'))
            ->setHtmlAttribute('placeholder', $this->translator->translate('Enter'));

        $form->addInteger('capacityMin', $this->translator->translate('Capacity from:'))
            ->setHtmlAttribute('placeholder', $this->translator->translate('Min'))
            ->setHtmlAttribute('min', 0);

        $form->addInteger('capacityMax', $this->translator->translate('Capacity to:'))
            ->setHtmlAttribute('placeholder', $this->translator->translate('Max'))
            ->setHtmlAttribute('min', 0);

        $form->addText('dateFrom', $this->translator->translate('Date from:'))
            ->setHtmlType('datetime-local');

        $form->addText('dateTo', $this->translator->translate('Date to:'))
            ->setHtmlType('datetime-local');

        $form->addSubmit('search', $this->translator->translate('Search'))
            ->setHtmlAttribute('class', 'btn btn-primary');

        $form->onSuccess[] = function (Form $form, $values): void {
            $this->formSucceeded($form, $values);
        };

        return $form;
    }

    /**
     * @throws Exception
     */
    public function formSucceeded(Form $form, stdClass $values): void
    {
        $fromObj = $values->dateFrom ? new DateTime($values->dateFrom) : null;
        $toObj = $values->dateTo ? new DateTime($values->dateTo) : null;

        $sports = is_array($values->sport) ? $values->sport : ($values->sport ? [$values->sport] : []);
        $locations = is_array($values->location) ? $values->location : ($values->location ? [$values->location] : []);

        $form->getPresenter()?->redirect(':Reservation:Reservation:default', [
            'query' => $values->query ?: null,
            'sport' => $sports ?: null,
            'location' => $locations ?: null,
            'organization' => $values->organization ?: null,
            'capacityMin' => $values->capacityMin ?: null,
            'capacityMax' => $values->capacityMax ?: null,
            'dateFrom' => $fromObj?->format('Y-m-d\TH:i') ?: null,
            'dateTo' => $toObj?->format('Y-m-d\TH:i') ?: null,
        ]);
    }
}
