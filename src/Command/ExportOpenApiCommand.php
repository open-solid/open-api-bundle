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

namespace OpenSolid\OpenApiBundle\Command;

use OpenSolid\OpenApiBundle\Exception\UnknownAudienceException;
use OpenSolid\OpenApiBundle\Generators;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'openapi:export',
    description: 'Export the OpenAPI spec to a formatted file.',
)]
class ExportOpenApiCommand extends Command
{
    public function __construct(private readonly Generators $generators)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'The output file path.', 'openapi.yaml', ['openapi.yaml', 'openapi.json'])
            ->addOption('audience', 'a', InputOption::VALUE_REQUIRED, 'The audience to export (default: the default audience).', null, fn (): array => $this->generators->getAudiences())
            ->addOption('all', null, InputOption::VALUE_NONE, 'Export each audience. The name of an audience goes before the file extension, but not for the default audience.')
            ->addUsage('--output=openapi.yaml')
            ->addUsage('--audience=partner --output=partner.json')
            ->addUsage('--all')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $all = $input->getOption('all');
        $audience = $input->getOption('audience');

        if ($all && null !== $audience) {
            $io->error('The "--audience" and "--all" options are mutually exclusive.');

            return self::INVALID;
        }

        $filename = $input->getOption('output');
        $audiences = $all ? $this->generators->getAudiences() : [$audience ?? $this->generators->getDefaultAudience()];

        foreach ($audiences as $name) {
            try {
                $openapi = $this->generators->get($name)->generate();
            } catch (UnknownAudienceException $e) {
                $io->error($e->getMessage());

                return self::INVALID;
            }

            if (null === $openapi) {
                $io->error('OpenAPI spec not found.');

                return self::FAILURE;
            }

            $openapi->saveAs($all ? $this->filenameOf($filename, $name) : $filename);
        }

        $io->success('OpenAPI spec has been exported successfully.');

        return self::SUCCESS;
    }

    /**
     * The default audience keeps the given file name. Each other audience gets its name before
     * the file extension, as in "openapi.partner.yaml".
     */
    private function filenameOf(string $filename, string $audience): string
    {
        if ($audience === $this->generators->getDefaultAudience()) {
            return $filename;
        }

        $extension = pathinfo($filename, \PATHINFO_EXTENSION);

        if ('' === $extension) {
            return $filename.'.'.$audience;
        }

        return substr($filename, 0, -\strlen($extension) - 1).'.'.$audience.'.'.$extension;
    }
}
