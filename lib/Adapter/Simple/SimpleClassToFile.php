<?php

namespace Phpactor\ClassFileConverter\Adapter\Simple;

use Phpactor\ClassFileConverter\Domain\ClassToFile;
use Phpactor\ClassFileConverter\Domain\FilePathCandidates;
use Phpactor\ClassFileConverter\Domain\ClassName;
use Phpactor\ClassFileConverter\Domain\FilePath;
use FilesystemIterator;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RegexIterator;
use SplFileInfo;
use Webmozart\Glob\Glob;

class SimpleClassToFile implements ClassToFile
{
    /**
     * @var string
     */
    private $cwd;

    /**
     * @var ClassScanner
     */
    private $classScanner;

    /**
     * @var string[]
     */
    private array $excludePatterns;

    /**
     * @param string[] $excludePatterns Absolute glob patterns of paths to skip
     */
    public function __construct(string $cwd, array $excludePatterns = [])
    {
        $this->cwd = $cwd;
        $this->excludePatterns = $excludePatterns;
        $this->classScanner = new ClassScanner();
    }

    public function classToFileCandidates(ClassName $className): FilePathCandidates
    {
        $candidates = [];
        $pattern = sprintf(
            '{^.*/%s.php$}',
            $className->name()
        );

        $iterator = new RecursiveDirectoryIterator($this->cwd, FilesystemIterator::SKIP_DOTS);
        $iterator = new RecursiveCallbackFilterIterator(
            $iterator,
            fn (SplFileInfo $file): bool => !$this->isExcluded($file)
        );
        $iterator = new RecursiveIteratorIterator($iterator);
        $iterator = new RegexIterator($iterator, $pattern);

        foreach ($iterator as $phpFile) {
            $scannedClass = $this->classScanner->getClassNameFromFile($phpFile->getPathName());

            if ($scannedClass && ClassName::fromString($scannedClass) == $className) {
                $candidates[] = FilePath::fromString($phpFile->getPathName());
            }
        }

        return FilePathCandidates::fromFilePaths($candidates);
    }

    private function isExcluded(SplFileInfo $file): bool
    {
        foreach ($this->excludePatterns as $pattern) {
            if (Glob::match($file->getPathname(), $pattern)) {
                return true;
            }
        }

        return false;
    }
}
