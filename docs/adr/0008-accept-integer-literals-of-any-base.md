# Accept integer literals of any base without requiring PHPStan 2.4.0

The decoder used to reject every number literal that PHP and PHPStan could read differently. Since phpdoc-parser
2.4.2, which PHPStan 2.4.0 bundles, PHPStan reads hexadecimal, binary, octal, and leading-zero integers like PHP. So the
decoder now accepts them, and integer range bounds with a plus sign too (decided on 2026-12-09). It does not require
PHPStan 2.4.0. [Number literals](../types.md#number-literals) tells users of older versions to write these integers
in decimal.

## Measurements

Measured on 2026-12-09 by dumping the types of `@param` tags:

| Literal | PHP | PHPStan 1.12.34, 2.0.0, 2.3.7 | PHPStan 2.4.0 |
|---|---|---|---|
| `0x10`, `0b101`, `0o17` | 16, 5, 15 | 0 | 16, 5, 15 |
| `052` | 42 | 52 | 42 |
| `-0x10` | −16 | 0 | −16 |
| `int<0x10, max>` | – | `int<0, max>` | `int<16, max>` |
| `+5`, `int<+5, max>` | 5 | 5, `int<5, max>` | 5, `int<5, max>` |
| `089` | syntax error | 89 | 89 |
| `9223372036854775808` | float | `PHP_INT_MAX` | `PHP_INT_MAX` |
| `0x8000000000000000` | float | 0 | `PHP_INT_MAX` |
| `1e999` | `INF` | `INF` | `INF` |

PHPStan 2.4.0 was released on 2026-12-04. Psalm 6.21.4 reports all prefixed and leading-zero integers, and `+5`, as
invalid docblock types.

With `@param 0x10 $flag` on a constructor, PHPStan 2.3.7 reports `new Foo(16)` ("expects 0, 16 given") and
`$foo->flag === 16` ("will always evaluate to false"). So older versions usually show the difference as errors. It
stays silent only where code passes the value on without building the object or comparing it.

## Considered options

- **Keep rejecting them.** This is safe with every PHPStan version, but rejects literals that PHP and PHPStan 2.4.0
  read alike, and `int<+5, max>`, which every version reads alike.
- **Accept only plus-sign bounds.** This is just as safe, but keeps the other restrictions.
- **Accept them and conflict with `phpstan/phpstan <2.4.0`.** This closes the gap, but would also block installing the
  package for anyone on an older PHPStan, even if they never write these literals.

## Consequences

- Integers beyond PHP's range, `089`, floats that do not fit, and range bounds that are not integers are still
  rejected. `tests/Parity/NumberLiterals.php` lists them.
- A user on PHPStan before 2.4.0 who writes `0x10` gets a field that PHPStan checks against 0, while the decoder accepts
  16.
