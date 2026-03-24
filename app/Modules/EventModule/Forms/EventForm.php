<?php

namespace App\Modules\EventModule\Forms;

use App\Managers\EventManager;
use App\Managers\UserManager;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Location;
use App\Models\Organization;
use App\Models\Sport;
use App\Models\User;
use App\Modules\BaseModule\Presenters\BasePresenter;
use Exception;
use Nette\Application\UI\Form;
use Nette\Http\FileUpload;
use Nette\Localization\Translator;
use Nette\Utils\DateTime;
use RuntimeException;
use Throwable;

final readonly class EventForm
{
    public function __construct(private EventManager $eventManager, private Translator $translator, private UserManager $userManager,) {}

    public function create(?int $id = null, ?int $userId = null): Form
    {
        $form = new Form;
        $form->setTranslator($this->translator);

        $form->addProtection($this->translator->translate('Security token expired. Please submit again'));

        $form->addText('title', 'Name')
            ->setRequired()
            ->setHtmlAttribute('maxlength', 100)
            ->setHtmlAttribute('placeholder', $this->translator->translate('Enter event title'));

        $form->addTextArea('description', 'Description')
            ->setHtmlAttribute('rows', 4)
            ->setHtmlAttribute('placeholder', $this->translator->translate('Short description of the event'));

        if ($userId === null) {
            throw new RuntimeException($this->translator->translate('User ID required for EventForm'));
        }

        $organizations = $this->userManager->getUserOrganizations($userId);

        $orgOptions = [];
        foreach ($organizations as $org) {
            $orgOptions[$org->getId()] = $org->getName();
        }

        $form->addSelect('organization', 'Organization')
            ->setItems($orgOptions)
            ->setPrompt($this->translator->translate('Select'))
            ->setRequired()
            ->setHtmlAttribute('class', 'custom-select');

        $form->addText('type', 'Type')
            ->setHtmlAttribute('list', 'event-types')
            ->setHtmlAttribute('placeholder', $this->translator->translate('Type or select existing'))
            ->setHtmlAttribute('data-types', json_encode($this->eventManager->getEventTypes()))
            ->setRequired();

        $form->addInteger('capacity', 'Capacity')
            ->setRequired()
            ->addRule($form::Min, $this->translator->translate('Capacity must be at least 1'), 1)
            ->setHtmlAttribute('min', 1);

        $form->addText('location', 'Location')
            ->setHtmlAttribute('list', 'event-locations')
            ->setHtmlAttribute('placeholder', $this->translator->translate('Location or select existing'))
            ->setHtmlAttribute('data-locations', json_encode($this->eventManager->getLocationNames()))
            ->setRequired();

        $form->addText('sport', 'Sport')
            ->setHtmlAttribute('list', 'event-sports')
            ->setHtmlAttribute('placeholder', $this->translator->translate('Sport or select existing'))
            ->setHtmlAttribute('data-sports', json_encode($this->eventManager->getSportNames()))
            ->setRequired();

        $form->addText('startsAt', 'Starts at')
            ->setHtmlType('datetime-local')
            ->setRequired();

        $form->addText('endsAt', 'Ends at')
            ->setHtmlType('datetime-local')
            ->setRequired();

        $form->addUpload('photos', 'Event photo(s)')
            ->setHtmlAttribute('multiple', true)
            ->addRule($form::MaxFileSize, 'File must be smaller than 2 MB', 2 * 1024 * 1024)
            ->setNullable();

        $form->addSubmit('save', $this->translator->translate('Save'));

        $event = $id ? $this->eventManager->findById($id) : null;
        if ($id !== null && !$event) {
            throw new RuntimeException($this->translator->translate('Event not found'));
        }

        if ($event) {
            $form->setDefaults([
                'title' => $event->getTitle(),
                'description' => $event->getDescription(),
                'organization' => $event->getOrganization()->getId(),
                'type' => $event->getType(),
                'capacity' => $event->getCapacity(),
                'location' => $event->getLocation()->getName(),
                'sport' => $event->getSport()->getName(),
                'startsAt' => $event->getStartsAt()->format('Y-m-d\TH:i'),
                'endsAt' => $event->getEndsAt()->format('Y-m-d\TH:i'),
            ]);
        }

        $form->onSuccess[] = fn(Form $form, array $values) => $this->formSucceeded($form, $values, $event);

        return $form;
    }

    /**
     * @param array<string, mixed> $values
     * @throws Exception
     */
    private function formSucceeded(Form $form, array $values, ?Event $event): void
    {
        /** @var BasePresenter $presenter */
        $presenter = $form->getPresenter();

        $userId = $presenter->getUser()->getId();
        if ($userId === null) {
            throw new RuntimeException('User not logged in.');
        }

        $em = $this->eventManager->getEntityManager();
        $isNew = !$event;

        if ($isNew) {
            $org = $this->userManager->getUserOrganization((int) $userId);
            $event = new Event($org);
        }

        $event->setTitle(trim($values['title']));
        $event->setDescription($values['description'] ?: null);

        $organizationId = (int) $values['organization'];
        $organization = $this->eventManager->getEntityManager()
            ->getRepository(Organization::class)
            ->find($organizationId);

        if (!$organization || $organization->getResponsibleUser()->getId() !== $userId) {
            throw new RuntimeException($this->translator->translate('Organization not found for this user'));
        }

        $event->setOrganization($organization);

        $event->setType(trim($values['type']));
        $event->setCapacity((int) $values['capacity']);
        $event->setStartsAt(new DateTime($values['startsAt']));
        $event->setEndsAt(new DateTime($values['endsAt']));

        $sportName = trim($values['sport']);
        $sportRepo = $em->getRepository(Sport::class);
        $sport = $sportRepo->findOneBy(['name' => $sportName]) ?? new Sport();
        $sport->setName($sportName);
        $em->persist($sport);
        $event->setSport($sport);

        $locationName = trim($values['location']);
        $locationRepo = $em->getRepository(Location::class);
        $location = $locationRepo->findOneBy(['name' => $locationName]) ?? new Location();
        $location->setName($locationName);
        if (!$em->contains($location)) {
            $location->setIsIndoor(false);
            $location->setCity('Unknown');
            $location->setStreet('N/A');
            $location->setBuildingNumber('N/A');
        }

        $em->persist($location);
        $event->setLocation($location);

        /** @var FileUpload[] $uploads */
        $uploads = is_array($values['photos']) ? $values['photos'] : [$values['photos']];
        $photos = [];

        foreach ($uploads as $upload) {
            if ($upload->isOk() && str_starts_with((string) $upload->getContentType(), 'image/')) {
                try {
                    $dir = $_SERVER['DOCUMENT_ROOT'] . '/uploads/events/';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0777, true);
                    }

                    $filename = sprintf(
                        'event_%s.%s',
                        uniqid(),
                        pathinfo($upload->getSanitizedName(), PATHINFO_EXTENSION)
                    );

                    $upload->move($dir . $filename);
                    $photos[] = '/uploads/events/' . $filename;
                } catch (Throwable $e) {
                    $presenter->flashMessage($this->translator->translate('Failed to upload image: ') . $e->getMessage(), 'error');
                }
            }
        }

        if ($photos !== []) {
            $event->setPhotos($photos);
        }

        $this->eventManager->save($event);

        if ($isNew) {
            $user = $em->getRepository(User::class)->find($userId);

            if (!$user) {
                throw new RuntimeException('User not found');
            }

            $participant = new EventParticipant($event, $user);
            $em->persist($participant);
            $em->flush();
        }

        $presenter->flashMessage($this->translator->translate($isNew ? 'Event created successfully!' : 'Event updated successfully!'), 'success');

        $presenter->redirect('edit', ['id' => $event->getId()]);
    }
}