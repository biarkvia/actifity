<?php

namespace Integration;

use App\Managers\EventManager;
use App\Managers\UserManager;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class EventReservationTest extends TestCase
{
    private EventManager $eventManager;
    private UserManager $userManager;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $container = require __DIR__ . '/../integration-bootstrap.php';

        $this->eventManager = $container->getByType(EventManager::class);
        $this->userManager = $container->getByType(UserManager::class);
        $this->em = $container->getByType(EntityManagerInterface::class);
    }

    public function testEventReservationPersistsParticipant(): void
    {
        $events = $this->eventManager->findBy([], ['id' => 'ASC']);

        $this->assertNotEmpty($events, 'At least one Event must exist in DB for EventReservationTest ' . 'Create a test event via migrations/fixtures or manually');

        $event = $events[0];

        $beforeCount = $event->getParticipants()->count();

        $event->setCapacity(max($beforeCount + 1, 5));

        $email = 'reservation+' . uniqid('', true) . '@example.com';
        $user  = $this->userManager->register($email, 'secret123', 'Test', 'Reservation');

        $event->addParticipant($user);

        $this->em->persist($event);
        $this->em->flush();
        $this->em->clear();

        $reloaded = $this->eventManager->findById($event->getId());
        $this->assertNotNull($reloaded, 'Event must still exist after reservation');

        $afterCount = $reloaded->getParticipants()->count();

        $this->assertSame($beforeCount + 1, $afterCount, 'Participants count must increase by 1 after reservation');

        $found = false;
        foreach ($reloaded->getParticipants() as $participantUser) {
            if ($participantUser->getId() === $user->getId()) {
                $found = true;
                break;
            }
        }

        $this->assertTrue($found, 'Reserved user must be present among event participants');
    }
}
