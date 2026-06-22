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
use Symfony\Component\Validator\Constraints\All;
use Symfony\Component\Validator\Constraints\File;

class MediaUploadType extends AbstractType
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {}

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $constraints = $this->buildConstraints($options);

        $builder
            ->add('files', FileType::class, [
                'label' => false,
                'multiple' => true,
                'required' => false,
                'constraints' => $constraints,
            ])
            ->add('existing', HiddenType::class, [
                'label' => false,
                'required' => false,
            ])
            ->add('deleted', HiddenType::class, [
                'label' => false,
                'required' => false,
            ]);

        $uploadDir = $options['upload_dir'];
        $absoluteDir = $this->projectDir . '/public/' . $uploadDir;
        $deleteOrphans = $options['delete_orphans'];

        $state = new class {
            /** @var UploadedFile[] */
            public array $pendingFiles = [];
            /** @var string[] */
            public array $pendingFilenames = [];
        };

        $builder->addModelTransformer(new CallbackTransformer(
            static function (mixed $value) use ($state): array {
                $state->pendingFiles = [];
                $state->pendingFilenames = [];

                $existing = [];
                if (is_array($value)) {
                    $existing = $value;
                } elseif (is_string($value) && $value !== '') {
                    $existing = json_decode($value, true) ?? [];
                }

                return [
                    'files' => [],
                    'existing' => json_encode(array_values($existing)),
                    'deleted' => '',
                ];
            },
            static function (array $data) use ($state): array {
                $existing = json_decode($data['existing'] ?? '[]', true) ?? [];

                $deletedRaw = json_decode($data['deleted'] ?? '[]', true) ?? [];
                $deleted = array_map(static fn (string $n): string => basename($n), $deletedRaw);

                $existing = array_values(array_filter(
                    $existing,
                    static fn (string $name): bool => !in_array(basename($name), $deleted, strict: true),
                ));

                $uploadedFiles = $data['files'] ?? [];
                foreach ($uploadedFiles as $uploadedFile) {
                    if (!$uploadedFile instanceof UploadedFile) {
                        continue;
                    }
                    $extension = $uploadedFile->guessExtension() ?? 'bin';
                    $newName = uniqid('', true) . '.' . $extension;
                    $state->pendingFiles[] = $uploadedFile;
                    $state->pendingFilenames[] = $newName;
                    $existing[] = $newName;
                }

                return $existing;
            },
        ));

        $builder->addEventListener(
            FormEvents::POST_SUBMIT,
            static function (PostSubmitEvent $event) use ($state, $absoluteDir, $deleteOrphans): void {
                if (!$event->getForm()->isValid()) {
                    $state->pendingFiles = [];
                    $state->pendingFilenames = [];

                    return;
                }

                if ($state->pendingFiles !== []) {
                    self::ensureUploadDirectory($absoluteDir);

                    foreach ($state->pendingFiles as $index => $file) {
                        $file->move($absoluteDir, $state->pendingFilenames[$index]);
                    }

                    $state->pendingFiles = [];
                    $state->pendingFilenames = [];
                }

                if ($deleteOrphans) {
                    $deletedRaw = json_decode(
                        $event->getForm()->get('deleted')->getData() ?? '[]',
                        true
                    ) ?? [];

                    foreach ($deletedRaw as $filename) {
                        $safeName = basename((string) $filename);
                        if ($safeName === '' || $safeName === '.') {
                            continue;
                        }
                        $path = $absoluteDir . '/' . $safeName;
                        if (is_file($path)) {
                            @unlink($path);
                        }
                    }
                }
            },
            -2048,
        );
    }

    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $view->vars['upload_dir'] = $options['upload_dir'];
        $view->vars['max_files'] = $options['max_files'];

        $existingJson = $form->get('existing')->getData() ?? '[]';
        $view->vars['existing_files'] = json_decode($existingJson, true) ?? [];
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'upload_dir' => 'uploads/media',
            'allowed_mime_types' => null,
            'max_size' => null,
            'max_files' => 10,
            'delete_orphans' => false,
        ]);
        $resolver->setAllowedTypes('allowed_mime_types', ['null', 'array']);
        $resolver->setAllowedTypes('max_size', ['null', 'string']);
        $resolver->setAllowedTypes('max_files', 'int');
        $resolver->setAllowedTypes('delete_orphans', 'bool');
    }

    public function getBlockPrefix(): string
    {
        return 'lumine_media_upload';
    }

    /** @return list<All> */
    private function buildConstraints(array $options): array
    {
        $fileOptions = [];
        if (null !== $options['allowed_mime_types']) {
            $fileOptions['mimeTypes'] = $options['allowed_mime_types'];
        }
        if (null !== $options['max_size']) {
            $fileOptions['maxSize'] = $options['max_size'];
        }
        if ([] === $fileOptions) {
            return [];
        }

        return [new All([new File($fileOptions)])];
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
