<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Provisioning;

/** Result of POST /order/{product_id} or POST /domain/order. */
final class OrderResult
{
    /**
     * @param list<array<string, mixed>> $items
     * @param array<mixed> $raw
     */
    public function __construct(
        public readonly ?string $orderNumber,
        public readonly ?int $invoiceId,
        public readonly array $items,
        public readonly bool $invoicePaid,
        public readonly ?string $paymentNote,
        public readonly array $raw,
    ) {
    }

    /** @param array<mixed> $raw */
    public static function fromResponse(array $raw, bool $invoicePaid = false, ?string $paymentNote = null): self
    {
        $items = [];
        foreach ((array) ($raw['items'] ?? []) as $item) {
            if (is_array($item)) {
                $items[] = $item;
            }
        }
        $invoice = $raw['invoice_id'] ?? null;

        return new self(
            isset($raw['order_num']) ? (string) $raw['order_num'] : (isset($raw['order_id']) ? (string) $raw['order_id'] : null),
            ($invoice === null || $invoice === '' || (int) $invoice === 0) ? null : (int) $invoice,
            $items,
            $invoicePaid,
            $paymentNote,
            $raw,
        );
    }

    /** Upstream id of the first created item (service id or domain id), or null. */
    public function firstItemId(): ?int
    {
        foreach ($this->items as $item) {
            if (isset($item['id']) && (int) $item['id'] > 0) {
                return (int) $item['id'];
            }
        }

        return null;
    }

    public function withPayment(bool $paid, ?string $note): self
    {
        return new self($this->orderNumber, $this->invoiceId, $this->items, $paid, $note, $this->raw);
    }
}
