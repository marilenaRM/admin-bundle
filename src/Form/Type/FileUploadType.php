<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;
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
        $projectDir = $this->projectDir;

        $builder->addModelTransformer(new CallbackTransformer(
            static fn (?string $filename): array => [
                'file' => null,
                'current_filename' => $filename ?? '',
            ],
            static function (array $data) use ($uploadDir, $projectDir): ?string {
                if (isset($data['file']) && $data['file'] instanceof UploadedFile) {
                    $extension = $data['file']->guessExtension() ?? 'bin';
                    $filename = uniqid('', true) . '.' . $extension;
                    $absoluteDir = $projectDir . '/public/' . $uploadDir;
                    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0o775, true) && !is_dir($absoluteDir)) {
                        throw new \RuntimeException(sprintf('Unable to create upload directory "%s".', $absoluteDir));
                    }
                    $data['file']->move($absoluteDir, $filename);

                    return $filename;
                }

                return $data['current_filename'] !== '' ? $data['current_filename'] : null;
            }
        ));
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
        ]);
        $resolver->setAllowedTypes('allowed_mime_types', ['null', 'array']);
        $resolver->setAllowedTypes('max_size', ['null', 'string']);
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
}
