<?php

declare(strict_types=1);

namespace Guillaumetissier\GaloisFields\Tests\Field;

use Guillaumetissier\GaloisFields\Exception\InvalidFieldElementException;
use Guillaumetissier\GaloisFields\Field\PrimeField;
use Guillaumetissier\GaloisFields\GaloisField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PrimeFieldTest extends TestCase
{
    public function testGF7Properties(): void
    {
        $gf = new GaloisField(7);

        $this->assertSame(7, $gf->getOrder());
        $this->assertSame(7, $gf->getCharacteristic());
        $this->assertSame(1, $gf->getDegree());
    }

    public function testGF7Operations(): void
    {
        $gf = new GaloisField(7);

        // Addition
        $this->assertSame(5, $gf->add(3, 2));
        $this->assertSame(1, $gf->add(5, 3)); // (5 + 3) mod 7 = 1

        // Multiplication
        $this->assertSame(6, $gf->multiply(2, 3));
        $this->assertSame(1, $gf->multiply(5, 3)); // (5 * 3) mod 7 = 1

        // Subtraction
        $this->assertSame(1, $gf->subtract(3, 2));
        $this->assertSame(5, $gf->subtract(2, 4)); // (2 - 4) mod 7 = 5
    }

    public function testGF7Inverse(): void
    {
        $gf = new GaloisField(7);

        // Test all non-zero elements
        for ($x = 1; $x < 7; $x++) {
            $inv = $gf->inverse($x);
            $this->assertSame(1, $gf->multiply($x, $inv), "Failed for x=$x");
        }
    }

    public function testGF11Operations(): void
    {
        $gf = new GaloisField(11);

        $this->assertSame(11, $gf->getOrder());
        $this->assertSame(8, $gf->add(5, 3));
        $this->assertSame(1, $gf->add(7, 5)); // (7 + 5) mod 11 = 12 mod 11 = 1
    }

    public function testGF13Multiplication(): void
    {
        $gf = new GaloisField(13);

        $this->assertSame(12, $gf->multiply(3, 4));
        $this->assertSame(1, $gf->multiply(5, 8)); // (5 * 8) mod 13 = 40 mod 13 = 1
    }

    public function testDivision(): void
    {
        $gf = new GaloisField(11);

        $a = 7;
        $b = 3;

        $quotient = $gf->divide($a, $b);

        // Verify: quotient * b = a (mod 11)
        $this->assertSame($a, $gf->multiply($quotient, $b));
    }

    public function testPower(): void
    {
        $gf = new GaloisField(7);

        $this->assertSame(1, $gf->power(3, 0));
        $this->assertSame(3, $gf->power(3, 1));
        $this->assertSame(2, $gf->power(3, 2)); // 9 mod 7 = 2
        $this->assertSame(6, $gf->power(3, 3)); // 27 mod 7 = 6
    }

    public function testFermatLittleTheorem(): void
    {
        $gf = new GaloisField(7);

        // For prime p and any a not divisible by p: a^(p-1) ≡ 1 (mod p)
        for ($a = 1; $a < 7; $a++) {
            $this->assertSame(1, $gf->power($a, 6), "Failed for a=$a");
        }
    }

    /**
     * @param array<int, int> $arguments
     */
    #[DataProvider('dataInvalidElementIsRejected')]
    public function testInvalidElementIsRejected(string $operation, array $arguments): void
    {
        $gf = new GaloisField(7);

        $this->expectException(InvalidFieldElementException::class);
        $gf->$operation(...$arguments);
    }

    /**
     * @return array<string, array{string, array<int, int>}>
     */
    public static function dataInvalidElementIsRejected(): array
    {
        return [
            'add(7, 1)'        => ['add', [7, 1]],
            'add(-1, 0)'       => ['add', [-1, 0]],
            'subtract(1, 9)'   => ['subtract', [1, 9]],
            'multiply(-2, 3)'  => ['multiply', [-2, 3]],
            'divide(1, 7)'     => ['divide', [1, 7]],
            'divide(8, 1)'     => ['divide', [8, 1]],
            'inverse(7)'       => ['inverse', [7]],
            'inverse(-3)'      => ['inverse', [-3]],
            'power(-3, 1)'     => ['power', [-3, 1]],
            'power(10, -1)'    => ['power', [10, -1]],
        ];
    }

    #[DataProvider('dataBoundaryElementsAreAccepted')]
    public function testBoundaryElementsAreAccepted(string $operation, int $a, int $b, int $expected): void
    {
        $gf = new GaloisField(7);

        $this->assertSame($expected, $gf->$operation($a, $b));
    }

    /**
     * @return array<string, array{string, int, int, int}>
     */
    public static function dataBoundaryElementsAreAccepted(): array
    {
        return [
            'add(0, 6)'      => ['add', 0, 6, 6],
            'add(6, 6)'      => ['add', 6, 6, 5],
            'subtract(0, 6)' => ['subtract', 0, 6, 1],
            'multiply(6, 6)' => ['multiply', 6, 6, 1],
            'divide(0, 6)'   => ['divide', 0, 6, 0],
            'power(6, -1)'   => ['power', 6, -1, 6],
        ];
    }

    #[DataProvider('dataPowerWithExtremeExponent')]
    public function testPowerWithExtremeExponent(int $prime, int $element, int $exponent, int $expected): void
    {
        $field = new PrimeField($prime);

        $this->assertSame($expected, $field->power($element, $exponent));
    }

    /**
     * @return array<string, array{int, int, int, int}>
     */
    public static function dataPowerWithExtremeExponent(): array
    {
        // In GF(7), exponents only matter modulo 6.
        // 2^63 ≡ 2 (mod 6), so PHP_INT_MAX ≡ 1 and PHP_INT_MIN ≡ -2 ≡ 4.
        return [
            'GF(7) 3^PHP_INT_MAX = 3^1'   => [7, 3, PHP_INT_MAX, 3],
            'GF(7) 3^PHP_INT_MIN = 3^4'   => [7, 3, PHP_INT_MIN, 4],
            'GF(7) 3^-1'                  => [7, 3, -1, 5],
            'GF(7) 1^PHP_INT_MIN'         => [7, 1, PHP_INT_MIN, 1],
            'GF(7) 0^PHP_INT_MAX'         => [7, 0, PHP_INT_MAX, 0],
            'GF(7) 0^0'                   => [7, 0, 0, 1],
            'GF(2) 1^PHP_INT_MIN'         => [2, 1, PHP_INT_MIN, 1],
            'GF(2^61-1) 2^-1 = 2^60'      => [2305843009213693951, 2, -1, 1 << 60],
            // 2 has order 61 modulo 2^61 - 1, and -2^63 ≡ -8 ≡ 53 (mod 61) since 2^60 ≡ 1 (mod 61)
            'GF(2^61-1) 2^PHP_INT_MIN'    => [2305843009213693951, 2, PHP_INT_MIN, 1 << 53],
        ];
    }

    #[DataProvider('dataPowerOfZeroWithNegativeExponent')]
    public function testPowerOfZeroWithNegativeExponent(int $prime, int $exponent): void
    {
        $field = new PrimeField($prime);

        $this->expectException(\DivisionByZeroError::class);
        $field->power(0, $exponent);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function dataPowerOfZeroWithNegativeExponent(): array
    {
        return [
            'GF(7) 0^-1'          => [7, -1],
            'GF(7) 0^PHP_INT_MIN' => [7, PHP_INT_MIN],
        ];
    }

    /**
     * @param array<int, int> $arguments
     */
    #[DataProvider('dataLargePrimeArithmetic')]
    public function testLargePrimeArithmetic(int $prime, string $operation, array $arguments, int $expected): void
    {
        $field = new PrimeField($prime);

        $this->assertSame($expected, $field->$operation(...$arguments));
    }

    /**
     * Primes whose products (and for P63 sums) exceed PHP_INT_MAX
     *
     * @return array<string, array{int, string, array<int, int>, int}>
     */
    public static function dataLargePrimeArithmetic(): array
    {
        $p32 = 4294967311;          // 2^32 + 15
        $p61 = 2305843009213693951; // 2^61 - 1 (Mersenne prime)
        $p63 = 9223372036854775783; // largest prime below 2^63

        return [
            'GF(7) multiply(6, 6), fast path' => [7, 'multiply', [6, 6], 1],
            'GF(2^32+15) multiply(p-1, p-1)'  => [$p32, 'multiply', [$p32 - 1, $p32 - 1], 1],
            'GF(2^32+15) multiply(p-1, 2)'    => [$p32, 'multiply', [$p32 - 1, 2], $p32 - 2],
            'GF(2^32+15) power(p-1, 2)'       => [$p32, 'power', [$p32 - 1, 2], 1],
            'GF(2^32+15) power(2, p-1)'       => [$p32, 'power', [2, $p32 - 1], 1],
            'GF(2^61-1) multiply(2^60, 2)'    => [$p61, 'multiply', [1 << 60, 2], 1],
            'GF(2^61-1) inverse(2)'           => [$p61, 'inverse', [2], 1 << 60],
            'GF(2^61-1) power(3, p-1)'        => [$p61, 'power', [3, $p61 - 1], 1],
            'GF(P63) add(p-1, p-1)'           => [$p63, 'add', [$p63 - 1, $p63 - 1], $p63 - 2],
            'GF(P63) subtract(0, p-1)'        => [$p63, 'subtract', [0, $p63 - 1], 1],
            'GF(P63) multiply(p-1, p-1)'      => [$p63, 'multiply', [$p63 - 1, $p63 - 1], 1],
            'GF(P63) divide(1, p-1)'          => [$p63, 'divide', [1, $p63 - 1], $p63 - 1],
            'GF(P63) power(p-1, 3)'           => [$p63, 'power', [$p63 - 1, 3], $p63 - 1],
        ];
    }
}
