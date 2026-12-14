<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * Stores uploaded files in public/uploads, under a unique name.
 */
final class FileUploader
{
    public function __construct(
        private readonly SluggerInterface $slugger,
        private readonly Filesystem $filesystem,
        #[Autowire('%kernel.project_dir%/public/uploads')]
        private readonly string $uploadDir,
    ) {
    }

    /**
     * @return string the file name, relative to the folder
     */
    public function upload(UploadedFile $file, string $folder = ''): string
    {
        $baseName = $this->slugger->slug(pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME))->lower();
        $fileName = \sprintf('%s-%s.%s', $baseName, bin2hex(random_bytes(6)), $file->guessExtension() ?? 'bin');

        $file->move($this->getDirectory($folder), $fileName);

        return $fileName;
    }

    public function remove(string $fileName, string $folder = ''): void
    {
        $this->filesystem->remove($this->getDirectory($folder).'/'.$fileName);
    }

    private function getDirectory(string $folder): string
    {
        return rtrim($this->uploadDir.'/'.$folder, '/');
    }
}
