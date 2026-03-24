<?php

namespace App\Models;

use App\Modules\BaseModule\Models\BaseEntity;
use DateTimeInterface;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'location')]
class Location extends BaseEntity
{
    #[ORM\Column(type: 'string', length: 150)]
    private string $name;

    #[ORM\Column(type: 'boolean')]
    private bool $isIndoor;

    #[ORM\Column(type: 'string', length: 100)]
    private string $city;

    #[ORM\Column(type: 'string', length: 150)]
    private string $street;

    #[ORM\Column(type: 'string', length: 20)]
    private string $buildingNumber;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    private ?string $roomNumber = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'time', nullable: true)]
    private ?DateTimeInterface $openingTime = null;

    #[ORM\Column(type: 'time', nullable: true)]
    private ?DateTimeInterface $closingTime = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $capacity = null;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 8, nullable: true)]
    private ?float $x = null;

    #[ORM\Column(type: 'decimal', precision: 11, scale: 8, nullable: true)]
    private ?float $y = null;

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $name
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return bool
     */
    public function isIndoor(): bool
    {
        return $this->isIndoor;
    }

    /**
     * @param bool $isIndoor
     */
    public function setIsIndoor(bool $isIndoor): void
    {
        $this->isIndoor = $isIndoor;
    }

    /**
     * @return string
     */
    public function getCity(): string
    {
        return $this->city;
    }

    /**
     * @param string $city
     */
    public function setCity(string $city): void
    {
        $this->city = $city;
    }

    /**
     * @return string
     */
    public function getStreet(): string
    {
        return $this->street;
    }

    /**
     * @param string $street
     */
    public function setStreet(string $street): void
    {
        $this->street = $street;
    }

    /**
     * @return string
     */
    public function getBuildingNumber(): string
    {
        return $this->buildingNumber;
    }

    /**
     * @param string $buildingNumber
     */
    public function setBuildingNumber(string $buildingNumber): void
    {
        $this->buildingNumber = $buildingNumber;
    }

    /**
     * @return string|null
     */
    public function getRoomNumber(): ?string
    {
        return $this->roomNumber;
    }

    /**
     * @param string|null $roomNumber
     */
    public function setRoomNumber(?string $roomNumber): void
    {
        $this->roomNumber = $roomNumber;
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
     */
    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getOpeningTime(): ?DateTimeInterface
    {
        return $this->openingTime;
    }

    /**
     * @param DateTimeInterface|null $openingTime
     */
    public function setOpeningTime(?DateTimeInterface $openingTime): void
    {
        $this->openingTime = $openingTime;
    }

    /**
     * @return DateTimeInterface|null
     */
    public function getClosingTime(): ?DateTimeInterface
    {
        return $this->closingTime;
    }

    /**
     * @param DateTimeInterface|null $closingTime
     */
    public function setClosingTime(?DateTimeInterface $closingTime): void
    {
        $this->closingTime = $closingTime;
    }

    /**
     * @return int|null
     */
    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    /**
     * @param int|null $capacity
     */
    public function setCapacity(?int $capacity): void
    {
        $this->capacity = $capacity;
    }

    /**
     * @return float|null
     */
    public function getX(): ?float
    {
        return $this->x;
    }

    /**
     * @param float|null $x
     */
    public function setX(?float $x): void
    {
        $this->x = $x;
    }

    /**
     * @return float|null
     */
    public function getY(): ?float
    {
        return $this->y;
    }

    /**
     * @param float|null $y
     */
    public function setY(?float $y): void
    {
        $this->y = $y;
    }
}