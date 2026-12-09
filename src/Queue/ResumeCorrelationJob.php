<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Queue;

/**
 * Queue job DTO for AsyncRunner::resumeCorrelation(), mirroring the Laravel
 * bridge's RunResumeCorrelationJob.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class ResumeCorrelationJob
{
  /**
   * @param  array<string, mixed>  $response
   */
  public function __construct(
    public readonly string $correlationId,
    public readonly array $response,
  ) {}
}
