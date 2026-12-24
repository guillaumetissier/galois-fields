# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.12] - 2026-12-24

### Changed
- **`guillaumetissier/bit-string` 2.x is now accepted**, in addition to 1.x (`^1.0 || ^2.0`). The API and the behavior of this library are the same with both versions
- Security: `SECURITY.md` (1.x supported, private reporting through GitHub), Dependabot updates for the Composer
  dependencies and the GitHub Actions, and a `composer audit` step in CI. The actions are pinned to commit hashes, with
  `actions/checkout` 7 instead of 4.
- Development: PHPStan 2 and PHP_CodeSniffer 4 are accepted, in addition to PHPStan 1 and PHP_CodeSniffer 3

## [1.3.11] - 2026-12-13

### Fixed
- **`PolynomialArithmetic::interpolate()` input validation**
  - Every abscissa and ordinate is now checked up front and must be an element of the field, otherwise `InvalidFieldElementException` is thrown; with a single point or only zero ordinates, an invalid abscissa such as `8` in GF(7) used to be accepted silently
  - Points are now paired by position, whatever the array keys; arrays with keys other than `0..n-1` (e.g. after `array_filter()`) used to raise a `TypeError`

### Added
- Tests `testInterpolateRejectsValueOutsideField` and `testInterpolatePairsPointsByPosition` in `PolynomialArithmeticTest`

## [1.3.10] - 2026-12-13

### Fixed
- **Polynomial equality**: `equals()` now also compares the fields (by order, like the field check of the arithmetic methods)
  - `[1, 2]` over GF(7) was considered equal to `[1, 2]` over GF(256)
- **Polynomial coefficient validation**: `Polynomial` and `PolynomialImmutable` (constructor, `fromCoefficients()`, `constant()`, `monomial()`, `setCoefficients()`, `setCoefficientAt()`) now throw `InvalidFieldElementException` when a coefficient is not an element of the field
  - Out-of-range coefficients were stored as is: `[7, 1]` over GF(7) kept degree 1 instead of being rejected, and `equals()` / `degree()` gave inconsistent results
  - On error, `setCoefficients()` and `setCoefficientAt()` leave the polynomial unchanged
- **Coefficient arrays with arbitrary keys** (e.g. after `array_filter()`) are now re-indexed instead of triggering "Undefined array key" warnings

### Changed
- `PolynomialConverterTest::testToBinaryStringRejectsCoefficientOutsideField` now builds its polynomials over a larger field than the converter's, since a polynomial can no longer hold coefficients outside its own field

### Added
- Tests `testEqualsComparesFields`, `testFromCoefficientsRejectsInvalidCoefficient` and `testFromCoefficientsReindexesKeys` in `PolynomialImmutableTest`
- Tests `testSetCoefficientsRejectsInvalidCoefficient` and `testSetCoefficientAtRejectsInvalidValue` in `PolynomialTest`

## [1.3.9] - 2026-12-13

### Fixed
- **`PolynomialConverter` input validation**
  - `fromBinaryString()` (and `fromBitString()`) now throw `InvalidArgumentException` when the string contains characters other than `0` and `1`; `bindec()` used to ignore them silently, e.g. `'0000002z'` was read as the zero polynomial
  - `toBinaryString()` (and `toBitString()`) now throw `InvalidFieldElementException` when a coefficient is not an element of the field; a coefficient such as `300` in GF(2^8) used to produce a 9-bit codeword, shifting every following codeword
  - Leading zero codewords are still dropped by a round trip, as before (a polynomial does not keep leading zero coefficients)

### Added
- Tests `testFromBinaryStringRejectsInvalidCharacters` and `testToBinaryStringRejectsCoefficientOutsideField` in `PolynomialConverterTest`

## [1.3.8] - 2026-12-13

### Fixed
- **Huge and extreme exponents in `power()`**: both field types now reduce the exponent modulo the order of the multiplicative group (`2^n - 1` or `p - 1`) before computing
  - `BinaryExtensionField::power()` computed `log * exponent`, which overflowed for large exponents: in GF(256), `power(3, intdiv(PHP_INT_MAX, 10))` returned `95` instead of `193`, and `power(3, PHP_INT_MIN)` returned `1`
  - Both `BinaryExtensionField::power()` and `PrimeField::power()` negated negative exponents, which overflows for `PHP_INT_MIN`; negative exponents are now handled by the same reduction
  - `power(0, $exponent)` with a negative exponent still throws `DivisionByZeroError` in both field types

### Added
- Tests `testPowerWithExtremeExponent` in `BinaryExtensionFieldTest` and `PrimeFieldTest`, and `testPowerOfZeroWithNegativeExponent` in `PrimeFieldTest`

## [1.3.7] - 2026-12-13

### Fixed
- **Integer overflow in large prime fields**: `PrimeField` arithmetic is now correct for every prime that fits in a 64-bit PHP integer
  - For p > 3037000500, `a * b` exceeded `PHP_INT_MAX` before the reduction modulo p, so `multiply()` and `power()` returned wrong results, e.g. in GF(4294967311): `multiply(p-1, p-1)` returned `4294966891` instead of `1`
  - Multiplication now uses double-and-add modular multiplication for these primes; smaller primes keep the direct (faster) computation
  - `add()` and `subtract()` no longer compute `a + b` or `a - b + p`, which could overflow for p > 2^62

### Added
- Test `testLargePrimeArithmetic` in `PrimeFieldTest`, with primes 2^32 + 15, 2^61 - 1 and 9223372036854775783

## [1.3.6] - 2026-12-13

### Fixed
- **Binary field input validation**: `BinaryExtensionField::add()`, `subtract()`, `multiply()`, `divide()`, `inverse()` and `power()` now throw `InvalidFieldElementException` when an argument is not an element of GF(2^n), i.e. not in `0..2^n-1`
  - Out-of-range values previously gave wrong results with only a PHP warning, e.g. in GF(256): `multiply(256, 3)` returned `3`, `inverse(256)` returned `1`, `divide(5, 300)` returned `5`, `add(300, 1)` returned `301`
  - Prime fields and binary extension fields now reject invalid elements the same way (see 1.3.5)
  - `GaloisFieldInterface` documents the exception on every arithmetic method
  - The exponent of `power()` is not restricted

### Added
- Tests `testInvalidElementIsRejected` and `testBoundaryElementsAreAccepted` in `BinaryExtensionFieldTest`

## [1.3.5] - 2026-12-13

### Fixed
- **Prime field input validation**: `PrimeField::add()`, `subtract()`, `multiply()`, `divide()`, `inverse()` and `power()` now throw `InvalidFieldElementException` when an argument is not an element of GF(p), i.e. not in `0..p-1`
  - Out-of-range values previously gave wrong results without any error, e.g. in GF(7): `inverse(7)` returned `1` (7 ≡ 0 has no inverse), `inverse(-3)` returned `1` instead of `2`, `subtract(1, 9)` returned `-1`, `divide(1, 7)` returned `1`
  - Callers that passed values outside `0..p-1` must now reduce them modulo p first
  - The exponent of `power()` is not restricted

### Added
- `InvalidFieldElementException` (extends `InvalidArgumentException`)
- Tests `testInvalidElementIsRejected` and `testBoundaryElementsAreAccepted` in `PrimeFieldTest`

## [1.3.4] - 2026-12-13

### Fixed
- **Zero to a negative power in GF(2^n)**: `BinaryExtensionField::power(0, $exponent)` with `$exponent < 0` now throws `DivisionByZeroError`
  - It previously returned `0`, although zero has no multiplicative inverse
  - `PrimeField` already threw `DivisionByZeroError`: both field types now behave the same
  - `GaloisFieldInterface::power()` documents the exception

### Added
- Tests `testPower` and `testPowerOfZeroWithNegativeExponent` in `BinaryExtensionFieldTest`

## [1.3.3] - 2026-12-12

### Fixed
- **Mutable polynomial normalization**: `Polynomial::add()`, `sub()` and `scalarMul()` now remove leading zero coefficients
  - Previously `(x + 2) + (x + 3)` in GF(2^8) gave `[0, 1]` with `degree() === 1` instead of the constant `1`
  - `$p->sub($p)` was not recognized as zero (`isZero()` returned `false`), `equals()` failed, and using such a polynomial as a divisor threw `DivisionByZeroError`
  - The fix lives in `AbstractPolynomial`, so `PolynomialImmutable` (which was already correct) and `Polynomial` share the same behavior

### Added
- **Continuous integration**: GitHub Actions workflow (`.github/workflows/tests.yml`) run on every pull request and on every push to `main`
  - PHPUnit on PHP 8.1, 8.2, 8.3, 8.4 and 8.5 with the highest allowed dependencies
  - PHPUnit on PHP 8.1 with the lowest dependencies allowed by `composer.json` (`--prefer-lowest`)
  - PHPStan (level max) and PHPCS (PSR-12)
- Regression tests in `PolynomialTest` for additions and subtractions whose leading terms cancel out

## [1.3.2] - 2026-12-12

### Fixed
- **GF(2^16) arithmetic**: the polynomial used for GF(65536) is now primitive
  - `0x1002B` (x^16 + x^5 + x^3 + x + 1) was replaced by `0x1002D` (x^16 + x^5 + x^3 + x^2 + 1)
  - The old polynomial only generated 21845 of the 65535 non-zero elements, so the log/exp tables were incomplete and `multiply()`, `divide()` and `inverse()` returned wrong results (e.g. `multiply(3, 1)` returned `1`)
  - Element values computed in GF(2^16) with earlier versions are not compatible with this version

### Added
- `BinaryExtensionFieldTest`: checks for every field GF(2^2) to GF(2^16) that the log table is complete, that multiplication matches a reference implementation, and that every non-zero element has an inverse

## [1.3.1] - 2025-02-04

### Fixed
- **Polynomial field validation**: `assertSameField()` now correctly compares fields by order instead of object identity
  - Two distinct `GaloisField(256)` instances are now recognized as equivalent
  - Fixes issue where polynomials from different field instances (but same order) would incorrectly throw `InvalidArgumentException`

## [1.3.0] - 2025-02-03

### Added
- **BitString-Polynomial conversion support**: Polynomials can be converted to BitString and vice versa
  - `PolynomialConverter` — Convert to/from BitString / binary strings

## [1.2.0] - 2025-02-03

### Added
- **Polynomial support**: Polynomials with coefficients in any Galois field
  - `PolynomialInterface` — shared contract between mutable and immutable variants
  - `PolynomialImmutable` — every operation returns a new instance 
  - `Polynomial` — in-place operations with fluent chaining
  - `PolynomialFormatter` — string representation extracted into its own class (SRP)
  - `PolynomialArithmetic` — higher-level operations: GCD, Lagrange interpolation, formal derivative

#### PolynomialImmutable / Polynomial
- Factory methods: `fromCoefficients()`, `zero()`, `one()`, `constant()`, `monomial()`
- Arithmetic: `add()`, `sub()`, `mul()`, `scalarMul()`
- Euclidean division: `divmod()` → `[quotient, remainder]`, `div()`, `mod()`
- Evaluation: `evaluate(int $x)` using Horner's method (O(n))
- Comparison: `equals()`
- `Polynomial` additionally exposes setters: `setCoefficients()`, `setCoefficientAt()`

#### PolynomialFormatter
- `toString()` — human-readable representation: `"5x^2 + 3x + 7"`
  - Leading coefficient 1 is omitted (`x^2`), zero coefficients are skipped
- `toAlphaString()` — α^n notation for coefficients: `"α^25x^2 + α^1x + 1"`
  - Restricted to GF(2^n) fields, throws `BadMethodCallException` otherwise
- Works on any `PolynomialInterface` implementation (mutable or immutable)

#### PolynomialArithmetic
- `gcd(PolynomialInterface, PolynomialInterface): PolynomialImmutable`
  - Euclidean algorithm, result is monic (leading coefficient = 1)
  - Never mutates the input arguments (copies to immutable internally)
- `areCoprime(): bool`
- `multiEvaluate(PolynomialInterface, array $points): array`
- `interpolate(array $xs, array $ys): PolynomialImmutable`
  - Lagrange interpolation, unique polynomial of degree < n passing through the given points
- `derivative(PolynomialInterface): PolynomialImmutable`
  - Correct formal derivative in characteristic p (terms x^(kp) vanish)
  - In GF(2^n) in particular: all even-degree terms disappear

### Technical Details
- Coefficients are stored in descending order: `[a_n, ..., a_1, a_0]`
- Automatic normalization: leading zeros are stripped at construction time
- `Polynomial::divmod()` returns `[new quotient, $this mutated as remainder]` — consistent with mutable semantics
- `PolynomialImmutable::divmod()` returns two new instances
- `PolynomialArithmetic` is agnostic to the concrete input type: mutable and immutable polynomials can be mixed freely
- All polynomials validate that operands belong to the same field (`assertSameField`)

## [1.1.0] - 2025-02-02

### Added
- **Discrete Logarithm Method**: `log(int $element): int`
  - Returns the power n such that α^n = element
  - Essential for converting elements to their exponential representation
  - Example: `log(4)` returns `2` (because α^2 = 4)
  - Throws `InvalidArgumentException` for 0 (logarithm undefined)
- **Exponential Method**: `exp(int $power): int`
  - Returns the element α^power
  - Handles negative powers (α^-1 = α^254 in GF(256))
  - Automatic normalization for powers outside [0, order-2]
  - Example: `exp(5)` returns the element corresponding to α^5
- **Alpha Power Representation**: Enhanced symbolic notation for GF(2^n) elements
  - `toAlphaPower(int $element): string` - Convert element to α^n notation (e.g., 4 → "α^2")
  - `fromAlphaPower(string $alphaPower): int` - Convert α^n string to integer element (BREAKING: now accepts string)
  - Handles special cases: 0 → "0", 1 → "1" (canonical form α^0)
  - Multiple input formats supported: `'α^5'`, `'a^5'`, `'alpha^5'`
- **AlphaPowerTest**: Comprehensive test suite for alpha power conversion
  - Round-trip conversion tests
  - Cyclic property verification (α^255 = α^0 = 1 in GF(256))
  - Multiplication and inverse in alpha notation
  - Edge cases: negative powers, powers > order-1
  - UTF-8 handling tests for Greek alpha character
  - Tests for multiple input formats
- **examplesAlpha.php**: Demonstration file showing:
  - Element conversion to/from alpha notation
  - New `log()` and `exp()` methods usage
  - Why alpha powers simplify multiplication (α^a × α^b = α^(a+b))
  - Multiplication tables in alpha notation
  - Cyclic group properties

### Technical Details
- Alpha notation only available for binary extension fields GF(2^n)
- Canonical representation: always uses smallest positive power [0, order-2]
- Example: `toAlphaPower(1)` returns `"α^0"`, not `"α^255"`
- Logarithm table is used for efficient conversion
- `log()` and `exp()` are inverse operations: `exp(log(x)) = x`
- Clear separation of concerns:
  - `log()`/`exp()`: int ↔ int conversions (mathematical operations)
  - `toAlphaPower()`/`fromAlphaPower()`: int ↔ string conversions (symbolic representation)

## [1.0.0] - 2025-02-02

### Added
- Initial release of Galois Fields PHP library
- **Prime Fields (GF(p))**: Complete implementation for any prime p
    - Modular arithmetic operations
    - Extended Euclidean algorithm for multiplicative inverse
    - Efficient exponentiation with binary method
- **Binary Extension Fields (GF(2^n))**: Implementation for n = 2 to 16
    - Logarithm and exponential table construction
    - XOR-based addition (characteristic 2)
    - Efficient multiplication using log tables
    - Support for primitive polynomials up to degree 16
- **Primitive Polynomials Storage**:
    - GF(2^n) for n = 2..16 (hexadecimal format)
    - GF(3^n), GF(5^n), GF(7^n) (array format, reserved for future use)
- **Factory Pattern**: Automatic field instantiation based on order
    - Validates that order is a prime power (p^n)
    - Factorizes order into prime and exponent
    - Creates appropriate field implementation
- **Complete Field Operations**:
    - Addition and subtraction
    - Multiplication and division
    - Multiplicative inverse
    - Exponentiation
    - Element validation
- **Comprehensive Test Suite**:
    - GF256Test: Tests for GF(256) used in QR codes
    - PrimeFieldTest: Tests for various prime fields (GF(7), GF(11), GF(13))
    - GaloisFieldFactoryTest: Tests for factory and field creation
    - OriginalAlgorithmTest: Validation of table construction algorithm
    - All field axioms verified (associativity, commutativity, distributivity)
- **Type Safety**:
    - PHP 8.1+ with strict types
    - PHPStan level max compliance
    - Full type annotations for all methods
    - Proper PHPDoc for complex return types
- **Documentation**:
    - Comprehensive README.md with examples
    - QUICKSTART.md for rapid onboarding
    - Mathematical background and references
    - Inline code documentation
    - Usage examples for QR codes and cryptography
- **Development Tools**:
    - PHPUnit configuration
    - PHPStan configuration
    - PHP_CodeSniffer setup
    - Composer scripts for testing and linting
    - .gitignore for common files

### Technical Details
- **Supported Fields**: GF(p) for any prime p, GF(2^n) for n=2..16
- **Performance**: O(1) operations using precomputed logarithm tables for GF(2^n)
- **Standards**: PSR-4 autoloading, PSR-12 code style
- **PHP Version**: Requires PHP 8.1 or higher
- **Dependencies**: PHPUnit 10.x for testing, PHPStan 1.x for static analysis

### Known Limitations
- Extension fields GF(p^n) where p > 2 are not yet implemented
- Maximum supported binary field is GF(2^16) = GF(65536)
- Polynomial arithmetic over fields not yet available
- Reed-Solomon encoding/decoding not yet implemented

### Use Cases
- QR code error correction (GF(256))
- AES cryptography operations
- Reed-Solomon codes for data recovery
- CRC checksums and error detection
- Computer algebra systems
- Coding theory applications

[1.0.0]: https://github.com/guillaumetissier/galois-fields/releases/tag/v1.0.0