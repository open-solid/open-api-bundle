<?php

declare(strict_types=1);

/*
 * This file is part of OpenSolid package.
 *
 * (c) Yonel Ceruto <open@yceruto.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace OpenSolid\Tests\OpenApiBundle\Functional;

use OpenSolid\Tests\OpenApiBundle\Functional\App\AppKernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

class AbstractWebTestCase extends WebTestCase
{
    public static function setUpBeforeClass(): void
    {
        static::deleteTmpDir();
    }

    public static function tearDownAfterClass(): void
    {
        static::deleteTmpDir();
    }

    protected static function deleteTmpDir(): void
    {
        if (!file_exists($dir = sys_get_temp_dir().'/'.static::getVarDir())) {
            return;
        }

        $fs = new Filesystem();
        $fs->remove($dir);
    }

    protected static function getKernelClass(): string
    {
        require_once __DIR__.'/App/AppKernel.php';

        return AppKernel::class;
    }

    protected static function createClient(array $options = [], array $server = []): KernelBrowser
    {
        if (!isset($options['test_case'])) {
            $options['test_case'] = static::getTestCase();
        }

        return parent::createClient($options, $server);
    }

    protected static function createKernel(array $options = []): KernelInterface
    {
        $class = self::getKernelClass();

        if (!isset($options['test_case'])) {
            $options['test_case'] = static::getTestCase();
        }

        return new $class(
            static::getVarDir(),
            $options['test_case'],
            $options['root_config'] ?? 'config.yaml',
            $options['environment'] ?? 'test',
            $options['debug'] ?? false,
        );
    }

    protected static function getVarDir(): string
    {
        return 'YOA'.substr(strrchr(static::class, '\\'), 1);
    }

    protected static function getTestCase(): string
    {
        $parts = explode('\\', static::class);

        return substr(end($parts), 0, -4);
    }

    protected function getApplicationTester(): ApplicationTester
    {
        $application = new Application(self::bootKernel());
        $application->setAutoExit(false);

        return new ApplicationTester($application);
    }

    /**
     * Run the tests with UPDATE_SNAPSHOTS=1 to write the actual content to the snapshot files.
     */
    protected function assertSameFileResponseContent(string $content, string $filename, bool $save = false): void
    {
        $this->assertJsonStringEqualsJsonFile($this->snapshot($filename, $content, $save), $content);
    }

    /**
     * Compares a validation error with its snapshot. Symfony 8.2 gives the parameters of a
     * violation with their own type, older versions give strings: the snapshot has strings.
     */
    protected function assertSameValidationErrorContent(string $content, string $filename): void
    {
        $error = json_decode($content, true, flags: \JSON_THROW_ON_ERROR);

        foreach ($error['violations'] ?? [] as $i => $violation) {
            $error['violations'][$i]['parameters'] = array_map(
                static fn (mixed $value): mixed => \is_int($value) || \is_float($value) ? (string) $value : $value,
                $violation['parameters'] ?? [],
            );
        }

        $this->assertSameFileResponseContent(json_encode($error, \JSON_THROW_ON_ERROR), $filename);
    }

    protected function assertSameFileContent(string $content, string $filename, bool $save = false): void
    {
        $this->assertStringEqualsFile($this->snapshot($filename, $content, $save), $content);
    }

    private function snapshot(string $filename, string $content, bool $save): string
    {
        $path = __DIR__.'/App/'.self::getTestCase().'/Output/'.$filename;

        if ($save || getenv('UPDATE_SNAPSHOTS')) {
            if (!is_dir(\dirname($path))) {
                mkdir(\dirname($path), 0777, true);
            }
            file_put_contents($path, $content);
        }

        return $path;
    }
}
