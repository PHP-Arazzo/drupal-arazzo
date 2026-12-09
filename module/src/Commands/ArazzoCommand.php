<?php

declare(strict_types=1);

namespace Drupal\arazzo\Commands;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Base class for arazzo Drush commands.
 *
 * Each command redeclares the upstream php-arazzo CLI command's
 * arguments/options in configure(), then delegates execution to the
 * upstream Symfony command instance via ArrayInput — giving exact
 * behavioral parity without duplicating command logic.
 *
 * @internal module-internal; not a public API.
 */
abstract class ArazzoCommand extends Command {

  /**
   * Runs the upstream command with parameters mapped from Drush input.
   *
   * @param \Symfony\Component\Console\Command\Command $upstream
   *   Upstream php-arazzo command to execute.
   * @param array<string, mixed> $params
   *   ArrayInput parameters: argument names as keys, options as '--name'
   *   keys.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   Output passed through to the upstream command.
   *
   * @return int
   *   Upstream command exit code.
   */
  final protected function delegate(Command $upstream, array $params, OutputInterface $output): int {
    return $upstream->run(new ArrayInput($params), $output);
  }

  /**
   * Copies an option value into the delegation params when it was provided.
   *
   * Value options are forwarded when non-null; flag (VALUE_NONE) options are
   * forwarded only when true. Array options are forwarded when non-empty.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   Drush/Symfony input.
   * @param array<string, mixed> $params
   *   Delegation params being built (modified in place).
   * @param string $name
   *   Option name.
   */
  final protected function forwardOption(InputInterface $input, array &$params, string $name): void {
    $value = $input->getOption($name);

    if (\is_array($value)) {
      if ($value !== []) {
        $params['--' . $name] = $value;
      }

      return;
    }

    if ($value === TRUE) {
      $params['--' . $name] = TRUE;
    }
    elseif ($value !== NULL && $value !== FALSE && $value !== '') {
      $params['--' . $name] = $value;
    }
  }

}
