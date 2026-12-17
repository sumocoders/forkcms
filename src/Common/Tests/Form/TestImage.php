<?php

namespace Common\Tests\Form;

use Common\Doctrine\ValueObject\AbstractImage;

final class TestImage extends AbstractImage
{
    protected function getUploadDir(): string
    {
        return 'Test';
    }
}
