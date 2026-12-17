<?php

namespace Common\Tests\Doctrine\ValueObject;

use Common\Doctrine\ValueObject\AbstractFile;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class AbstractFileTest extends TestCase
{
    public function testOldFileIsKeptWhenWritingTheNewFileFails(): void
    {
        $file = $this->getMockBuilder(AbstractFile::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getUploadDir', 'writeFileToDisk', 'removeOldFile'])
            ->getMock();
        $file->method('writeFileToDisk')->willThrowException(new RuntimeException('Disk full'));
        $file->expects(self::never())->method('removeOldFile');

        (function (): void {
            $this->oldFileName = 'old.jpg';
        })->call($file);
        $file->setFile(new UploadedFile(__FILE__, 'new.jpg', null, null, true));

        $this->expectException(RuntimeException::class);
        $file->upload();
    }
}
