<?php

declare(strict_types=1);

namespace HiTechCloud\Reseller\Provisioning;

use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\Exception\ApiException;

/** Pays the invoice of an order/renewal from the reseller's account credit when configured. */
final class InvoicePayer
{
    public function __construct(private readonly Api $api)
    {
    }

    public function pay(OrderResult $result): OrderResult
    {
        if (!$this->api->config()->payWithCredit || $result->invoiceId === null) {
            return $result;
        }
        try {
            $this->api->post('invoice/' . $result->invoiceId . '/credit');

            return $result->withPayment(true, 'Invoice ' . $result->invoiceId . ' paid from account credit.');
        } catch (ApiException $e) {
            return $result->withPayment(false, 'Invoice ' . $result->invoiceId . ' is unpaid: ' . $e->getMessage()
                . '. Top up the balance on my.hitechcloud.vn and pay it, otherwise the service is not activated or renewed.');
        }
    }
}
