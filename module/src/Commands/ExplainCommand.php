<?php

declare(strict_types=1);

namespace Drupal\arazzo\Commands;

use Alama\Arazzo\ArazzoFactory;
use Alama\Arazzo\Cli\Console\Command\ExplainCommand as CoreExplainCommand;
use Drush\Commands\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Dumps the dependency graph / execution order of a workflow.
 *
 * Delegates to the upstream `arazzo explain` Symfony command.
 */
#[AsCommand(name: 'arazzo:explain', description: 'Dump the dependency graph / execution order of a workflow')]
final class ExplainCommand extends ArazzoCommand {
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
      ->addOption('workflow', 'w', InputOption::VALUE_REQUIRED, 'workflowId (defaults to the first workflow)');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $params = ['file' => (string) $input->getArgument('file')];
    $this->forwardOption($input, $params, 'workflow');

    return $this->delegate(new CoreExplainCommand($this->arazzo), $params, $output);
  }

}
