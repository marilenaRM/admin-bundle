<?php

declare(strict_types=1);

namespace Sensiolabs\LumineAdminBundle\Form\Type;

use Symfony\Component\OptionsResolver\OptionsResolver;

final class ImageUploadType extends FileUploadType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);
        $resolver->setDefault('upload_dir', 'uploads/images');
        $resolver->setDefault('allowed_mime_types', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml']);
    }

    public function getBlockPrefix(): string
    {
        return 'lumine_image_upload';
    }
}
