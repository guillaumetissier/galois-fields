<?php

declare(strict_types=1);

namespace Guillaumetissier\GaloisFields\Field;

use Guillaumetissier\GaloisFields\Exception\InvalidFieldElementException;

/**
 * Implementation of prime Galois fields GF(p) where p is prime.
 * Uses simple modular arithmetic.
 */
final class PrimeField implements GaloisFieldInterface
{
    /**
     * Largest p for which (p - 1) * (p - 1) <= PHP_INT_MAX on 64-bit PHP
     * (3037000499 = floor(sqrt(PHP_INT_MAX)), so p - 1 <= 3037000499)
     */
    private const DIRECT_MULTIPLY_LIMIT = 3037000500;

    private int $prime;

    public function __construct(int $prime)
    {
        $this->prime = $prime;
    }

    public function getOrder(): int
    {
        return $this->prime;
    }

    public function getCharacteristic(): int
    {
        return $this->prime;
    }

    public function getDegree(): int
    {
        return 1;
    }

    public function isBinary(): bool
    {
        return false;
    }

    public function toAlphaPower(int $element): string
    {
        throw new \BadMethodCallException('toAlphaPower() is only available for binary extension fields GF(2^n)');
    }

    /**
     * @throws InvalidFieldElementException if $a or $b is not in 0..p-1
     */
    public function add(int $a, int $b): int
    {
        $this->assertValidElement($a);
        $this->assertValidElement($b);

        return $this->addMod($a, $b);
    }

    /**
     * @throws InvalidFieldElementException if $a or $b is not in 0..p-1
     */
    public function subtract(int $a, int $b): int
    {
        $this->assertValidElement($a);
        $this->assertValidElement($b);

        // a - b + p could overflow for very large p: avoid computing it
        return $a >= $b ? $a - $b : $a + ($this->prime - $b);
    }

    /**
     * @throws InvalidFieldElementException if $a or $b is not in 0..p-1
     */
    public function multiply(int $a, int $b): int
    {
        $this->assertValidElement($a);
        $this->assertValidElement($b);

        return $this->mulMod($a, $b);
    }

    /**
     * @throws InvalidFieldElementException if $a or $b is not in 0..p-1
     */
    public function divide(int $a, int $b): int
    {
        $this->assertValidElement($a);
        $this->assertValidElement($b);

        if ($b === 0) {
            throw new \DivisionByZeroError('Division by zero in Galois field');
        }

        return $this->multiply($a, $this->inverse($b));
    }

    /**
     * @throws InvalidFieldElementException if $element is not in 0..p-1
     */
    public function inverse(int $element): int
    {
        $this->assertValidElement($element);

        if ($element === 0) {
            throw new \DivisionByZeroError('Zero has no multiplicative inverse');
        }

        // Use extended Euclidean algorithm
        return $this->modInverse($element, $this->prime);
    }

    /**
     * @throws InvalidFieldElementException if $element is not in 0..p-1
     */
    public function power(int $element, int $exponent): int
    {
        $this->assertValidElement($element);

        if ($element === 0) {
            if ($exponent < 0) {
                // 0^(-n) = (0^-1)^n, and zero has no multiplicative inverse
                throw new \DivisionByZeroError('Zero has no multiplicative inverse');
            }

            return $exponent === 0 ? 1 : 0;
        }

        // Fermat: x^(p - 1) = 1 for every non-zero x, so the exponent only matters modulo p - 1.
        // Reducing it handles negative exponents (even PHP_INT_MIN) without negating them.
        $groupOrder = $this->prime - 1;
        $exponent %= $groupOrder;
        if ($exponent < 0) {
            $exponent += $groupOrder;
        }

        $result = 1;
        $base = $element;

        while ($exponent > 0) {
            if ($exponent % 2 === 1) {
                $result = $this->mulMod($result, $base);
            }
            $base = $this->mulMod($base, $base);
            $exponent >>= 1;
        }

        return $result;
    }

    public function isValidElement(int $element): bool
    {
        return $element >= 0 && $element < $this->prime;
    }

    /**
     * @throws InvalidFieldElementException if $element is not in 0..p-1
     */
    private function assertValidElement(int $element): void
    {
        if (!$this->isValidElement($element)) {
            throw InvalidFieldElementException::notInField($element, $this->prime);
        }
    }

    /**
     * (a + b) mod p for a, b in 0..p-1, without overflowing PHP_INT_MAX
     */
    private function addMod(int $a, int $b): int
    {
        // a + b >= p  <=>  a >= p - b, and p - b never overflows
        return $a >= $this->prime - $b ? $a - ($this->prime - $b) : $a + $b;
    }

    /**
     * (a * b) mod p for a, b in 0..p-1, without overflowing PHP_INT_MAX
     */
    private function mulMod(int $a, int $b): int
    {
        // Fast path: (p - 1)^2 fits in a 64-bit integer
        if ($this->prime <= self::DIRECT_MULTIPLY_LIMIT) {
            return ($a * $b) % $this->prime;
        }

        // Double-and-add: a * b = sum of a * 2^i for each bit i of b, every step reduced mod p
        $result = 0;
        while ($b > 0) {
            if (($b & 1) === 1) {
                $result = $this->addMod($result, $a);
            }
            $a = $this->addMod($a, $a);
            $b >>= 1;
        }

        return $result;
    }

    /**
     * Extended Euclidean algorithm to find modular inverse
     */
    private function modInverse(int $a, int $m): int
    {
        $a = $a % $m;

        $m0 = $m;
        $x0 = 0;
        $x1 = 1;

        if ($m === 1) {
            return 0;
        }

        while ($a > 1) {
            $q = intdiv($a, $m);
            $t = $m;

            $m = $a % $m;
            $a = $t;
            $t = $x0;

            $x0 = $x1 - $q * $x0;
            $x1 = $t;
        }

        if ($x1 < 0) {
            $x1 += $m0;
        }

        return $x1;
    }
}
