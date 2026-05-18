<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Exception untuk domain Tokopay (gateway-level error, bukan business-level).
 *
 * Beda dengan TopupException:
 *   - TopupException = business rule violation (amount, status, saldo cap)
 *   - TokopayException = gateway error (HTTP fail, signature invalid, IP block)
 *
 * Caller bisa catch keduanya untuk handle berbeda.
 */
class TokopayException extends RuntimeException
{
    public static function httpFailed(int $status, string $body): self
    {
        return new self("Tokopay HTTP {$status}: {$body}", 502);
    }

    public static function orderRejected(string $reason): self
    {
        return new self("Tokopay order rejected: {$reason}", 422);
    }

    public static function invalidSignature(): self
    {
        return new self('Tokopay callback signature invalid', 401);
    }

    public static function unknownReference(string $reff): self
    {
        return new self("Tokopay callback unknown reff: {$reff}", 404);
    }

    public static function ipNotAllowed(string $ip): self
    {
        return new self("Tokopay callback from disallowed IP: {$ip}", 403);
    }
}
