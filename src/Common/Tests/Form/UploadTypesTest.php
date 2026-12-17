<?php

namespace Common\Tests\Form;

use Common\Doctrine\ValueObject\AbstractFile;
use Common\Form\FileType;
use Common\Form\ImageType;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validation;

final class UploadTypesTest extends TestCase
{
    public static function uploadTypes(): iterable
    {
        yield 'image' => [ImageType::class, 'image_class', TestImage::fromString('old.jpg')];
        yield 'file' => [FileType::class, 'file_class', TestImage::fromString('old.jpg')];
    }

    /**
     * Doctrine compares the database values of the original and the new object: if the original loses its file name
     * too, the new file name is never saved.
     *
     * @dataProvider uploadTypes
     */
    public function testReplacingAFileKeepsTheFileNameOfTheOriginal(
        string $type,
        string $classOption,
        AbstractFile $original
    ): void {
        $validator = Validation::createValidator();
        $form = Forms::createFormFactoryBuilder()
            ->addType(new $type($validator))
            ->addExtension(new ValidatorExtension($validator))
            ->addExtension(new HttpFoundationExtension())
            ->getFormFactory()
            ->create($type, $original, [$classOption => $original::class]);

        $form->submit(['file' => new UploadedFile(__FILE__, 'new.jpg', null, null, true)], false);

        self::assertSame('old.jpg', $original->getFileName());
        self::assertNull($form->getData()->getFileName());
        self::assertTrue($form->getData()->hasFile());
    }
}
