<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Event\PostSubmitEvent;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;

class FileUploadType extends AbstractType
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $constraints = $this->buildConstraints($options);

        $builder
            ->add('file', FileType::class, [
                'label' => false,
                'required' => false,
                'error_bubbling' => true,
                'constraints' => $constraints,
            ])
            ->add('current_filename', HiddenType::class, [
                'label' => false,
                'required' => false,
            ]);

        $uploadDir = $options['upload_dir'];
        $absoluteDir = $this->projectDir . '/public/' . $uploadDir;
        $deleteOrphans = $options['delete_orphans'];

        $state = new class {
            public ?UploadedFile $pendingFile = null;
            public ?string $pendingFilename = null;
            public ?string $oldFilename = null;
        };

        $builder->addModelTransformer(new CallbackTransformer(
            static fn (?string $filename): array => [
                'file' => null,
                'current_filename' => $filename ?? '',
            ],
            static function (array $data) use ($state): ?string {
                $state->oldFilename = $data['current_filename'] !== '' ? $data['current_filename'] : null;

                if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
                    $extension = $data['file']->guessExtension() ?? 'bin';
                    $state->pendingFile = $data['file'];
                    $state->pendingFilename = uniqid('', true) . '.' . $extension;

                    return $state->pendingFilename;
                }

                return $data['current_filename'] !== '' ? $data['current_filename'] : null;
            }
        ));

        $builder->addEventListener(
            FormEvents::POST_SUBMIT,
            static function (PostSubmitEvent $event) use ($state, $absoluteDir, $deleteOrphans): void {
                if (!$event->getForm()->isRoot()) {
                    return;
                }

                if (!$event->getForm()->isValid()) {
                    $state->pendingFile = null;
                    $state->pendingFilename = null;

                    return;
                }

                if ($state->pendingFile !== null && $state->pendingFilename !== null) {
                    self::ensureUploadDirectory($absoluteDir);

                    $state->pendingFile->move($absoluteDir, $state->pendingFilename);

                    if ($deleteOrphans && $state->oldFilename !== null) {
                        $oldPath = $absoluteDir . '/' . basename($state->oldFilename);
                        if (is_file($oldPath)) {
                            @unlink($oldPath);
                        }
                    }
                }

                if ($state->pendingFile !== null) {
                    $state->pendingFile = null;
                    $state->pendingFilename = null;
                }
            },
            -2048
        );
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['upload_dir'] = $options['upload_dir'];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'upload_dir' => 'uploads',
            'allowed_mime_types' => null,
            'max_size' => null,
            'delete_orphans' => false,
        ]);
        $resolver->setAllowedTypes('allowed_mime_types', ['null', 'array']);
        $resolver->setAllowedTypes('max_size', ['null', 'string']);
        $resolver->setAllowedTypes('delete_orphans', 'bool');
    }

    public function getBlockPrefix(): string
    {
        return 'lumine_file_upload';
    }

    /** @return File[] */
    private function buildConstraints(array $options): array
    {
        if ($options['allowed_mime_types'] === null && $options['max_size'] === null) {
            return [];
        }

        $fileOptions = [];
        if ($options['allowed_mime_types'] !== null) {
            $fileOptions['mimeTypes'] = $options['allowed_mime_types'];
        }
        if ($options['max_size'] !== null) {
            $fileOptions['maxSize'] = $options['max_size'];
        }

        return [new File($fileOptions)];
    }

    private static function ensureUploadDirectory(string $absoluteDir): void
    {
        if (!is_dir($absoluteDir) && !@mkdir($absoluteDir, 0o775, true) && !is_dir($absoluteDir)) {
            throw new \RuntimeException(sprintf(
                'Unable to create upload directory "%s". Ensure the directory exists and is writable by the PHP process.',
                $absoluteDir,
            ));
        }

        if (!is_writable($absoluteDir)) {
            throw new \RuntimeException(sprintf(
                'Upload directory "%s" is not writable by the PHP process.',
                $absoluteDir,
            ));
        }
    }
}
