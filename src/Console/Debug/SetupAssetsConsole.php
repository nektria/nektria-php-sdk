<?php

declare(strict_types=1);

namespace Nektria\Console\Debug;

use Nektria\Console\Console;
use Nektria\Exception\NektriaException;
use Nektria\Service\ContextService;
use Nektria\Util\FileUtil;

class SetupAssetsConsole extends Console
{
    public function __construct(
        private readonly ContextService $contextService,
    ) {
        parent::__construct('debug:setup:assets');
    }

    protected function play(): void
    {
        $this->copyDir('vendor/nektria/php-sdk/assets/setup', '.');
        $this->output()->writeln('done');

        exec('chmod -R +x bin/*');
    }

    private function copyDir(string $from, string $to): void
    {
        $files = scandir($from);

        if ($files === false) {
            return;
        }

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $toFile = $this->fix($file);

            if ($toFile === '.git-ignore') {
                $toFile = '.gitignore';
            }

            $fromPath = "{$from}/{$file}";
            $toPath = "{$to}/{$toFile}";

            if (is_dir($fromPath)) {
                if (!is_dir($toPath) && !mkdir($toPath)) {
                    throw new NektriaException("Directory '{$toPath}' was not created.");
                }
                $this->copyDir($fromPath, $toPath);
            } else {
                $this->copyFile($fromPath, $toPath);
            }
        }
    }

    /**
     * @param non-empty-string $from
     * @param non-empty-string $to
     */
    private function copyFile(string $from, string $to): void
    {
        FileUtil::write($to, $this->fix(FileUtil::read($from)));
    }

    private function fix(string $text): string
    {
        return str_replace('__PROJECT__', $this->contextService->project, $text);
    }
}
