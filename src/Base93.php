<?php

namespace Cornford\Base93;

use Cornford\Base93\Contracts\EncodingInterface;
use Cornford\Base93\Exceptions\Base93ArgumentException;
use Cornford\Base93\Exceptions\Base93DecodingException;

class Base93 implements EncodingInterface
{
    /**
     * Every printable ASCII character (0x21-0x7E) except the double quote.
     */
    public const CHARACTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz'
        . '0123456789!#$%&()*+,-./:;<=>?@[\\]^_`{|}~\'';

    private const BASE = 93;

    private const BITS_13_MASK = 8191;
    private const BITS_14_MASK = 16383;

    /**
     * Largest 13 bit value that may be widened to 14 bits and still fit in
     * two Base93 digits: 93^2 - 2^13 - 1.
     */
    private const THRESHOLD = 456;

    /**
     * @var string
     */
    private $characters;

    /**
     * @var string[]
     */
    private $encodeTable = [];

    /**
     * @var int[]
     */
    private $decodeTable = [];

    /**
     * Construct a Base93 encoder.
     *
     * @param array $options
     *
     * @throws Base93ArgumentException
     */
    public function __construct(array $options = [])
    {
        $this->setCharacters($options['characters'] ?? self::CHARACTERS);
    }

    /**
     * Set the character set used for encoding and decoding.
     *
     * @param string $characters
     *
     * @throws Base93ArgumentException
     *
     * @return void
     */
    protected function setCharacters($characters): void
    {
        if (!is_string($characters) || strlen($characters) !== self::BASE) {
            throw new Base93ArgumentException(
                sprintf('Character set must be exactly %d single-byte characters.', self::BASE)
            );
        }

        $encodeTable = str_split($characters);

        if (count(array_unique($encodeTable)) !== self::BASE) {
            throw new Base93ArgumentException('Character set must not contain duplicate characters.');
        }

        $this->characters = $characters;
        $this->encodeTable = $encodeTable;
        $this->decodeTable = [];

        foreach ($encodeTable as $digit => $character) {
            $this->decodeTable[ord($character)] = $digit;
        }
    }

    /**
     * Get the character set used for encoding and decoding.
     *
     * @return string
     */
    public function getCharacters(): string
    {
        return $this->characters;
    }

    /**
     * Encode binary data to a Base93 string.
     *
     * @param string $data
     *
     * @return string
     */
    public function encode(string $data): string
    {
        $table = $this->encodeTable;
        $output = '';
        $queue = 0;
        $bits = 0;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $queue |= ord($data[$i]) << $bits;
            $bits += 8;

            if ($bits <= 13) {
                continue;
            }

            $value = $queue & self::BITS_13_MASK;
            $width = 13;

            if ($value <= self::THRESHOLD) {
                $value = $queue & self::BITS_14_MASK;
                $width = 14;
            }

            $queue >>= $width;
            $bits -= $width;
            $output .= $table[$value % self::BASE] . $table[intdiv($value, self::BASE)];
        }

        if ($bits > 0) {
            $output .= $table[$queue % self::BASE];

            if ($bits > 7 || $queue >= self::BASE) {
                $output .= $table[intdiv($queue, self::BASE)];
            }
        }

        return $output;
    }

    /**
     * Decode a Base93 string to binary data.
     *
     * @param string $data
     *
     * @throws Base93DecodingException
     *
     * @return string
     */
    public function decode(string $data): string
    {
        $table = $this->decodeTable;
        $output = '';
        $queue = 0;
        $bits = 0;
        $value = -1;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $digit = $table[ord($data[$i])] ?? null;

            if ($digit === null) {
                throw new Base93DecodingException(
                    sprintf('Data contains an invalid character at offset %d.', $i)
                );
            }

            if ($value < 0) {
                $value = $digit;

                continue;
            }

            $value += $digit * self::BASE;
            $queue |= $value << $bits;
            $bits += ($value & self::BITS_13_MASK) > self::THRESHOLD ? 13 : 14;

            do {
                $output .= chr($queue & 255);
                $queue >>= 8;
                $bits -= 8;
            } while ($bits > 7);

            $value = -1;
        }

        if ($value >= 0) {
            $output .= chr(($queue | $value << $bits) & 255);
        }

        return $output;
    }
}
