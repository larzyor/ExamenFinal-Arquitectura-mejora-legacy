<?php

namespace App\Support;

/**
 * Cifrado simple del sistema legacy (cifrado.pas: encriptasimple2 / desencriptasimple2).
 * Sustitucion caracter a caracter (ASCII '0' a '~'). Cualquier otro caracter (espacio, ! " # $ & ( ) * + , - . y no ASCII) queda igual.
 * Se usa para FBUSERSV4.CLAVE. NO es bcrypt: nunca usar Hash::check con estas claves.
 * Nota: el algoritmo legacy no es biyectivo en '/' (';' se cifra a '/', pero '/' no se cifra), por eso
 * decrypt('/') da ';'. El login solo usa encrypt() y compara, asi que no le afecta.
 */
final class LegacyCipher
{
    private const MAP = [
        '0' => 'M',
        '1' => 'j',
        '2' => 'y',
        '3' => 'J',
        '4' => '^',
        '5' => 'v',
        '6' => '=',
        '7' => 'q',
        '8' => 'g',
        '9' => 'e',
        ':' => 'w',
        ';' => '/',
        '<' => 'p',
        '=' => 'X',
        '>' => '`',
        '?' => '{',
        '@' => 'b',
        'A' => '?',
        'B' => 'H',
        'C' => 'x',
        'D' => '\\',
        'E' => '4',
        'F' => '8',
        'G' => ']',
        'H' => '[',
        'I' => 'l',
        'J' => 'f',
        'K' => '<',
        'L' => 'R',
        'M' => 'z',
        'N' => 'U',
        'O' => 'd',
        'P' => '}',
        'Q' => 'W',
        'R' => 'a',
        'S' => 'o',
        'T' => 'u',
        'U' => 'V',
        'V' => '|',
        'W' => '~',
        'X' => '2',
        'Y' => 'T',
        'Z' => '5',
        '[' => '>',
        '\\' => 'Q',
        ']' => 'I',
        '^' => '1',
        '_' => 'B',
        '`' => 'C',
        'a' => '6',
        'b' => '_',
        'c' => ':',
        'd' => 'N',
        'e' => 'L',
        'f' => 'F',
        'g' => 'O',
        'h' => '3',
        'i' => '0',
        'j' => 'D',
        'k' => 'K',
        'l' => 'h',
        'm' => '7',
        'n' => ';',
        'o' => 'k',
        'p' => 'c',
        'q' => 'Z',
        'r' => '9',
        's' => 'A',
        't' => 'r',
        'u' => 's',
        'v' => 't',
        'w' => 'G',
        'x' => 'P',
        'y' => 'i',
        'z' => 'm',
        '{' => '@',
        '|' => 'Y',
        '}' => 'S',
        '~' => 'E',
    ];

    public static function encrypt(string $plain): string
    {
        return strtr($plain, self::MAP);
    }

    public static function decrypt(string $cipher): string
    {
        return strtr($cipher, array_flip(self::MAP));
    }

    /** Compara en tiempo constante la clave escrita contra FBUSERSV4.CLAVE (VARCHAR puede traer espacios al final). */
    public static function matches(string $typed, ?string $stored): bool
    {
        if ($stored === null) {
            return false;
        }

        return hash_equals(rtrim($stored), self::encrypt($typed));
    }
}
