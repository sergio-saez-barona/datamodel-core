<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

class ECoreJSONReader
{
    /** @var bool An object whose eId is already in the resource is an error (reading into an existing resource) */
    private static bool $rejectDuplicates = false;

    public static function setRejectDuplicates(bool $rejectDuplicates): void
    {
        self::$rejectDuplicates = $rejectDuplicates;
    }

    public static function createEObject(array $json, array & $processedKeys): EClass
    {
        $eType = self::getEString($json, 'eType', true);
        $eId = self::getEString($json, 'eId', true);
        if (self::$rejectDuplicates && EFactoryRegistry::getInstance()->getEResource()?->findInContents($eId) !== null) {
            throw new \RuntimeException("Duplicate eId '{$eId}' in the resource");
        }
        $obj = EFactoryRegistry::getInstance()->create($eType, $eId);
        $processedKeys[] = 'eType';
        $processedKeys[] = 'eId';

        return $obj;
    }
    
    public static function getEBoolean(array $json, string $field, bool $strict): bool
    {
        if (isset($json[$field])) {
            return (bool)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EBoolean");
        }

        return false; // default value for EBoolean
    }

    public static function getEByte(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EByte");
        }

        return 0; // default value for EByte
    }

    public static function getEUByte(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EUByte");
        }

        return 0; // default value for EUByte
    }

    public static function getEShort(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EShort");
        }

        return 0; // default value for EShort
    }

    public static function getEUShort(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EUShort");
        }

        return 0; // default value for EUShort
    }

    public static function getEInt(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EInt");
        }

        return 0; // default value for EInt
    }

    public static function getEUInt(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EUInt");
        }

        return 0; // default value for EUInt
    }

    public static function getELong(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for ELong");
        }

        return 0; // default value for ELong
    }

    public static function getEULong(array $json, string $field, bool $strict): int
    {
        if (isset($json[$field])) {
            return (int)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EULong");
        }

        return 0; // default value for EULong
    }

    public static function getEFloat(array $json, string $field, bool $strict): float
    {
        if (isset($json[$field])) {
            return (float)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EFloat");
        }

        return 0.0; // default value for EFloat
    }   

    public static function getEDouble(array $json, string $field, bool $strict): float
    {
        if (isset($json[$field])) {
            return (float)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EDouble");
        }

        return 0.0; // default value for EDouble
    }

    public static function getEString(array $json, string $field, bool $strict): string
    {
        if (isset($json[$field])) {
            return (string)$json[$field];
        } elseif ($strict) {
            throw new \RuntimeException("Missing required field '{$field}' for EString");
        }

        return ""; // default value for EString
    }
    

    /**
     * The value of a reference that is not resolved while reading (lazy, volatile or remote): an eId or a URI
     */
    public static function getReferenceValue(mixed $value, string $field): string
    {
        if (!is_string($value) || $value === '') {
            throw new \RuntimeException("Invalid reference value in '{$field}': string expected");
        }
        return $value;
    }
}
