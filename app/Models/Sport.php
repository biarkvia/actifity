<?php

namespace App\Models;

use App\Modules\BaseModule\Models\BaseEntity;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'sport')]
class Sport extends BaseEntity
{
    #[ORM\Column(type: 'string', length: 100, unique: true)]
    private string $name;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $minAge = null;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $maxAge = null;

    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    private ?string $difficultyLevel = null;

    #[ORM\Column(type: 'boolean')]
    private bool $isTeamSport = false;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $equipment = null;

    public const DIFFICULTY_BEGINNER = 'beginner';
    public const DIFFICULTY_INTERMEDIATE = 'intermediate';
    public const DIFFICULTY_ADVANCED = 'advanced';

    public const DIFFICULTY_LEVELS = [
        self::DIFFICULTY_BEGINNER => 'Beginner',
        self::DIFFICULTY_INTERMEDIATE => 'Intermediate',
        self::DIFFICULTY_ADVANCED => 'Advanced',
    ];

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
     * @return int|null
     */
    public function getMinAge(): ?int
    {
        return $this->minAge;
    }

    /**
     * @param int|null $minAge
     */
    public function setMinAge(?int $minAge): void
    {
        $this->minAge = $minAge;
    }

    /**
     * @return int|null
     */
    public function getMaxAge(): ?int
    {
        return $this->maxAge;
    }

    /**
     * @param int|null $maxAge
     */
    public function setMaxAge(?int $maxAge): void
    {
        $this->maxAge = $maxAge;
    }

    /**
     * @return string|null
     */
    public function getDifficultyLevel(): ?string
    {
        return $this->difficultyLevel;
    }

    /**
     * @param string|null $difficultyLevel
     * @throws \InvalidArgumentException
     */
    public function setDifficultyLevel(?string $difficultyLevel): void
    {
        if ($difficultyLevel !== null && !array_key_exists($difficultyLevel, self::DIFFICULTY_LEVELS)) {
            throw new \InvalidArgumentException('Invalid difficulty level');
        }
        $this->difficultyLevel = $difficultyLevel;
    }

    /**
     * @return bool
     */
    public function isTeamSport(): bool
    {
        return $this->isTeamSport;
    }

    /**
     * @param bool $isTeamSport
     */
    public function setIsTeamSport(bool $isTeamSport): void
    {
        $this->isTeamSport = $isTeamSport;
    }

    /**
     * @return string|null
     */
    public function getEquipment(): ?string
    {
        return $this->equipment;
    }

    /**
     * @param string|null $equipment
     */
    public function setEquipment(?string $equipment): void
    {
        $this->equipment = $equipment;
    }
}