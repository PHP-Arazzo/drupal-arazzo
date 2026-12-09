<?php

declare(strict_types=1);

namespace Drupal\arazzo\Commands;

use Alama\Arazzo\ArazzoFactory;
use Alama\Arazzo\Cli\Console\Command\RunCommand as CoreRunCommand;
use Drush\Commands\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Executes a workflow from an Arazzo document.
 *
 * Delegates to the upstream `arazzo run` Symfony command, which drives the
 * synchronous Runner via RunExecutor — identical semantics to the upstream
 * CLI including rate-limit and step-selection flags.
 */
#[AsCommand(name: 'arazzo:run', description: 'Execute a workflow from an Arazzo document')]
final class RunCommand extends ArazzoCommand {
  use AutowireTrait;

  public function __construct(
    private readonly ArazzoFactory $arazzo,
  ) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('file', InputArgument::REQUIRED, 'Path to an Arazzo YAML/JSON document')
      ->addOption('workflow', 'w', InputOption::VALUE_REQUIRED, 'workflowId to run (defaults to the first workflow)')
      ->addOption('step', 's', InputOption::VALUE_REQUIRED, 'Target stepId to execute (with transitive dependencies)')
      ->addOption('no-deps', NULL, InputOption::VALUE_NONE, 'Execute only the target step, skipping upstream dependencies')
      ->addOption('parallel', NULL, InputOption::VALUE_NONE, 'Execute independent steps in parallel')
      ->addOption('input', 'i', InputOption::VALUE_REQUIRED, 'Workflow inputs as inline JSON or @file.json')
      ->addOption('rate-limit', NULL, InputOption::VALUE_REQUIRED, 'Outbound requests per second limit (e.g. 10)')
      ->addOption('rate-burst', NULL, InputOption::VALUE_REQUIRED, 'Outbound rate limit burst capacity (default: 1)')
      ->addOption('max-concurrency', NULL, InputOption::VALUE_REQUIRED, 'Max concurrent in-flight requests (default: 4)')
      ->addOption('rate-limit-scope', NULL, InputOption::VALUE_REQUIRED, 'Rate limit scope: host or run (default: host)')
      ->addOption('rate-limit-fail-fast', NULL, InputOption::VALUE_NONE, 'Fail fast with transport.rate_limited instead of waiting when rate limited');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $params = ['file' => (string) $input->getArgument('file')];
    foreach ([
      'workflow', 'step', 'no-deps', 'parallel', 'input',
      'rate-limit', 'rate-burst', 'max-concurrency',
      'rate-limit-scope', 'rate-limit-fail-fast',
    ] as $option) {
      $this->forwardOption($input, $params, $option);
    }

    return $this->delegate(new CoreRunCommand(NULL, NULL, $this->arazzo), $params, $output);
  }

}
