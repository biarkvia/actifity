<?php

namespace Unit;

use App\Exceptions\DuplicateNameException;
use App\Managers\UserManager;
use App\Models\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use Nette\Security\Passwords;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Doctrine\ORM\EntityRepository;

final class UserManagerTest extends TestCase
{
    /**
     * @var EntityManagerInterface&MockObject
     */
    private EntityManagerInterface $em;

    private Passwords $passwords;

    private UserManager $userManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->passwords = new Passwords();
        $this->userManager = new UserManager($this->em, $this->passwords);
    }

    public function testCreateUserWithUniqueEmail(): void
    {
        $email = 'unique@example.com';

        $repo = $this->getMockBuilder(EntityRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['findOneBy'])
            ->getMock();

        $repo->method('findOneBy')->willReturn(null);

        $this->em
            ->method('getRepository')
            ->with(User::class)
            ->willReturn($repo);

        $this->em
            ->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(User::class));

        $this->em
            ->expects($this->once())
            ->method('flush');

        $user = $this->userManager->register(
            $email,
            'StrongPass123!',
            'John',
            'Doe',
            '+420111222333'
        );

        $this->assertSame($email, $user->getEmail());
        $this->assertSame('John', $user->getFirstName());
        $this->assertSame('Doe', $user->getLastName());
        $this->assertSame(User::ROLE_PARTICIPANT, $user->getRole());
        $this->assertSame('+420111222333', $user->getPhone());
        $this->assertNotSame('StrongPass123!', $user->getPasswordHash());
    }

    public function testCreateUserWithExistingEmailFails(): void
    {
        $email = 'dup@example.com';

        $existing = new User();
        $existing->setEmail($email)->setFirstName('Existing')->setLastName('User');

        $repo = $this->getMockBuilder(EntityRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['findOneBy'])
            ->getMock();

        $repo->method('findOneBy')->willReturn($existing);

        $this->em->method('getRepository')
            ->with(User::class)
            ->willReturn($repo);

        $this->em->expects($this->never())->method('persist');
        $this->em->expects($this->never())->method('flush');

        $this->expectException(DuplicateNameException::class);

        $this->userManager->register($email, 'Whatever123', 'John', 'Doe');
    }

    public function testPasswordIsHashed(): void
    {
        $email = 'hash@example.com';
        $plainPassword = 'MyStrongPassword!';

        $repo = $this->getMockBuilder(EntityRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['findOneBy'])
            ->getMock();

        $repo->method('findOneBy')->willReturn(null);

        $this->em->method('getRepository')
            ->with(User::class)
            ->willReturn($repo);

        $this->em->method('persist');
        $this->em->method('flush');

        $user = $this->userManager->register($email, $plainPassword, 'Hash', 'Tester');

        $hash = $user->getPasswordHash();

        $this->assertNotSame($plainPassword, $hash);

        $this->assertMatchesRegularExpression('/^\$(argon2id|2y)\$/', $hash);
    }

    public function testVerifyPassword(): void
    {
        $email = 'verify@example.com';
        $plainPassword = 'Secret123!';

        $repo = $this->getMockBuilder(EntityRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['findOneBy'])
            ->getMock();

        $repo->method('findOneBy')->willReturn(null);

        $this->em->method('getRepository')
            ->with(User::class)
            ->willReturn($repo);

        $this->em->method('persist');
        $this->em->method('flush');

        $user = $this->userManager->register($email, $plainPassword, 'Ver', 'User');

        $hash = $user->getPasswordHash();

        $this->assertTrue($this->passwords->verify($plainPassword, $hash), 'Correct password must verify successfully');

        $this->assertFalse($this->passwords->verify('WrongPassword', $hash), 'Wrong password must not verify');
    }
}
