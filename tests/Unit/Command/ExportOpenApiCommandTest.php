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

namespace OpenSolid\Tests\OpenApiBundle\Unit\Command;

use OpenApi\Analysers\AttributeAnnotationFactory;
use OpenApi\Analysers\ReflectionAnalyser;
use OpenSolid\OpenApiBundle\Command\ExportOpenApiCommand;
use OpenSolid\OpenApiBundle\Generator;
use OpenSolid\OpenApiBundle\Generators;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Completion\CompletionInput;
use Symfony\Component\Console\Completion\CompletionSuggestions;
use Symfony\Component\Console\Completion\Suggestion;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ServiceLocator;

class ExportOpenApiCommandTest extends TestCase
{
    public function testSpecNotFound(): void
    {
        $tester = new CommandTester(new ExportOpenApiCommand($this->createGenerators()));

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertStringContainsString('OpenAPI spec not found.', $tester->getDisplay());
    }

    public function testUnknownAudience(): void
    {
        $tester = new CommandTester(new ExportOpenApiCommand($this->createGenerators()));

        $this->assertSame(Command::INVALID, $tester->execute(['--audience' => 'partner']));
        $this->assertStringContainsString('Unknown OpenAPI audience "partner". Declared audiences are: "default".', preg_replace('/\s+/', ' ', $tester->getDisplay()));
    }

    public function testAudienceAndAllAreMutuallyExclusive(): void
    {
        $tester = new CommandTester(new ExportOpenApiCommand($this->createGenerators()));

        $this->assertSame(Command::INVALID, $tester->execute(['--audience' => 'default', '--all' => true]));
        $this->assertStringContainsString('The "--audience" and "--all" options are mutually exclusive.', $tester->getDisplay());
    }

    public function testAudienceOptionSuggestsTheAudiences(): void
    {
        $command = new ExportOpenApiCommand($this->createGenerators());
        $suggestions = new CompletionSuggestions();
        $command->getDefinition()->getOption('audience')->complete(CompletionInput::fromTokens([], 0), $suggestions);

        $this->assertSame(['default'], array_map(static fn (Suggestion $s) => $s->getValue(), $suggestions->getValueSuggestions()));
    }

    private function createGenerators(): Generators
    {
        $generator = new Generator(new ReflectionAnalyser([new AttributeAnnotationFactory()]), [], [dirname(__DIR__).'/Controller/Fixtures/Empty']);

        return new Generators(new ServiceLocator(['default' => static fn (): Generator => $generator]), 'default', ['default']);
    }
}
