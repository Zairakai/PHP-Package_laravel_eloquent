<?php

declare(strict_types=1);

namespace Zairakai\LaravelEloquent\ModelConversion;

use Illuminate\Support\Facades\File;
use ParseError;
use Symfony\Component\Finder\Finder;

/**
 * Finds the models to convert in a folder (`analyze()`) and writes the converted files (`convert()`).
 */
final readonly class ModelConversionService
{
    public function __construct(
        private ModelConverter $modelConverter,
    ) {}

    /**
     * Each conversion says whether the converted file is valid PHP. A file that would not be valid is listed, but
     * convert() leaves it as it is.
     *
     * @return array<int, array{file: string, type: ModelType, changes: array<int, string>, valid: bool}>
     */
    public function analyze(string $path): array
    {
        $results = [];

        $finder = new Finder;
        $finder->files()->in($path)->name('*.php');

        foreach ($finder as $file) {
            $content = File::get($file->getRealPath());
            $type    = $this->modelConverter->detectType($content);

            if (! $type instanceof ModelType) {
                continue;
            }

            $results[] = [
                'file'    => $file->getRealPath(),
                'type'    => $type,
                'changes' => $this->modelConverter->describeChanges($content, $type),
                'valid'   => $this->isValidPhp($this->modelConverter->convert($content, $type)),
            ];
        }

        return $results;
    }

    /**
     * Writes the converted files and returns how many were written. A file whose converted content is not valid PHP
     * (checked again here, the file may have changed since analyze()) is not written.
     *
     * @param array<int, array{file: string, type: ModelType, changes: array<int, string>, valid: bool}> $conversions
     */
    public function convert(array $conversions): int
    {
        $count = 0;

        foreach ($conversions as $conversion) {
            $content    = File::get($conversion['file']);
            $newContent = $this->modelConverter->convert($content, $conversion['type']);

            if (
                $newContent === $content
                || ! $this->isValidPhp($newContent)
            ) {
                continue;
            }

            File::put($conversion['file'], $newContent);
            $count++;
        }

        return $count;
    }

    private function isValidPhp(string $code): bool
    {
        try {
            return [] !== token_get_all($code, TOKEN_PARSE);
        }
        catch (ParseError) {
            return false;
        }
    }
}
