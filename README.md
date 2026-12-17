# An easy way to encode and decode binary data with Base93

[![Latest Stable Version](https://poser.pugx.org/cornford/base93/version.png)](https://packagist.org/packages/cornford/base93)
[![Total Downloads](https://poser.pugx.org/cornford/base93/d/total.png)](https://packagist.org/packages/cornford/base93)

Think of Base93 as a more compact alternative to Base64 for arbitrary binary data. It is a [basE91](https://base91.sourceforge.net/) style encoding using 93 printable ASCII characters, every character from `!` (0x21) to `~` (0x7E) **except the double quote `"`**. Encoded output is around 14-23% larger than the input (≈22.5% for random data), compared with 25% for Base85 and 33% for Base64.

The package provides:

- `$base93->encode`
- `$base93->decode`
- `$base93->getCharacters`
- `Base93Proxy::encode`
- `Base93Proxy::decode`
- `Base93Proxy::setCharacters`
- `Base93Proxy::getCharacters`

## Installation

Begin by installing this package through Composer:

	composer require cornford/base93

PHP 7.2 or newer is required. No extensions are needed.

## Usage

### Example

	use Cornford\Base93\Base93;

	$base93 = new Base93();

	$encoded = $base93->encode('Hello, World!'); // yOeJ#;{A0.*=gY*F
	$decoded = $base93->decode($encoded); // Hello, World!

### Encode

The `encode` method encodes a binary string into a Base93 string.

	$base93->encode(random_bytes(128));

### Decode

The `decode` method decodes a Base93 string back into a binary string. A `Base93DecodingException` is thrown if the data contains a character outside of the character set, including whitespace and line breaks.

	use Cornford\Base93\Exceptions\Base93DecodingException;

	try {
		$base93->decode($encoded);
	} catch (Base93DecodingException $exception) {
		// Invalid Base93 data.
	}

### Static Proxy

The `Base93Proxy` class provides static access to the same methods.

	use Cornford\Base93\Base93Proxy;

	$encoded = Base93Proxy::encode('Hello, World!');
	$decoded = Base93Proxy::decode($encoded);

### Custom Character Set

A custom character set can be supplied as any 93 distinct single-byte characters. The order of the characters sets the digit values, so data must be decoded with the same character set it was encoded with. A `Base93ArgumentException` is thrown for an invalid character set.

	$base93 = new Base93(['characters' => $characters]);

	Base93Proxy::setCharacters($characters);

The default character set is available as `Base93::CHARACTERS`:

	ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!#$%&()*+,-./:;<=>?@[\]^_`{|}~'

### Exceptions

All exceptions extend `Cornford\Base93\Exceptions\Base93Exception`:

- `Base93ArgumentException` - an invalid character set was supplied.
- `Base93DecodingException` - the data to decode contains an invalid character.

## How It Works

The input is read as a little-endian bit stream. While more than 13 bits are queued, the encoder takes the low 13 bits, `v`:

- if `v > 456`, those 13 bits are used;
- otherwise 14 bits are used. The value is then at most `8192 + 456 = 8648`, which still fits in two Base93 digits because `93² = 8649`.

`v` is written as two characters, `v % 93` followed by `intdiv(v, 93)`. Any remaining bits are written as one or two final characters. When decoding, the low 13 bits of each pair show whether it held 13 or 14 bits.

This is the basE91 algorithm with its constants changed (91 to 93, and 88 to 456). It is **not** compatible with basE91 encoded data.

## Testing

	composer install
	composer phpunit
	composer analyse

### License

Base93 is open-sourced software licensed under the [MIT license](http://opensource.org/licenses/MIT)
