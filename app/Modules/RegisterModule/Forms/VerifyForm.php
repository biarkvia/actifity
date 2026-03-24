<?php

namespace App\Modules\RegisterModule\Forms;

use App\Managers\UserManager;
use Nette\Application\AbortException;
use Nette\Application\UI\Form;
use Nette\Forms\Form as FormAlias;
use Nette\Localization\Translator;
use Nette\Security\AuthenticationException;
use Nette\Security\User;
use stdClass;
use Throwable;
use App\Models\User as CustomUser;

final readonly class VerifyForm
{
    public function __construct(private Translator $translator, private UserManager $userManager, private User $user) {}

    public function create(string $mode): Form
    {
        $form = new Form;

        $form->setTranslator($this->translator);

        $form->addProtection($this->translator->translate('Security token expired. Please submit again'));

        $form->addText('code', $this->translator->translate('Verification code'))
            ->setRequired($this->translator->translate('Please enter the verification code sent to your email'))
            ->addRule(FormAlias::Pattern, $this->translator->translate('Code must be 6 digits'), '^[0-9]{6}$');

        $form->addSubmit('verify', $this->translator->translate('Verify'));

        $form->onSuccess[] = function (Form $form, stdClass $values) use ($mode) {
            $this->formSucceeded($form, $values, $mode);
        };

        return $form;
    }

    /**
     * @throws AuthenticationException
     */
    private function formSucceeded(Form $form, stdClass $values, string $mode): void
    {
        $presenter = $form->getPresenter();
        if ($presenter === null) return;

        $session = match ($mode) {
            'register' => $presenter->getSession()->getSection('registration'),
            'reset_verification' => $presenter->getSession()->getSection('reset_verification'),
            'change_email' => $presenter->getSession()->getSection('change_email'),
            'delete_account' => $presenter->getSession()->getSection('delete_account'),
            default => $presenter->getSession()->getSection('verification'),
        };

        $now = time();

        if (($session->attempts ?? 0) >= 5 && ($session->blockedUntil ?? 0) > $now) {
            $presenter->flashMessage($this->translator->translate('Too many attempts. Try again later'), 'error');

            $presenter->redirect(':Sign:Sign:default');
        }

        if ($values->code != ($session->code ?? null) || ($session->expires ?? 0) < $now) {
            $session->attempts = ($session->attempts ?? 0) + 1;

            if ($session->attempts >= 5) {
                $session->blockedUntil = $now + 20 * 60;
                $presenter->flashMessage($this->translator->translate('You are temporarily blocked for 20 minutes'), 'error');
            } else {
                $presenter->flashMessage($this->translator->translate('Invalid or expired verification code'), 'error');
            }

            $presenter->redirect('this');
        }

        if ($mode === 'register') {
            $data = $session->data ?? null;
            if (!$data) {
                $presenter->flashMessage($this->translator->translate('Verification session expired. Please register again'), 'error');

                $presenter->redirect(':Register:Register:default');
            }

            $this->userManager->register(
                $data['email'],
                $data['password'],
                $data['firstName'],
                $data['lastName'],
                $data['phone'] ?? null,
                $data['isOrganizer'] ? CustomUser::ROLE_ORGANIZER : CustomUser::ROLE_PARTICIPANT
            );

            $this->user->login($data['email'], $data['password']);
            unset($session->data);

            $presenter->flashMessage($this->translator->translate('Registration successful!'), 'success');

            $presenter->redirect(':Home:Home:default');
        }

        elseif ($mode === 'login') {
            if (empty($session->email) || empty($session->password)) {
                $presenter->flashMessage($this->translator->translate('Verification session expired. Please log in again'), 'error');

                $presenter->redirect(':Sign:Sign:default');
            }

            try {
                $this->user->login($session->email, $session->password);
                unset($session->email, $session->password);

                $presenter->flashMessage($this->translator->translate('Login successful!'), 'success');
                $presenter->getSession()->getSection('verification')->remove();

                $presenter->redirect(':Home:Home:default');

            } catch (AuthenticationException) {
                $presenter->flashMessage($this->translator->translate('Invalid credentials'), 'error');
                $presenter->redirect(':Sign:Sign:default');
            } catch (Throwable $e) {
                if (!$e instanceof AbortException) {
                    $presenter->flashMessage($this->translator->translate('Login failed'), 'error');
                    $presenter->redirect(':Sign:Sign:default');
                } else {
                    throw $e;
                }
            }
        }

        elseif ($mode === 'reset_verification') {
            $email = $session->email ?? null;
            if (!$email) {
                $presenter->flashMessage($this->translator->translate('Verification session expired. Please try again'), 'error');

                $presenter->redirect(':Sign:Sign:reset');
            }

            $presenter->flashMessage($this->translator->translate('Verification successful! Please enter your new password'), 'success');


            $presenter->redirect(':Sign:Sign:new', ['email' => $email]);
        }

        elseif ($mode === 'change_email') {
            $session = $presenter->getSession()->getSection('change_email');
            $userId = $session->userId ?? null;
            $newEmail = $session->newEmail ?? null;

            if (!$userId || !$newEmail) {
                $presenter->flashMessage($this->translator->translate('Verification session expired. Please try again'), 'error');

                $presenter->redirect(':Account:Account:edit');
            }

            /** @var CustomUser|null $user */
            $user = $this->userManager->findById($userId);
            if ($user) {
                $user->setEmail($newEmail);
                $this->userManager->save($user);
            }

            $presenter->flashMessage($this->translator->translate('Your email has been successfully updated!'), 'success');

            $presenter->redirect(':Account:Account:default');
        }

        elseif ($mode === 'delete_account') {
            $session = $presenter->getSession()->getSection('delete_account');
            $userId = $session->userId ?? null;

            if (!$userId) {
                $presenter->flashMessage($this->translator->translate('Verification session expired. Please try again'), 'error');

                $presenter->redirect(':Account:Account:default');
            }

            $user = $this->userManager->findById($userId);
            if ($user) {
                $this->userManager->delete($user);
            }

            $this->user->logout(true);

            $presenter->flashMessage($this->translator->translate('Your account has been permanently deleted'), 'success');

            $presenter->redirect(':Home:Home:default');
        }

        unset($session->code, $session->expires, $session->attempts, $session->blockedUntil);
    }
}
