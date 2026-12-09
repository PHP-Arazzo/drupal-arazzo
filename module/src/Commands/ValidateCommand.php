<?php

declare(strict_types=1);

namespace Drupal\arazzo\Commands;

use Alama\Arazzo\ArazzoFactory;
use Alama\Arazzo\Cli\Console\Command\ValidateCommand as CoreValidateCommand;
use Drush\Commands\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Parses and validates an Arazzo document.
 *
 * Delegates to the upstream `arazzo validate` Symfony command, including
 * validator config loading, severity overrides, and source resolution.
 */
#[AsCommand(name: 'arazzo:validate', description: 'Parse and validate an Arazzo document')]
final class ValidateCommand extends ArazzoCommand {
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
      ->addOption(
        'severity',
        's',
        InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
        'Override rule severity in format <code>:<warn|warning|error|err>',
      )
      ->addOption(
        'disable-rule',
        NULL,
        InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
        'Disable one or more validator rules by code',
      )
      ->addOption(
        'enable-rule',
        NULL,
        InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
        'Enable one or more validator rules by code (overrides config)',
      )
      ->addOption('strict', NULL, InputOption::VALUE_NONE, 'Enable strict validation mode')
      ->addOption('no-strict', NULL, InputOption::VALUE_NONE, 'Disable strict validation mode')
      ->addOption(
        'conformance',
        NULL,
        InputOption::VALUE_NONE,
        'Enforce strict Arazzo specification conformance (reject beyond-spec extensions)',
      )
      ->addOption(
        'config',
        'c',
        InputOption::VALUE_REQUIRED,
        'Path to validator configuration file (arazzo.validate.php or arazzo.json)',
      )
      ->addOption(
        'resolve-sources',
        NULL,
        InputOption::VALUE_NONE,
        'Fetch and validate reachability, parseability and declared type of all source descriptions',
      );
  }

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $params = ['file' => (string) $input->getArgument('file')];
    foreach ([
      'severity', 'disable-rule', 'enable-rule', 'strict', 'no-strict',
      'conformance', 'config', 'resolve-sources',
    ] as $option) {
      $this->forwardOption($input, $params, $option);
    }

    return $this->delegate(new CoreValidateCommand(arazzo: $this->arazzo), $params, $output);
  }

}
