<?php

declare(strict_types=1);

namespace Minspec\UXor\Console;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Minspec\UXor\Operations;

final class OperationCommand extends Command
{
    public function __construct(private readonly Operations $operations, private readonly string $operation)
    {
        parent::__construct($operation);
    }

    protected function configure(): void
    {
        $this->setDescription(match ($this->operation) {
            'catalog' => 'Find UXor component and block references.',
            'component' => 'Describe one component or block reference.',
            'reference' => 'Read an offline UXor document.',
            'snapshot:import' => 'Verify and cache a local UXor snapshot pinned by the application.',
            'workflow' => 'Read a practical UXor-authored application workflow.',
            'inspect' => 'Inspect the selected application metadata and extra.uxor configuration.',
            'plan' => 'Resolve transitive dependencies and exact install commands for requested UXor recipes/blocks.',
            'doctor' => 'Check UXor runtime dependencies, component wiring and runtime unknowns.',
        })->addOption('format', null, InputOption::VALUE_REQUIRED, 'text or json', 'text');

        if ('workflow' !== $this->operation) {
            $optional = in_array($this->operation, ['catalog', 'component', 'reference'], true);
            $this->addOption('project-root', null, InputOption::VALUE_REQUIRED, 'Explicit application directory; defaults to current directory',
                $optional && !is_file('composer.json') ? '' : getcwd());
        }
        if ('catalog' === $this->operation) {
            $this->addOption('query', null, InputOption::VALUE_REQUIRED, 'Component/block name, Twig tag, or intent', '')
                ->addOption('category', null, InputOption::VALUE_REQUIRED, 'Exact category filter', '')
                ->addOption('type', null, InputOption::VALUE_REQUIRED, 'Recipe type filter: component or block', '')
                ->addOption('interactive', null, InputOption::VALUE_REQUIRED, 'Filter Stimulus-interactive recipes (direct or via interactive dependencies): true or false', '')
                ->addOption('capability', null, InputOption::VALUE_REQUIRED, 'Capability filter (interactive, form, live, turbo, icons, php-classes, stylesheets)', '')
                ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Result limit (1–50)', 10)
                ->addOption('offset', null, InputOption::VALUE_REQUIRED, 'Result offset', 0);
        }
        if ('snapshot:import' === $this->operation) {
            $this->addArgument('file', InputArgument::REQUIRED, 'Local snapshot JSON file');
        }
        if ('component' === $this->operation) {
            $this->addArgument('name', InputArgument::OPTIONAL, 'Exact component or block name');
        }
        if ('reference' === $this->operation) {
            $this->addArgument('path', InputArgument::OPTIONAL, 'Indexed document key, e.g. INSTALL.md')
                ->addOption('offset', null, InputOption::VALUE_REQUIRED, 'Byte offset', 0)
                ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Byte limit (1–24000)', 12000);
        }
        if ('workflow' === $this->operation) {
            $this->addArgument('name', InputArgument::OPTIONAL, 'Workflow name (e.g. customer-management, crud-resource-screens, app-shell-dashboard)')
                ->addOption('offset', null, InputOption::VALUE_REQUIRED, 'Byte offset', 0)
                ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Byte limit (1–24000)', 12000);
        }
        if ('plan' === $this->operation) {
            $this->addArgument('recipes', InputArgument::IS_ARRAY | InputArgument::OPTIONAL, 'One or more UXor recipe or block names to plan')
                ->addOption('asset-profile', null, InputOption::VALUE_REQUIRED, 'auto, assetmapper, or custom (defaults to extra.uxor.asset-profile)', '');
        }
        if ('doctor' === $this->operation) {
            $this->addOption('component', null, InputOption::VALUE_REQUIRED, 'Installed component to check against its reference requirements', '')
                ->addOption('static-only', null, InputOption::VALUE_NONE, 'Report static issues only and list pending runtime checks separately')
                ->addOption('all-installed', null, InputOption::VALUE_NONE, 'Heuristically detect all installed UXor recipes and check wiring for each')
                ->addOption('asset-profile', null, InputOption::VALUE_REQUIRED, 'auto, assetmapper, or custom (defaults to extra.uxor.asset-profile)', '');
        }
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $arguments = [];
        foreach (['project-root', 'query', 'category', 'type', 'interactive', 'capability', 'limit', 'offset', 'component', 'all-installed', 'static-only', 'asset-profile'] as $name) {
            if ($this->getDefinition()->hasOption($name)) {
                $arguments[str_replace('-', '_', $name)] = $input->getOption($name);
            }
        }
        foreach (['name', 'path', 'recipes', 'file'] as $name) {
            if ($this->getDefinition()->hasArgument($name)) {
                $arguments[$name] = $input->getArgument($name);
            }
        }
        $format = $input->getOption('format');
        $invalid = !in_array($format, ['text', 'json'], true);
        foreach (['limit', 'offset'] as $name) {
            if (isset($arguments[$name]) && false === filter_var($arguments[$name], FILTER_VALIDATE_INT)) {
                $invalid = true;
            }
        }
        $result = $invalid
            ? ['operation' => $this->operation, 'status' => 'failed', 'summary' => 'Use --format=text|json and integer limit/offset values.', 'error' => ['type' => 'invalid_input'], 'changes' => []]
            : $this->operations->run($this->operation, $arguments);

        if ('json' === $format) {
            $output->writeln(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
        } else {
            $output->writeln(strtoupper($result['status']).': '.$result['summary'], OutputInterface::OUTPUT_RAW);
            if (isset($result['data']['kit'])) {
                $output->writeln('Companion '.($result['reference']['version'] ?? 'unknown'), OutputInterface::OUTPUT_RAW);
            }
            if ($result['data']['static_only'] ?? false) {
                $this->writeStaticReport($output, $result['data']);
            } elseif (isset($result['data'])) {
                $output->writeln(json_encode($result['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
            }
        }
        if ('failed' === $result['status']) {
            return Command::FAILURE;
        }
        if ('incomplete' === $result['status'] || ('doctor' === $this->operation && ($result['data']['counts']['fail'] ?? 0) > 0)) {
            return 2;
        }

        return Command::SUCCESS;
    }

    private function writeStaticReport(OutputInterface $output, array $data): void
    {
        $lines = [];
        foreach ($data['findings'] as $finding) {
            $requiredBy = $finding['evidence']['required_by'] ?? [];
            $lines[] = sprintf(
                '%s %s %s%s — %s',
                strtoupper($finding['status']),
                $finding['check'],
                $finding['subject'],
                $requiredBy ? ' (required by '.implode(', ', $requiredBy).')' : '',
                $finding['suggested_action'],
            );
        }
        foreach ($data['local_differences'] as $path) {
            $lines[] = 'DIFFERS '.$path.' — Review before replacing this file.';
        }
        if ($data['runtime_pending']) {
            $lines[] = 'Runtime unverified for '.implode(', ', $data['runtime_pending']).'.';
        }
        foreach ($lines as $line) {
            $output->writeln(preg_replace('/[\x00-\x1F\x7F]/', ' ', $line), OutputInterface::OUTPUT_RAW);
        }
    }
}
