<?php

namespace App\Models;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity]
#[ORM\Table(name: 'organization')]
class Organization extends \App\Modules\BaseModule\Models\BaseEntity
{
    #[ORM\Column(type: 'string', length: 150)]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'organizations')]
    #[ORM\JoinColumn(name: 'responsible_user_id', referencedColumnName: 'id', nullable: false, onDelete: 'RESTRICT')]
    private User $responsibleUser;

    /**
     * @var Collection<int, Event>
     */
    #[ORM\OneToMany(targetEntity: Event::class, mappedBy: 'organization', cascade: ['remove'])]
    private Collection $events;

    public function __construct()
    {
        $this->events = new ArrayCollection();
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $name
     * @return void
     */
    public function setName(string $name): void
    {
        $this->name = $name;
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
     * @return User
     */
    public function getResponsibleUser(): User
    {
        return $this->responsibleUser;
    }

    /**
     * @param User $responsibleUser
     * @return void
     */
    public function setResponsibleUser(User $responsibleUser): void
    {
        if (!$responsibleUser->isOrganizer()) {
            throw new InvalidArgumentException('Responsible user must have organizer role');
        }
        $this->responsibleUser = $responsibleUser;
    }

    /**
     * @return string
     */
    public function getResponsibleUserName(): string
    {
        return $this->responsibleUser->getFullName();
    }

    public function getEventNames(): string
    {
        if ($this->events->isEmpty()) {
            return '-';
        }

        $names = [];
        foreach ($this->events as $event) {
            $names[] = $event->getTitle();
        }

        return $names ? implode(', ', $names) : '-';
    }

    /**
     * @return Collection<int, Event>
     */
    public function getEvents(): Collection
    {
        return $this->events;
    }
}
