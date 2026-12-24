<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class Test extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'test';
    protected $description = 'Menjalankan seluruh automated test suite PHPUnit untuk gudang-api.';
    protected $usage       = 'test [phpunit options]';

    public function run(array $params): int
    {
        $phpunitBin = ROOTPATH . 'vendor/phpunit/phpunit/phpunit';
        if (! is_file($phpunitBin)) {
            CLI::error('Binary PHPUnit tidak ditemukan di vendor/phpunit/phpunit/phpunit. Jalankan composer install terlebih dahulu.');

            return EXIT_ERROR;
        }

        $cmdParts = [
            escapeshellarg(PHP_BINARY),
            escapeshellarg($phpunitBin),
            '-c',
            escapeshellarg(ROOTPATH . 'phpunit.dist.xml'),
        ];

        $hasCoverageDriver = extension_loaded('xdebug') || extension_loaded('pcov');
        if (! $hasCoverageDriver && ! array_key_exists('no-coverage', $params)) {
            $cmdParts[] = '--no-coverage';
        }

        foreach ($params as $key => $val) {
            if (is_int($key)) {
                $cmdParts[] = escapeshellarg((string) $val);
            } else {
                $flag       = strlen($key) === 1 ? "-{$key}" : "--{$key}";
                $cmdParts[] = $val === null ? $flag : $flag . '=' . escapeshellarg((string) $val);
            }
        }

        $command  = implode(' ', $cmdParts);
        $exitCode = 0;

        chdir(ROOTPATH);
        passthru($command, $exitCode);

        return $exitCode;
    }
}
