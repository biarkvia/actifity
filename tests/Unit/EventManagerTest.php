<?php

namespace Unit;

use App\Models\Event;
use App\Models\Location;
use App\Models\Organization;
use App\Models\Sport;
use App\Models\User;
use Nette\Utils\DateTime;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EventManagerTest extends TestCase
{
    private function createEvent(int $capacity = 10): Event
    {
        $organization = $this->createMock(Organization::class);
        $sport = $this->createMock(Sport::class);
        $location = $this->createMock(Location::class);

        $event = new Event($organization);
        $event->setTitle('Test event');
        $event->setDescription('Test description');
        $event->setType('training');
        $event->setCapacity($capacity);
        $event->setStartsAt(new DateTime('+1 day'));
        $event->setEndsAt(new DateTime('+1 day +1 hour'));
        $event->setSport($sport);
        $event->setLocation($location);

        return $event;
    }

    private function createUser(int $id): User
    {
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn($id);

        return $user;
    }

    /**
     * 1. testAddParticipantSuccess()
     *
     * event has capacity 10,
     * user is added,
     * participants count increases.
     */
    public function testAddParticipantSuccess(): void
    {
        $event = $this->createEvent(10);
        $user = $this->createUser(1);

        $this->assertCount(0, $event->getParticipants(), 'Event should have no participants initially');

        $event->addParticipant($user);

        $this->assertCount(1, $event->getParticipants(), 'Event should have exactly one participant after adding');
    }

    /**
     * 2. testAddParticipantWhenFull()
     *
     * capacity = 1,
     * user #1 already inside,
     * user #2 must throw exception.
     */
    public function testAddParticipantWhenFull(): void
    {
        $event = $this->createEvent(1);

        $user1 = $this->createUser(1);
        $user2 = $this->createUser(2);

        $event->addParticipant($user1);
        $this->assertCount(1, $event->getParticipants(), 'Event should be full after first participant');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Event is full');

        $event->addParticipant($user2);
    }

    /**
     * 3. testAddParticipantDuplicate()
     *
     * same user tries to join twice → must fail.
     */
    public function testAddParticipantDuplicate(): void
    {
        $event = $this->createEvent(10);

        $user = $this->createUser(1);

        $event->addParticipant($user);
        $this->assertCount(1, $event->getParticipants(), 'Event should have one participant after first add');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('User already participating');

        $event->addParticipant($user);
    }

    /**
     * 4. testRemoveParticipant()
     *
     * event has participants,
     * remove user,
     * count decreases.
     */
    public function testRemoveParticipant(): void
    {
        $event = $this->createEvent(10);
        $user = $this->createUser(1);

        $event->addParticipant($user);
        $this->assertCount(1, $event->getParticipants(), 'Event should have one participant before removal');

        $event->removeParticipant($user);

        $this->assertCount(0, $event->getParticipants(), 'Event should have no participants after removal');
    }
}
