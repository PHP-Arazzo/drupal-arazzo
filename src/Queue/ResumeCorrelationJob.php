<?php

declare(strict_types=1);

namespace PHPArazzo\Drupal\Queue;

/**
 * Queue job DTO for AsyncRunner::resumeCorrelation().
 *
 * Mirrors the Laravel bridge's RunResumeCorrelationJob.
 *
 * @internal stays out of the advertised contract; not part of the public API surface
 */
final class ResumeCorrelationJob {

  /**
   * Creates a resume-correlation job payload.
   *
   * @param string $correlationId
   *   Correlation ID to resume.
   * @param array<string, mixed> $response
   *   Response payload delivered to the waiting step.
   */
  public function __construct(
    public readonly string $correlationId,
    public readonly array $response,
  ) {}

}
