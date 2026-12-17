<?php

namespace tests\Cornford\Base93;

use Cornford\Base93\Base93;
use Cornford\Base93\Base93Proxy;
use Cornford\Base93\Contracts\EncodingInterface;
use Cornford\Base93\Exceptions\Base93ArgumentException;
use Cornford\Base93\Exceptions\Base93DecodingException;
use Cornford\Base93\Exceptions\Base93Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base93Test extends TestCase
{
    protected function tearDown(): void
    {
        Base93Proxy::setCharacters(Base93::CHARACTERS);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function knownVectors(): iterable
    {
        yield 'empty' => ['', ''];
        yield 'single byte' => ['a', 'EB'];
        yield 'two bytes' => ['ab', 'zGD'];
        yield 'hello world' => ['Hello, World!', 'yOeJ#;{A0.*=gY*F'];
        yield 'zero byte' => ["\x00", 'AA'];
        yield 'high byte' => ["\xFF", '*C'];
    }

    /**
     * @dataProvider knownVectors
     */
    #[DataProvider('knownVectors')]
    public function testEncodesKnownVectors(string $plain, string $encoded): void
    {
        $base93 = new Base93();

        self::assertSame($encoded, $base93->encode($plain));
        self::assertSame($plain, $base93->decode($encoded));
    }

    public function testRoundTripsEveryLengthFrom1To256(): void
    {
        $base93 = new Base93();

        for ($length = 1; $length <= 256; $length++) {
            $data = random_bytes($length);
            self::assertSame($data, $base93->decode($base93->encode($data)), "length $length");
        }
    }

    public function testRoundTripsAllByteValues(): void
    {
        $base93 = new Base93();
        $data = implode('', array_map('chr', range(0, 255)));

        self::assertSame($data, $base93->decode($base93->encode($data)));
    }

    public function testRoundTripsRunsOfZeroesAndOnes(): void
    {
        // Runs of zero bits exercise the 14-bit path; runs of one bits the 13-bit path.
        $base93 = new Base93();

        foreach (["\x00", "\xFF"] as $byte) {
            for ($length = 1; $length <= 64; $length++) {
                $data = str_repeat($byte, $length);
                self::assertSame($data, $base93->decode($base93->encode($data)));
            }
        }
    }

    public function testOutputUsesOnlyAlphabetCharacters(): void
    {
        $encoded = (new Base93())->encode(random_bytes(4096));

        self::assertSame(strlen($encoded), strspn($encoded, Base93::CHARACTERS));
        self::assertStringNotContainsString('"', $encoded);
    }

    public function testIsMoreCompactThanBase64(): void
    {
        $data = random_bytes(10000);

        self::assertLessThan(strlen(base64_encode($data)), strlen((new Base93())->encode($data)));
    }

    public function testDefaultAlphabetIsPrintableAsciiWithoutDoubleQuote(): void
    {
        $expected = '';
        for ($i = 0x21; $i <= 0x7E; $i++) {
            if ($i !== 0x22) {
                $expected .= chr($i);
            }
        }

        $actual = str_split(Base93::CHARACTERS);
        sort($actual);

        self::assertSame($expected, implode('', $actual));
    }

    public function testDecodeRejectsInvalidCharacter(): void
    {
        $this->expectException(Base93DecodingException::class);
        $this->expectExceptionMessage('offset 3');

        (new Base93())->decode('abc"def');
    }

    public function testDecodeRejectsWhitespace(): void
    {
        $this->expectException(Base93DecodingException::class);

        (new Base93())->decode("abc def");
    }

    public function testCustomCharacterSet(): void
    {
        $characters = strrev(Base93::CHARACTERS);
        $custom = new Base93(['characters' => $characters]);
        $data = random_bytes(512);

        $encoded = $custom->encode($data);

        self::assertNotSame((new Base93())->encode($data), $encoded);
        self::assertSame($data, $custom->decode($encoded));
    }

    public function testRejectsCharacterSetOfWrongLength(): void
    {
        $this->expectException(Base93ArgumentException::class);

        new Base93(['characters' => 'abc']);
    }

    public function testRejectsCharacterSetWithDuplicates(): void
    {
        $this->expectException(Base93ArgumentException::class);

        new Base93(['characters' => 'A' . substr(Base93::CHARACTERS, 0, 92)]);
    }

    public function testImplementsEncodingInterface(): void
    {
        self::assertInstanceOf(EncodingInterface::class, new Base93());
    }

    public function testGetCharacters(): void
    {
        $characters = strrev(Base93::CHARACTERS);

        self::assertSame(Base93::CHARACTERS, (new Base93())->getCharacters());
        self::assertSame($characters, (new Base93(['characters' => $characters]))->getCharacters());
    }

    public function testExceptionsShareBaseClass(): void
    {
        self::assertInstanceOf(Base93Exception::class, new Base93ArgumentException());
        self::assertInstanceOf(Base93Exception::class, new Base93DecodingException());
    }

    public function testProxy(): void
    {
        $data = random_bytes(128);

        self::assertSame((new Base93())->encode($data), Base93Proxy::encode($data));
        self::assertSame($data, Base93Proxy::decode(Base93Proxy::encode($data)));
    }

    public function testProxySetCharacters(): void
    {
        $data = random_bytes(128);
        $default = Base93Proxy::encode($data);

        Base93Proxy::setCharacters(strrev(Base93::CHARACTERS));

        self::assertSame(strrev(Base93::CHARACTERS), Base93Proxy::getCharacters());
        self::assertNotSame($default, Base93Proxy::encode($data));
        self::assertSame($data, Base93Proxy::decode(Base93Proxy::encode($data)));
    }

    public function testProxyGetCharactersDefault(): void
    {
        self::assertSame(Base93::CHARACTERS, Base93Proxy::getCharacters());
    }

    public function testProxySetCharactersRejectsInvalidCharacterSet(): void
    {
        $this->expectException(Base93ArgumentException::class);

        Base93Proxy::setCharacters('abc');
    }

    public function testProxyKeepsCharacterSetAfterInvalidSet(): void
    {
        Base93Proxy::setCharacters(strrev(Base93::CHARACTERS));

        try {
            Base93Proxy::setCharacters('abc');
        } catch (Base93ArgumentException $exception) {
            // Expected.
        }

        self::assertSame(strrev(Base93::CHARACTERS), Base93Proxy::getCharacters());
    }
}
