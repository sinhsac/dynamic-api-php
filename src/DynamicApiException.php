<?php
declare(strict_types=1);

namespace DynamicApi;

use RuntimeException;

class DynamicApiException extends RuntimeException
{
    private int $statusCode;
    /** @var array<string, mixed> */
    private array $details;
    private ?int $retryAfter;

    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        string $message,
        int $statusCode = 0,
        array $details = [],
        ?int $retryAfter = null,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
        $this->statusCode = $statusCode;
        $this->details = $details;
        $this->retryAfter = $retryAfter;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }

    public function isUnauthorized(): bool
    {
        return $this->statusCode === 401;
    }

    public function isForbidden(): bool
    {
        return $this->statusCode === 403;
    }

    public function isNotFound(): bool
    {
        return $this->statusCode === 404;
    }

    public function isValidationError(): bool
    {
        return $this->statusCode === 400 || $this->statusCode === 422;
    }

    public function isRateLimited(): bool
    {
        return $this->statusCode === 429;
    }
}
