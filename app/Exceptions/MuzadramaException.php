<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Domain exception for the Muzadrama VIP bot module.
 *
 * Caller (webhook controller, bot handler) catches this to translate into
 * HTTP 422 or a Telegram error message. Factory methods produce log-friendly
 * messages so failures can be diagnosed straight from the application log.
 */
class MuzadramaException extends RuntimeException
{
    public static function bukanPending(string $status): self
    {
        return new self(
            "Only pending VIP payments can be processed. Current status: {$status}."
        );
    }

    public static function paymentNotFound(string $referenceId): self
    {
        return new self("VIP payment not found for reference {$referenceId}.");
    }

    public static function gatewayFailed(string $detail): self
    {
        return new self("Payment gateway error: {$detail}");
    }

    public static function paketInvalid(int $hari): self
    {
        return new self("Invalid VIP package duration: {$hari} days.");
    }
}
