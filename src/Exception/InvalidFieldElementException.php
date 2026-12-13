<?php

declare(strict_types=1);

namespace Guillaumetissier\GaloisFields\Exception;

use InvalidArgumentException;

final class InvalidFieldElementException extends InvalidArgumentException
{
    public static function notInField(int $element, int $order): self
    {
        return new self(
            sprintf(
                '%d is not an element of GF(%d). Elements must be in the range 0..%d.',
                $element,
                $order,
                $order - 1
            )
        );
    }
}
