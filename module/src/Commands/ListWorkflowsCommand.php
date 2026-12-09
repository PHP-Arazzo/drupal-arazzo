<?php

declare(strict_types=1);

namespace Drupal\arazzo\Commands;

use Alama\Arazzo\ArazzoFactory;
use Alama\Arazzo\Cli\Console\Command\ListWorkflowsCommand as CoreListWorkflowsCommand;
use Drush\Commands\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Lists the workflows defined in an Arazzo document.
 *
 * Delegates to the upstream `arazzo list-workflows` Symfony command.
 */
#[AsCommand(name: 'arazzo:list-workflows', description: 'List the workflows defined in an Arazzo document')]
final class ListWorkflowsCommand extends ArazzoCommand {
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
    $this->addArgument('file', InputArgument::REQUIRED, 'Path to an Arazzo YAML/JSON document');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    return $this->delegate(
      new CoreListWorkflowsCommand($this->arazzo),
      ['file' => (string) $input->getArgument('file')],
      $output,
    );
  }

}
