<?php

namespace App\Modules\BaseModule\Presenters;

use Nette;
use Nette\Assets\ViteMapper;
use Nette\Bridges\ApplicationLatte\Template;
use Nette\DI\Attributes\Inject;
use Nette\Localization\Translator;

/**
 * @property Template $template
 */
abstract class BasePresenter extends Nette\Application\UI\Presenter
{
    #[Inject]
    public Translator $translator;

    public string $lang;

    protected ?ViteMapper $viteMapper = null;

    public function injectViteMapper(?ViteMapper $viteMapper = null): void
    {
        $this->viteMapper = $viteMapper;
    }

    protected function beforeRender(): void
    {
        parent::beforeRender();
        if ($this->viteMapper !== null) {
            $this->template->viteMapper = $this->viteMapper;
        }
    }

    public function formatLayoutTemplateFiles(): array
    {
        $files = [__DIR__ . '/@layout.latte'];

        return array_merge($files, parent::formatLayoutTemplateFiles());
    }

    protected function startup(): void
    {
        parent::startup();

        $this->getSession()->start();

        $session = $this->getSession()->getSection('lang');
        $this->lang = $session->lang ?? 'cs';

        if (method_exists($this->translator, 'setLocale')) {
            $this->translator->setLocale($this->lang);
        }

        $this->template->lang = $this->lang;
        $this->template->setTranslator($this->translator);

        if ($this->getUser()->isLoggedIn() && !$this->getHttpRequest()->getCookie((string) session_name())) {
            $this->getUser()->logout(true);
            $this->flashMessage('Session expired, please log in again', 'warning');

            $this->redirect(':Sign:Sign:default');
        }
    }

    public function setLanguage(string $language): void
    {
        $this->lang = $language;
    }

    public function handleChangeLang(string $lang): void
    {
        if (!in_array($lang, ['cs', 'en', 'be', 'de'], true)) {
            $lang = 'cs';
        }

        $this->getSession()->getSection('lang')->lang = $lang;
        $this->redirect('this');
    }

    public function handleLogout(): void
    {
        $this->getUser()->logout();
        $this->flashMessage($this->translator->translate('You have been logged out'), 'success');

        $this->redirect(':Home:Home:default');
    }
}
