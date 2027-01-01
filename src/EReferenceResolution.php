<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

/**
 * enum EReferenceResolution
 */
class EReferenceResolution
{
    const Immediate = 0;
    const Volatile = 1;
    const Lazy = 2;
    const Remote = 3;

    private const convertStringToEnum = [
        "immediate" => self::Immediate,
        "volatile" => self::Volatile,
        "lazy" => self::Lazy,
        "remote" => self::Remote
    ];

    private const convertEnumToString = [
        self::Immediate => "immediate",
        self::Volatile => "volatile",
        self::Lazy => "lazy",
        self::Remote => "remote"
    ];

    private const convertEnumToIdent = [
        self::Immediate => "Immediate",
        self::Volatile => "Volatile",
        self::Lazy => "Lazy",
        self::Remote => "Remote"
    ];


    public static function toEnum(string $label): ?int
    {
        return self::convertStringToEnum[$label] ?? null;
    }

    public static function toString(int $value): ?string
    {
        return self::convertEnumToString[$value] ?? null;
    }

    public static function toIdent(int $value): ?string
    {
        return self::convertEnumToIdent[$value] ?? null;
    }

}

