<?php

declare(strict_types=1);

namespace Drupal\arazzo\Commands;

use Alama\Arazzo\ArazzoFactory;
use Alama\Arazzo\Cli\Console\Command\RenderCommand as CoreRenderCommand;
use Drush\Commands\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Renders an Arazzo document as Markdown docs or a Mermaid flowchart.
 *
 * Delegates to the upstream `arazzo render` Symfony command.
 */
#[AsCommand(name: 'arazzo:render', description: 'Render an Arazzo document as Markdown docs or a Mermaid flowchart')]
final class RenderCommand extends ArazzoCommand {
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
      ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'Output format: markdown or mermaid', 'markdown')
      ->addOption('workflow', 'w', InputOption::VALUE_REQUIRED, 'Restrict Mermaid output to one workflowId')
      ->addOption('output', 'o', InputOption::VALUE_REQUIRED, 'Write to file instead of stdout');
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $params = ['file' => (string) $input->getArgument('file')];
    $this->forwardOption($input, $params, 'format');
    $this->forwardOption($input, $params, 'workflow');
    $this->forwardOption($input, $params, 'output');

    return $this->delegate(new CoreRenderCommand($this->arazzo), $params, $output);
  }

}
