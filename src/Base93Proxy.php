<?php

namespace Cornford\Base93;

use Cornford\Base93\Exceptions\Base93ArgumentException;
use Cornford\Base93\Exceptions\Base93DecodingException;

class Base93Proxy
{
    /**
     * @var Base93|null
     */
    private static $instance;

    /**
     * Set the character set used for encoding and decoding.
     *
     * @param string $characters
     *
     * @throws Base93ArgumentException
     *
     * @return void
     */
    public static function setCharacters(string $characters): void
    {
        self::$instance = new Base93(['characters' => $characters]);
    }

    /**
     * Get the character set used for encoding and decoding.
     *
     * @return string
     */
    public static function getCharacters(): string
    {
        return self::getInstance()->getCharacters();
    }

    /**
     * Encode binary data to a Base93 string.
     *
     * @param string $data
     *
     * @return string
     */
    public static function encode(string $data): string
    {
        return self::getInstance()->encode($data);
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
    public static function decode(string $data): string
    {
        return self::getInstance()->decode($data);
    }

    /**
     * Get the Base93 instance, creating one with the default character set if needed.
     *
     * @return Base93
     */
    private static function getInstance(): Base93
    {
        if (self::$instance === null) {
            self::$instance = new Base93();
        }

        return self::$instance;
    }
}
