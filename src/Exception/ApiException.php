<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Exception;

/** The User API answered with an error (HTTP status >= 400 or an "error" list in a 200 body). */
final class ApiException extends ResellerException
{
    /** @param array<mixed>|null $details */
    public function __construct(string $message, private readonly int $status = 0, ?array $details = null, ?\Throwable $previous = null)
    {
        parent::__construct($message, $details, $status, $previous);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function isOteNotSimulated(): bool
    {
        $errors = (array) ($this->getDetails()['error'] ?? []);

        return in_array('ote_not_simulated', $errors, true);
    }
}
