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
final class ArazzoWiring {

  /**
   * Discovers protocol extension plugins via the AsProtocolPlugin attribute.
   *
   * @return list<ProtocolExtensionInterface>
   *   Discovered protocol extensions.
   */
  private static function protocolExtensions(): array {
    return array_values(array_filter(
      PluginDiscovery::instantiate(AsProtocolPlugin::class),
      static fn (object $plugin): bool => $plugin instanceof ProtocolExtensionInterface,
    ));
  }

  /**
   * Builds the ArazzoFactory composition root.
   *
   * Mirrors {@see \Alama\Arazzo\Arazzo::make()} — Guzzle-based PSR transport
   * plus attribute-discovered protocol extensions — with injectable
   * transport services so tests and sites can substitute implementations.
   *
   * @param \Psr\Http\Client\ClientInterface $httpClient
   *   PSR-18 HTTP client.
   * @param \Psr\Http\Message\RequestFactoryInterface $requestFactory
   *   PSR-17 request factory.
   * @param \Psr\Http\Message\StreamFactoryInterface $streamFactory
   *   PSR-17 stream factory.
   * @param \Psr\Http\Message\UriFactoryInterface $uriFactory
   *   PSR-17 URI factory.
   * @param \Alama\Arazzo\Contracts\Interfaces\PendingCorrelationRegistryInterface|null $correlations
   *   Pending correlation registry, or NULL to disable.
   *
   * @return \Alama\Arazzo\ArazzoFactory
   *   Configured factory instance.
   */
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

  /**
   * Builds the durable AsyncRunner on top of the wired ports.
   *
   * @param \Alama\Arazzo\ArazzoFactory $factory
   *   Composition root providing document/expression/executors.
   * @param \Alama\Arazzo\Runner\ExecutionStoreInterface $store
   *   Durable execution store.
   * @param \Alama\Arazzo\Runner\DefinitionStoreInterface $definitions
   *   Definition store.
   * @param \Alama\Arazzo\Contracts\Interfaces\QueueDriverInterface $queueDriver
   *   Queue driver for step dispatch.
   * @param \Alama\Arazzo\Contracts\Interfaces\LockManagerInterface $lockManager
   *   Lease lock manager.
   * @param \Psr\EventDispatcher\EventDispatcherInterface $dispatcher
   *   PSR-14 event dispatcher.
   *
   * @return \Alama\Arazzo\Runner\AsyncRunner
   *   Configured async runner.
   */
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

  /**
   * Builds the TTL-aware hot state store.
   *
   * @param \PHPArazzo\Drupal\Support\Database\ArazzoDatabase $db
   *   Database seam.
   * @param \Psr\Clock\ClockInterface $clock
   *   Clock.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Config factory (reads arazzo.settings state_ttl).
   *
   * @return \PHPArazzo\Drupal\Persistence\DrupalStateStore
   *   State store instance.
   */
  public static function stateStore(
    ArazzoDatabase $db,
    ClockInterface $clock,
    ConfigFactoryInterface $configFactory,
  ): DrupalStateStore {
    return new DrupalStateStore($db, $clock, self::stateTtl($configFactory));
  }

  /**
   * Builds the durable execution store.
   *
   * @param \PHPArazzo\Drupal\Support\Database\ArazzoDatabase $db
   *   Database seam.
   * @param \Psr\Clock\ClockInterface $clock
   *   Clock.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Config factory (reads arazzo.settings state_ttl).
   *
   * @return \PHPArazzo\Drupal\Persistence\DrupalExecutionStore
   *   Execution store instance.
   */
  public static function executionStore(
    ArazzoDatabase $db,
    ClockInterface $clock,
    ConfigFactoryInterface $configFactory,
  ): DrupalExecutionStore {
    return new DrupalExecutionStore($db, $clock, self::stateTtl($configFactory));
  }

  /**
   * Reads the configured state TTL in seconds.
   *
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Config factory.
   *
   * @return int
   *   TTL seconds (default 86400).
   */
  private static function stateTtl(ConfigFactoryInterface $configFactory): int {
    return (int) ($configFactory->get('arazzo.settings')->get('state_ttl') ?: 86400);
  }

  /**
   * Builds the arazzo_async queue worker.
   *
   * @param \Alama\Arazzo\Runner\AsyncRunnerInterface $runner
   *   Runner that executes claimed jobs.
   * @param \Drupal\Core\Queue\QueueFactory $queueFactory
   *   Drupal queue factory.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Config factory (reads arazzo.settings cron_batch_size).
   *
   * @return \Drupal\arazzo\Queue\ArazzoQueueWorker
   *   Queue worker instance.
   */
  public static function queueWorker(
    AsyncRunnerInterface $runner,
    QueueFactory $queueFactory,
    ConfigFactoryInterface $configFactory,
  ): ArazzoQueueWorker {
    $batchSize = (int) ($configFactory->get('arazzo.settings')->get('cron_batch_size') ?: 25);

    return new ArazzoQueueWorker($runner, $queueFactory->get('arazzo_async'), $batchSize);
  }

}
