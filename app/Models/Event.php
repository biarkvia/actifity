<?php

namespace App\Models;

use App\Modules\BaseModule\Models\BaseEntity;
use DateTimeInterface;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use RuntimeException;

#[ORM\Entity]
#[ORM\Table(name: 'event')]
class Event extends BaseEntity
{
    #[ORM\Column(type: 'string', length: 100)]
    private string $title;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'string', length: 50)]
    private string $type;

    #[ORM\Column(type: 'integer')]
    private int $capacity;

    #[ORM\ManyToOne(targetEntity: Location::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Location $location;

    #[ORM\Column(type: 'datetime')]
    private DateTimeInterface $startsAt;

    #[ORM\Column(type: 'datetime')]
    private DateTimeInterface $endsAt;

    #[ORM\ManyToOne(targetEntity: Sport::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Sport $sport;

    #[ORM\ManyToOne(targetEntity: Organization::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Organization $organization;

    /**
     * @var Collection<int, EventParticipant>
     * @phpstan-var Collection<int, EventParticipant>
     */
    #[ORM\OneToMany(targetEntity: EventParticipant::class, mappedBy: 'event', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $eventParticipants;

    /**
     * @var string[]|null
     * @phpstan-var list<string>|null
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $photos = [];

    public function __construct(Organization $organization)
    {
        $this->organization = $organization;
        $this->eventParticipants = new ArrayCollection();
    }

    /**
     * @return string
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @param string $title
     * @return void
     */
    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    /**
     * @return string|null
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }

    /**
     * @param string|null $description
     * @return void
     */
    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    /**
     * @return string
     */
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @param string $type
     * @return void
     */
    public function setType(string $type): void
    {
        $this->type = $type;
    }

    /**
     * @return int
     */
    public function getCapacity(): int
    {
        return $this->capacity;
    }

    /**
     * @param int $capacity
     * @return void
     */
    public function setCapacity(int $capacity): void
    {
        $this->capacity = $capacity;
    }

    /**
     * @return Location
     */
    public function getLocation(): Location
    {
        return $this->location;
    }

    /**
     * @param Location $location
     * @return void
     */

    public function setLocation(Location $location): void
    {
        $this->location = $location;
    }

    /**
     * @return DateTimeInterface
     */
    public function getStartsAt(): DateTimeInterface
    {
        return $this->startsAt;
    }

    /**
     * @param DateTimeInterface $startsAt
     * @return void
     */
    public function setStartsAt(DateTimeInterface $startsAt): void
    {
        $this->startsAt = $startsAt;
    }

    /**
     * @return DateTimeInterface
     */
    public function getEndsAt(): DateTimeInterface
    {
        return $this->endsAt;
    }

    /**
     * @param DateTimeInterface $endsAt
     * @return void
     */
    public function setEndsAt(DateTimeInterface $endsAt): void
    {
        $this->endsAt = $endsAt;
    }

    /**
     * @return Sport
     */
    public function getSport(): Sport
    {
        return $this->sport;
    }

    /**
     * @param Sport $sport
     * @return void
     */

    public function setSport(Sport $sport): void
    {
        $this->sport = $sport;
    }

    /**
     * @return Organization
     */
    public function getOrganization(): Organization
    {
        return $this->organization;
    }

    /**
     * @param Organization $organization
     * @return void
     */
    public function setOrganization(Organization $organization): void
    {
        $this->organization = $organization;
    }

    /**
     * @return Collection<int, User>
     */
    public function getParticipants(): Collection
    {
        return new ArrayCollection(array_map(fn(EventParticipant $ep) => $ep->getUser(), $this->eventParticipants->toArray()));
    }

    public function addParticipant(User $user): void
    {
        foreach ($this->eventParticipants as $ep) {
            if ($ep->getUser()->getId() === $user->getId()) {
                throw new RuntimeException('User already participating.');
            }
        }

        if ($this->eventParticipants->count() >= $this->capacity) {
            throw new RuntimeException('Event is full');
        }

        $this->eventParticipants->add(new EventParticipant($this, $user));
    }

    public function removeParticipant(User $user): void
    {
        foreach ($this->eventParticipants as $ep) {
            if ($ep->getUser()->getId() === $user->getId()) {
                $this->eventParticipants->removeElement($ep);
                return;
            }
        }
    }

    public function hasParticipants(): bool
    {
        return !$this->eventParticipants->isEmpty();
    }

    /**
     * @return string[]
     * @phpstan-return list<string>
     */
    public function getPhotos(): array
    {
        return $this->photos ?? [];
    }

    /**
     * @param string[]|null $photos
     * @phpstan-param list<string>|null $photos
     * @return self
     */
    public function setPhotos(?array $photos): self
    {
        $this->photos = $photos;

        return $this;
    }

    /**
     * @param string $photo
     * @return self
     */
    public function addPhoto(string $photo): self
    {
        $this->photos[] = $photo;

        return $this;
    }

    /**
     * @param string $photo
     * @return self
     */
    public function removePhoto(string $photo): self
    {
        $this->photos = array_values(
            array_filter($this->photos ?? [], fn($p) => $p !== $photo)
        );

        return $this;
    }

    /**
     * @return string
     */
    public function getOrganizationName(): string
    {
        return $this->organization->getName();
    }

    /**
     * @return string
     */
    public function getLocationName(): string
    {
        return $this->location->getName();
    }

    /**
     * @return string
     */
    public function getSportName(): string
    {
        return $this->sport->getName();
    }
}
