<?php

namespace Integration;

use App\Managers\UserManager;
use App\Modules\RegisterModule\Presenters\RegisterPresenter;
use Nette\Application\AbortException;
use Nette\Application\IPresenterFactory;
use Nette\DI\Container;
use Nette\Http\Session;
use Nette\Application\UI\Form;
use PHPUnit\Framework\TestCase;
use Random\RandomException;
use stdClass;

final class RegisterVerificationTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        $this->container = require __DIR__ . '/../integration-bootstrap.php';

        /** @var Session $session */
        $session = $this->container->getByType(Session::class);
        $session->start();
        $session->destroy();

        /** @var UserManager $userManager */
        $userManager = $this->container->getByType(UserManager::class);

        $existing = $userManager->findByEmail('test@example.com');
        if ($existing !== null) {
            $userManager->delete($existing);
        }
    }

    /**
     * @throws RandomException
     */
    public function testRegisterAndVerifyEmail(): void
    {
        /** @var Session $session */
        $session = $this->container->getByType(Session::class);
        $registration = $session->getSection('registration');

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expires = time() + 600;

        $registration->data = [
            'email' => 'test@example.com',
            'password' => 'secret123',
            'firstName' => 'Slava',
            'lastName' => 'Test',
            'phone' => '777',
            'isOrganizer' => false,
        ];
        $registration->code    = $code;
        $registration->expires = $expires;

        $this->assertNotEmpty($registration->code, 'Verification code must be generated.');
        $this->assertGreaterThan(time(), $registration->expires, 'Expiration must be in the future.');

        /** @var IPresenterFactory $presenterFactory */
        $presenterFactory = $this->container->getByType(IPresenterFactory::class);

        /** @var RegisterPresenter $presenter */
        $presenter = $presenterFactory->createPresenter('Register:Register');
        $presenter->autoCanonicalize = false;

        /** @var Form $form */
        $form = $presenter->getComponent('verifyForm');

        $values = new stdClass();
        $values->code = $code;

        foreach ($form->onSuccess as $callback) {
            try {
                $callback($form, $values);
            } catch (AbortException) {
            }
        }

        /** @var UserManager $userManager */
        $userManager = $this->container->getByType(UserManager::class);

        $user = $userManager->findByEmail('test@example.com');

        $this->assertNotNull($user, 'User must exist after verification process');
        $this->assertSame('Slava', $user->getFirstName());
        $this->assertSame('Test', $user->getLastName());
    }
}
