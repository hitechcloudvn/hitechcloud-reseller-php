<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Exception;

/** Base error. Messages are safe to show to the reseller's staff (no tokens or passwords). */
class ResellerException extends \RuntimeException
{
    /** @param array<mixed>|null $details */
    public function __construct(string $message, private readonly ?array $details = null, int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    /** @return array<mixed>|null */
    public function getDetails(): ?array
    {
        return $this->details;
    }
}
