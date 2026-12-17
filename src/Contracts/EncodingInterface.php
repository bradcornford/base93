<?php

namespace Cornford\Base93\Contracts;

use Cornford\Base93\Exceptions\Base93DecodingException;

interface EncodingInterface
{
    /**
     * Encode binary data to a Base93 string.
     *
     * @param string $data
     *
     * @return string
     */
    public function encode(string $data): string;

    /**
     * Decode a Base93 string to binary data.
     *
     * @param string $data
     *
     * @throws Base93DecodingException
     *
     * @return string
     */
    public function decode(string $data): string;

    /**
     * Get the character set used for encoding and decoding.
     *
     * @return string
     */
    public function getCharacters(): string;
}
