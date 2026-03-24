<?php

namespace App\Modules\BaseModule\Forms;

use App\Modules\BaseModule\Managers\BaseManager;
use Nette\Application\UI\Form;
use Nette\Forms\Controls\UploadControl;
use Nette\Forms\Form as FormAlias;
use Nette\Http\FileUpload;
use Nette\Localization\Translator;
use RuntimeException;

abstract class BaseForm
{
    public function __construct(protected BaseManager $manager, protected Translator $translator) {}

    /**
     * @param int $id
     * @param bool $readonly
     * @return Form
     */
    public function create(int $id, bool $readonly = false): Form
    {
        $entity = $this->manager->findById((int) $id);
        if ($entity === null) {
            throw new RuntimeException('Entity not found');
        }

        $fields = $this->manager->getEditFields();

        $form = new Form;

        $form->setTranslator($this->translator);

        if (!$readonly) {
            $form->addProtection($this->translator->translate('Security token expired. Please submit again'));
        }

        foreach ($fields as $name => $options) {
            $type = $options['type'];
            $label = $type === 'hidden' ? null : ($options['label'] ?? ucfirst($name));
            $label = $label ? $this->translator->translate($label) : null;

            $getter = $options['getter'] ?? null;

            if (!$getter || !method_exists($entity, $getter)) {
                throw new RuntimeException("Getter not found on entity");
            }

            $value = $entity->$getter();

            $field = match ($type) {
                'textarea' => $form->addTextArea($name, $label),
                'password' => $form->addPassword($name, $label),
                'email' => $form->addEmail($name, $label),
                'checkbox' => $form->addCheckbox($name, $label),
                'select' => $form->addSelect($name, $label, $options['items'] ?? []),
                'hidden' => $form->addHidden($name),
                'upload' => $form->addUpload($name, $label)
                    ->addRule(FormAlias::Image, $this->translator->translate('Only JPEG, PNG or GIF images are allowed'))
                    ->addRule(FormAlias::MaxFileSize, $this->translator->translate('Max file size is 2 MB'), 2 * 1024 * 1024)
                    ->addRule(
                        function (UploadControl $control): bool {
                            $file = $control->getValue();
                            if (!$file instanceof FileUpload || !$file->isOk()) {
                                return true;
                            }

                            $size = $file->getImageSize();
                            if ($size === null) {
                                return false;
                            }

                            [$width, $height] = $size;

                            return $width <= 800 && $height <= 800;
                        },
                        $this->translator->translate('The image must be at most eight hundred by eight hundred pixels')
                    ),
                default => $form->addText($name, $label)
            };

            if (isset($options['attributes'])) {
                foreach ($options['attributes'] as $attr => $val) {
                    $field->setHtmlAttribute($attr, $val);
                }
            }

            if ($type !== 'checkbox' && $type !== 'upload') {
                $field->setDefaultValue($value);
            }

            if (!empty($options['required'])) {
                $field->setRequired();
            }
        }

        $form->addSubmit('save', $this->translator->translate('Save'));

        $form->onSuccess[] = function (Form $form, array $values) use ($entity, $fields): void {
            $this->formSucceeded($form, $values, $entity, $fields);
        };

        return $form;
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, array<string, mixed>> $fields
     */
    protected function formSucceeded(Form $form, array $values, object $entity, array $fields): void
    {
        foreach ($values as $name => $value) {
            $setter = $fields[$name]['setter'] ?? null;
            $type = $fields[$name]['type'] ?? null;

            if ($name === 'email' && method_exists($entity, 'getEmail') && $value !== $entity->getEmail()) {
                $presenter = $form->getPresenter();
                if ($presenter && method_exists($presenter, 'handleChangeEmailRequest')) {
                    $presenter->handleChangeEmailRequest($value);
                    return;
                }
            }

            if ($type === 'upload') {
                if ($value instanceof FileUpload && $value->isOk()) {
                    $ext = pathinfo($value->getSanitizedName(), PATHINFO_EXTENSION) ?: 'jpg';
                    $fileName = uniqid('user_') . '.' . $ext;
                    $target = __DIR__ . '/../../../../www/uploads/users/' . $fileName;
                    $value->move($target);
                    $value = '/uploads/users/' . $fileName;

                    if ($setter && method_exists($entity, $setter)) {
                        $entity->$setter($value);
                    }
                }

                continue;
            }

            if ($setter && method_exists($entity, $setter)) {
                $entity->$setter($value);
            }
        }

        $this->manager->save($entity);
        $presenter = $form->getPresenter();
        if ($presenter !== null) {
            $presenter->flashMessage($this->translator->translate('Changes saved'), 'success');
            $presenter->redirect('this');
        }
    }
}