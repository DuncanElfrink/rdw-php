<?php

declare(strict_types=1);

namespace DuncanElfrink\Rdw\Exception;

final class OngeldigKentekenException extends RdwException
{
    public static function voor(string $invoer): self
    {
        return new self(sprintf('"%s" is geen geldig Nederlands kenteken.', $invoer));
    }
}
