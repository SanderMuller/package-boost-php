<?php

declare(strict_types=1);

namespace SanderMuller\PackageBoostPhp\Commands;

use SanderMuller\BoostCore\Commands\BoostBaseCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;

/**
 * Validate that the package's `.gitattributes` excludes dev/test/AI dirs
 * from the published archive.
 *
 * Wraps `vendor/bin/php-lean lint`: streams its output, maps exit 0 to
 * SUCCESS and anything else to FAILURE.
 *
 * No fallback to the abandoned `stolt/lean-package-validator`: it shares
 * php-lean's `Stolt\LeanPackage` namespace, so with both installed one
 * loads the other's classes and its commands fail.
 *
 * @internal Wired by `bin/package-boost-php`. The CLI invocation contract
 * (command name, options, exit codes — see PUBLIC_API.md) is the frozen
 * surface, not this class.
 */
final class LeanCommand extends BoostBaseCommand
{
    protected function configure(): void
    {
        $this
            ->setName('package-boost-php:lean')
            ->setDescription('Validate .gitattributes excludes non-shipping paths from the published archive.');
        $this->addWorkingDirOption();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $projectRoot = $this->resolveProjectRoot($input);
        $binary = $this->locateLintBinary($projectRoot);

        if ($binary === null) {
            $io->error('php-lean binary not found. Ensure stolt/php-lean is installed.');

            return self::FAILURE;
        }

        $process = new Process([$binary, 'lint'], $projectRoot);
        $process->run(static function (string $type, string $buffer) use ($output): void {
            $output->write($buffer);
        });

        if ($process->isSuccessful()) {
            $io->success('.gitattributes is lean.');

            return self::SUCCESS;
        }

        $io->warning('Lean validation failed — see output above for details.');

        return self::FAILURE;
    }

    private function locateLintBinary(string $projectRoot): ?string
    {
        // The target project's vendor/bin: installed as a dependency,
        // php-lean lands in the consumer's vendor/bin, not this package's.
        $binary = $projectRoot . '/vendor/bin/php-lean';

        return is_file($binary) && is_executable($binary) ? $binary : null;
    }
}
