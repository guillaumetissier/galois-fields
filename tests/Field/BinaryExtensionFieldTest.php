<?php

declare(strict_types=1);

namespace Guillaumetissier\GaloisFields\Tests\Field;

use Guillaumetissier\GaloisFields\Exception\InvalidFieldElementException;
use Guillaumetissier\GaloisFields\Field\BinaryExtensionField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BinaryExtensionFieldTest extends TestCase
{
    /**
     * @return array<string, array{int}>
     */
    public static function degreeProvider(): array
    {
        $degrees = [];
        for ($degree = 2; $degree <= 16; $degree++) {
            $degrees["GF(2^$degree)"] = [$degree];
        }

        return $degrees;
    }

    /**
     * The polynomial must be primitive: α = x generates every non-zero element,
     * so the log table holds exactly 2^n - 1 entries.
     */
    #[DataProvider('degreeProvider')]
    public function testPolynomialIsPrimitive(int $degree): void
    {
        $field = new BinaryExtensionField($degree);

        $this->assertCount($field->getOrder() - 1, $field->getLogTable());
    }

    #[DataProvider('degreeProvider')]
    public function testMultiplicationMatchesReference(int $degree): void
    {
        $field = new BinaryExtensionField($degree);
        $order = $field->getOrder();
        $polynomial = $field->getPrimitivePolynomial();

        $pairs = [[1, 3], [3, 1], [2, $order - 1], [$order - 1, $order - 1], [3, 5], [300, 400]];

        foreach ($pairs as [$a, $b]) {
            // Keep the operands inside the field, even for small fields such as GF(4)
            $a %= $order;
            $b %= $order;

            $this->assertSame(
                self::referenceMultiply($a, $b, $polynomial, $degree),
                $field->multiply($a, $b),
                "multiply($a, $b) in GF(2^$degree)"
            );
        }
    }

    #[DataProvider('degreeProvider')]
    public function testEveryNonZeroElementHasInverse(int $degree): void
    {
        $field = new BinaryExtensionField($degree);

        for ($element = 1; $element < $field->getOrder(); $element++) {
            $this->assertSame(1, $field->multiply($element, $field->inverse($element)), "element $element");
        }
    }

    #[DataProvider('dataPower')]
    public function testPower(int $degree, int $element, int $exponent, int $expected): void
    {
        $field = new BinaryExtensionField($degree);

        $this->assertSame($expected, $field->power($element, $exponent));
    }

    /**
     * @return array<string, array{int, int, int, int}>
     */
    public static function dataPower(): array
    {
        // GF(2^8) with x^8 + x^4 + x^3 + x^2 + 1 (0x11D)
        return [
            '0^0 = 1'               => [8, 0, 0, 1],
            '0^5 = 0'               => [8, 0, 5, 0],
            '5^0 = 1'               => [8, 5, 0, 1],
            '5^1 = 5'               => [8, 5, 1, 5],
            'α^8 = 0x1D'            => [8, 2, 8, 0x1D],
            'α^255 = 1'             => [8, 2, 255, 1],
            'α^-1 = 0x8E'           => [8, 2, -1, 0x8E],
            '1^-7 = 1'              => [8, 1, -7, 1],
            'GF(2^16) 0^3 = 0'      => [16, 0, 3, 0],
            'GF(2^16) α^-1 = 0x8016' => [16, 2, -1, 0x8016],
        ];
    }

    #[DataProvider('dataPowerOfZeroWithNegativeExponent')]
    public function testPowerOfZeroWithNegativeExponent(int $degree, int $exponent): void
    {
        $field = new BinaryExtensionField($degree);

        $this->expectException(\DivisionByZeroError::class);
        $field->power(0, $exponent);
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function dataPowerOfZeroWithNegativeExponent(): array
    {
        return [
            'GF(2^2) 0^-1'   => [2, -1],
            'GF(2^8) 0^-1'   => [8, -1],
            'GF(2^8) 0^-255' => [8, -255],
            'GF(2^16) 0^-3'  => [16, -3],
            'GF(2^8) 0^PHP_INT_MIN' => [8, PHP_INT_MIN],
        ];
    }

    /**
     * x^e must equal x^e' when e ≡ e' (mod 2^n - 1), even for exponents near PHP_INT_MAX / PHP_INT_MIN
     */
    #[DataProvider('dataPowerWithExtremeExponent')]
    public function testPowerWithExtremeExponent(int $degree, int $element, int $exponent, int $equivalent): void
    {
        $field = new BinaryExtensionField($degree);

        $this->assertSame($field->power($element, $equivalent), $field->power($element, $exponent));
    }

    /**
     * @return array<string, array{int, int, int, int}>
     */
    public static function dataPowerWithExtremeExponent(): array
    {
        // 2^8 ≡ 1 (mod 255), so 2^63 ≡ 2^7 = 128: PHP_INT_MAX ≡ 127 and PHP_INT_MIN = -2^63 ≡ -128 ≡ 127
        // 2^16 ≡ 1 (mod 65535), so 2^63 ≡ 2^15 = 32768: PHP_INT_MAX ≡ 32767 and PHP_INT_MIN ≡ -32768 ≡ 32767
        return [
            'GF(2^8) 2^PHP_INT_MAX'      => [8, 2, PHP_INT_MAX, 127],
            'GF(2^8) 3^PHP_INT_MAX'      => [8, 3, PHP_INT_MAX, 127],
            'GF(2^8) 3^PHP_INT_MIN'      => [8, 3, PHP_INT_MIN, 127],
            'GF(2^8) 1^PHP_INT_MIN'      => [8, 1, PHP_INT_MIN, 0],
            'GF(2^8) 0^PHP_INT_MAX'      => [8, 0, PHP_INT_MAX, 1],
            'GF(2^8) 7^(255 * 10^15)'    => [8, 7, 255 * 10 ** 15, 0],
            'GF(2^8) 7^-255'             => [8, 7, -255, 0],
            'GF(2^8) 7^-1 = 7^254'       => [8, 7, -1, 254],
            'GF(2^16) 3^PHP_INT_MAX'     => [16, 3, PHP_INT_MAX, 32767],
            'GF(2^16) 3^PHP_INT_MIN'     => [16, 3, PHP_INT_MIN, 32767],
        ];
    }

    /**
     * @param array<int, int> $arguments
     */
    #[DataProvider('dataInvalidElementIsRejected')]
    public function testInvalidElementIsRejected(int $degree, string $operation, array $arguments): void
    {
        $field = new BinaryExtensionField($degree);

        $this->expectException(InvalidFieldElementException::class);
        $field->$operation(...$arguments);
    }

    /**
     * @return array<string, array{int, string, array<int, int>}>
     */
    public static function dataInvalidElementIsRejected(): array
    {
        return [
            'GF(2^8) add(300, 1)'        => [8, 'add', [300, 1]],
            'GF(2^8) add(-1, 0)'         => [8, 'add', [-1, 0]],
            'GF(2^8) subtract(1, 256)'   => [8, 'subtract', [1, 256]],
            'GF(2^8) multiply(256, 3)'   => [8, 'multiply', [256, 3]],
            'GF(2^8) multiply(0, 256)'   => [8, 'multiply', [0, 256]],
            'GF(2^8) divide(5, 300)'     => [8, 'divide', [5, 300]],
            'GF(2^8) divide(-5, 1)'      => [8, 'divide', [-5, 1]],
            'GF(2^8) inverse(256)'       => [8, 'inverse', [256]],
            'GF(2^8) power(-1, 2)'       => [8, 'power', [-1, 2]],
            'GF(2^2) multiply(4, 1)'     => [2, 'multiply', [4, 1]],
            'GF(2^16) inverse(65536)'    => [16, 'inverse', [65536]],
        ];
    }

    #[DataProvider('dataBoundaryElementsAreAccepted')]
    public function testBoundaryElementsAreAccepted(int $degree, string $operation, int $a, int $b, int $expected): void
    {
        $field = new BinaryExtensionField($degree);

        $this->assertSame($expected, $field->$operation($a, $b));
    }

    /**
     * @return array<string, array{int, string, int, int, int}>
     */
    public static function dataBoundaryElementsAreAccepted(): array
    {
        return [
            'GF(2^8) add(0, 255)'        => [8, 'add', 0, 255, 255],
            'GF(2^8) subtract(255, 255)' => [8, 'subtract', 255, 255, 0],
            'GF(2^8) multiply(255, 1)'   => [8, 'multiply', 255, 1, 255],
            'GF(2^8) multiply(0, 255)'   => [8, 'multiply', 0, 255, 0],
            'GF(2^8) divide(0, 255)'     => [8, 'divide', 0, 255, 0],
            'GF(2^8) power(255, 0)'      => [8, 'power', 255, 0, 1],
            'GF(2^2) multiply(3, 3)'     => [2, 'multiply', 3, 3, 2],
        ];
    }

    /**
     * Shift-and-add multiplication, independent of the log/exp tables.
     */
    private static function referenceMultiply(int $a, int $b, int $polynomial, int $degree): int
    {
        $result = 0;
        while ($b !== 0) {
            if (($b & 1) !== 0) {
                $result ^= $a;
            }
            $b >>= 1;
            $a <<= 1;
            if (($a & (1 << $degree)) !== 0) {
                $a ^= $polynomial;
            }
        }

        return $result;
    }
}
