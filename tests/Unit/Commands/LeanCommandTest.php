<?php

declare(strict_types=1);

use SanderMuller\PackageBoostPhp\Commands\LeanCommand;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Write an executable POSIX sh script to <root>/vendor/bin/<binaryName>.
 */
function installBinStub(string $root, string $binaryName, string $body): void
{
    $binDir = $root . '/vendor/bin';
    if (! mkdir($binDir, 0o777, true) && ! is_dir($binDir)) {
        throw new RuntimeException("Failed to create {$binDir}");
    }

    $path = $binDir . '/' . $binaryName;
    file_put_contents($path, "#!/bin/sh\n{$body}\n");
    chmod($path, 0o755);
}

/**
 * Fake php-lean: `lint` prints "stub php-lean lint in [<physical cwd>]" to
 * stdout and "stub stderr" to stderr, then exits $exitCode; any other
 * argument exits 64.
 */
function installLintStub(string $root, int $exitCode): void
{
    installBinStub($root, 'php-lean', <<<SH
        [ "\$1" = "lint" ] || exit 64
        echo "stub php-lean \$1 in [\$(pwd -P)]"
        echo "stub stderr" >&2
        exit {$exitCode}
        SH);
}

it('fails with exit 1 when the php-lean binary is not installed', function (): void {
    withTempDir('pbp-lean', function (string $root): void {
        $tester = new CommandTester(new LeanCommand());
        $tester->execute(['--working-dir' => $root]);

        expect($tester->getStatusCode())->toBe(1)
            ->and($tester->getDisplay())
            ->toContain('php-lean binary not found');
    });
});

it('never runs the abandoned lean-package-validator binary', function (): void {
    withTempDir('pbp-lean', function (string $root): void {
        installBinStub($root, 'lean-package-validator', 'touch "$(dirname "$0")/ran"; exit 0');

        $tester = new CommandTester(new LeanCommand());
        $tester->execute(['--working-dir' => $root]);

        expect($tester->getStatusCode())->toBe(1)
            ->and($root . '/vendor/bin/ran')
            ->not->toBeFile();
    });
});

it('runs php-lean lint from the project root and maps a passing lint to success (exit 0)', function (): void {
    withTempDir('pbp-lean', function (string $root): void {
        installLintStub($root, 0);

        $tester = new CommandTester(new LeanCommand());
        $tester->execute(['--working-dir' => $root]);

        // php-lean reads .lpv from its working directory.
        expect($tester->getStatusCode())->toBe(0)
            ->and($tester->getDisplay())
            ->toContain('stub php-lean lint in [' . realpath($root) . ']')
            ->toContain('stub stderr');
    });
})->skip(PHP_OS_FAMILY === 'Windows', 'POSIX shell stub not runnable on Windows');

it('maps any failing lint exit code to failure (exit 1)', function (int $lintExitCode): void {
    withTempDir('pbp-lean', function (string $root) use ($lintExitCode): void {
        installLintStub($root, $lintExitCode);

        $tester = new CommandTester(new LeanCommand());
        $tester->execute(['--working-dir' => $root]);

        expect($tester->getStatusCode())->toBe(1)
            ->and($tester->getDisplay())
            ->toContain('stub php-lean lint');
    });
})->with([1, 2, 255])->skip(PHP_OS_FAMILY === 'Windows', 'POSIX shell stub not runnable on Windows');
