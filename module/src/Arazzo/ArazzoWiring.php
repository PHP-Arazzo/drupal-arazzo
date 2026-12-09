<?php

declare(strict_types=1);

namespace Drupal\arazzo\Arazzo;

use Alama\Arazzo\ArazzoFactory;
use Alama\Arazzo\Contracts\Attributes\AsProtocolPlugin;
use Alama\Arazzo\Contracts\Composition\ObservabilityContext;
use Alama\Arazzo\Contracts\Composition\ProtocolExtensionInterface;
use Alama\Arazzo\Contracts\Composition\TransportContext;
use Alama\Arazzo\Contracts\Discovery\PluginDiscovery;
use Alama\Arazzo\Contracts\Interfaces\LockManagerInterface;
use Alama\Arazzo\Contracts\Interfaces\PendingCorrelationRegistryInterface;
use Alama\Arazzo\Contracts\Interfaces\QueueDriverInterface;
use Alama\Arazzo\Runner\AsyncRunner;
use Alama\Arazzo\Runner\AsyncRunnerInterface;
use Alama\Arazzo\Runner\DefinitionStoreInterface as RunnerDefinitionStoreInterface;
use Alama\Arazzo\Runner\ExecutionStoreInterface;
use Drupal\arazzo\Queue\ArazzoQueueWorker;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Queue\QueueFactory;
use PHPArazzo\Drupal\Persistence\DrupalExecutionStore;
use PHPArazzo\Drupal\Persistence\DrupalStateStore;
use PHPArazzo\Drupal\Support\Database\ArazzoDatabase;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\UriFactoryInterface;

/**
 * Static factories wiring the php-arazzo object graph into Drupal services.
 *
 * Mirrors Alama\Arazzo\Arazzo::make() (Guzzle transport + attribute-based
 * protocol plugin discovery) but with injectable transport so tests and
 * sites can substitute implementations.
 */
final class ArazzoWiring
{
  /**
   * @return list<ProtocolExtensionInterface>
   */
  private static function protocolExtensions(): array
  {
    return array_values(array_filter(
      PluginDiscovery::instantiate(AsProtocolPlugin::class),
      static fn (object $plugin): bool => $plugin instanceof ProtocolExtensionInterface,
    ));
  }

  public static function arazzoFactory(
    ClientInterface $httpClient,
    RequestFactoryInterface $requestFactory,
    StreamFactoryInterface $streamFactory,
    UriFactoryInterface $uriFactory,
    ?PendingCorrelationRegistryInterface $correlations = NULL,
  ): ArazzoFactory {
    return new ArazzoFactory(
      transport: TransportContext::fromPsrClient(
        $httpClient,
        $requestFactory,
        $streamFactory,
        $uriFactory,
        $correlations,
      ),
      observability: ObservabilityContext::make(),
      extensions: self::protocolExtensions(),
      policies: [],
    );
  }

  public static function asyncRunner(
    ArazzoFactory $factory,
    ExecutionStoreInterface $store,
    RunnerDefinitionStoreInterface $definitions,
    QueueDriverInterface $queueDriver,
    LockManagerInterface $lockManager,
    EventDispatcherInterface $dispatcher,
  ): AsyncRunner {
    return $factory->asyncRunner()
      ->withStore($store)
      ->withDefinitions($definitions)
      ->withQueueDriver($queueDriver)
      ->withLockManager($lockManager)
      ->withEventDispatcher($dispatcher);
  }

  public static function stateStore(
    ArazzoDatabase $db,
    ClockInterface $clock,
    ConfigFactoryInterface $configFactory,
  ): DrupalStateStore {
    return new DrupalStateStore($db, $clock, self::stateTtl($configFactory));
  }

  public static function executionStore(
    ArazzoDatabase $db,
    ClockInterface $clock,
    ConfigFactoryInterface $configFactory,
  ): DrupalExecutionStore {
    return new DrupalExecutionStore($db, $clock, self::stateTtl($configFactory));
  }

  private static function stateTtl(ConfigFactoryInterface $configFactory): int
  {
    return (int) ($configFactory->get('arazzo.settings')->get('state_ttl') ?: 86400);
  }

  public static function queueWorker(
    AsyncRunnerInterface $runner,
    QueueFactory $queueFactory,
    ConfigFactoryInterface $configFactory,
  ): ArazzoQueueWorker {
    $batchSize = (int) ($configFactory->get('arazzo.settings')->get('cron_batch_size') ?: 25);

    return new ArazzoQueueWorker($runner, $queueFactory->get('arazzo_async'), $batchSize);
  }
}
