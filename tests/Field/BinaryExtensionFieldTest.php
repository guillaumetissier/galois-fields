<?php

declare(strict_types=1);

namespace Guillaumetissier\GaloisFields\Tests\Field;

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
