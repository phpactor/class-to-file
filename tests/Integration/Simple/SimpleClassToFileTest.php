<?php

namespace Phpactor\ClassFileConverter\Tests\Integration\Simple;

use Phpactor\ClassFileConverter\Adapter\Simple\SimpleClassToFile;
use Phpactor\ClassFileConverter\Domain\FilePath;
use Phpactor\ClassFileConverter\Domain\ClassName;
use Phpactor\ClassFileConverter\Domain\FilePathCandidates;

class SimpleClassToFileTest extends SimpleTestCase
{
    /**
     * @var SimpleClassToFile
     */
    private $classToFile;

    public function setUp(): void
    {
        $this->initWorkspace();
        $this->copyProject();
        $this->classToFile = new SimpleClassToFile($this->workspacePath());
    }

    public function testClassToFile(): void
    {
        $candidates = $this->classToFile->classToFileCandidates(ClassName::fromString('Acme\\Foobar'));

        $this->assertEquals(FilePathCandidates::fromFilePaths([
            FilePath::fromString(__DIR__ . '/../../Workspace/lib/Foobar.php')
        ]), $candidates);
    }

    public function testAbsoluteClassNameToFile(): void
    {
        $candidates = $this->classToFile->classToFileCandidates(ClassName::fromString('\\Acme\\Foobar'));

        $this->assertEquals(FilePathCandidates::fromFilePaths([
            FilePath::fromString(__DIR__ . '/../../Workspace/lib/Foobar.php')
        ]), $candidates);
    }

    public function testClassToFileInvalid(): void
    {
        $candidates = $this->classToFile->classToFileCandidates(
            ClassName::fromString('InvalidClass')
        );

        $this->assertEquals(FilePathCandidates::fromFilePaths([
        ]), $candidates);
    }

    public function testClassToFileDeeper(): void
    {
        $candidates = $this->classToFile->classToFileCandidates(ClassName::fromString('Acme\\NamespaceHere\\Hallo'));

        $this->assertEquals(FilePathCandidates::fromFilePaths([
            FilePath::fromString(__DIR__ . '/../../Workspace/lib/NamespaceHere/Hallo.php')
        ]), $candidates);
    }

    public function testClassToNoCandidates(): void
    {
        $candidates = $this->classToFile->classToFileCandidates(ClassName::fromString('Zog\\Foobar'));
        $this->assertEquals(FilePathCandidates::fromFilePaths([]), $candidates);
    }

    public function testExcludePatterns(): void
    {
        $classToFile = new SimpleClassToFile($this->workspacePath(), [
            $this->workspacePath() . '/lib/NamespaceHere/**/*',
        ]);

        $candidates = $classToFile->classToFileCandidates(ClassName::fromString('Acme\\NamespaceHere\\Hallo'));
        $this->assertEquals(FilePathCandidates::fromFilePaths([]), $candidates);

        $candidates = $classToFile->classToFileCandidates(ClassName::fromString('Acme\\Foobar'));
        $this->assertCount(1, $candidates);
    }
}
