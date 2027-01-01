<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

class ECoreJSONWriter
{
    /** @var array<string, true> eIds of the objects written in the current document */
    private static array $writtenObjects = [];
    /** @var array<string, string> eIds of the referenced objects, with the field of the first reference */
    private static array $referencedObjects = [];

    /** @var bool Write sequential eIds ('e1', 'e2'...) instead of the ones of the objects */
    private static bool $normalizeIds = false;
    /** @var array<string, string> eId of the object => eId written, when the eIds are normalized */
    private static array $idMap = [];

    /**
     * Starts a new document: the references are checked at its end with checkReferences()
     *
     * With $normalizeIds the document has the eIds 'e1', 'e2'... in the order in which they are first written,
     * so the same model always gives the same text (the eIds of the objects depend on how many objects were
     * created before). The references are written with the same eIds.
     */
    public static function startDocument(bool $normalizeIds = false): void
    {
        self::$writtenObjects = [];
        self::$referencedObjects = [];
        self::$normalizeIds = $normalizeIds;
        self::$idMap = [];
    }

    /**
     * The eId to write for an object
     */
    private static function outputId(EClass $obj): string
    {
        if (!self::$normalizeIds) {
            return $obj->getEId();
        }
        return self::$idMap[$obj->getEId()] ??= 'e' . (count(self::$idMap) + 1);
    }

    /**
     * A serialized object must be self-contained: every referenced object has to be written in the same
     * document (e.g. by a wrapper object that contains them)
     *
     * @throws \RuntimeException listing the referenced objects that have not been written
     */
    public static function checkReferences(): void
    {
        $missing = array_diff_key(self::$referencedObjects, self::$writtenObjects);
        if (!empty($missing)) {
            $list = implode(', ', array_map(fn($eId, $field) => "'{$eId}' (in '{$field}')", array_keys($missing), $missing));
            throw new \RuntimeException(count($missing) . " referenced object(s) are not in the serialized data: {$list}. " .
                "Serialize an object that contains them too");
        }
    }

    public static function insertEClassFields(
        EClass $obj, array &$json, JSONSerializer $serializer): void
    {
        $json['eType'] = $obj->getEType();
        $json['eId'] = self::outputId($obj);
        self::$writtenObjects[$obj->getEId()] = true;
    }

    public static function putEBoolean(array & $json, string $field, bool $value): void
    {
        $json[$field] = $value;
    }

    public static function addEBoolean(array & $json, bool $value): void
    {
        $json[] = $value;            
    }

    public static function putEByte(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEByte(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function addEUByte(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEUByte(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEShort(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEShort(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEUShort(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEUShort(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEInt(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEInt(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEUInt(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEUInt(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addELong(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putELong(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEULong(array & $json, int $value): void
    {
        $json[] = $value;            
    }

    public static function putEULong(array & $json, string $field, int $value): void
    {
        $json[$field] = $value;
    }

    public static function addEFloat(array & $json, float $value): void
    {
        $json[] = $value;            
    }

    public static function putEFloat(array & $json, string $field, float $value): void
    {
        $json[$field] = $value;
    }

    public static function addEDouble(array & $json, float $value): void
    {
        $json[] = $value;            
    }

    public static function putEDouble(array & $json, string $field, float $value): void
    {
        $json[$field] = $value;
    }

    public static function addEString(array & $json, string $value): void
    {
        $json[] = $value;            
    }

    public static function putEString(array & $json, string $field, string $value): void
    {
        $json[$field] = $value;
    }

    public static function addEReference(array & $json, EClass $reference): void
    {
        $json[] = self::outputId($reference);
        self::$referencedObjects[$reference->getEId()] ??= 'a list';
    }

    public static function putEReference(array & $json, string $field, ?EClass $reference): void
    {
        $json[$field] = is_null($reference) ? null : self::outputId($reference);
        if (!is_null($reference)) {
            self::$referencedObjects[$reference->getEId()] ??= $field;
        }
    }

    public static function addEObject(array & $json, EClass $object, JSONSerializer $serializer): void
    {
        $objectJSON = $serializer->writeObject($object);

        $json[] = $objectJSON;
    }

    public static function putEObject(array & $json, string $field, ?EClass $object, JSONSerializer $serializer): void
    {
        $objectJSON = $object !== null ? $serializer->writeObject($object) : null;

        $json[$field] = $objectJSON;
    }

    public static function putJSONArray(array & $json, string $field, array $value): void
    {
        $json[$field] = $value;
    }

    public static function addJSONObject(array & $json, array $value): void
    {
        $json[] = $value;
    }

    public static function putJSONObject(array & $json, string $field, array $value): void
    {
        $json[$field] = $value;
    }

    /**
     * A reference that is not resolved while writing (lazy, volatile or remote): its eId or URI is written as it is,
     * and the object does not have to be in the document
     */
    public static function putDeferredReference(array & $json, string $field, ?string $reference): void
    {
        $json[$field] = $reference;
    }

    /**
     * A list of deferred references (the eIds or URIs to write)
     *
     * @param string[] $references
     */
    public static function putDeferredReferences(array & $json, string $field, array $references): void
    {
        $json[$field] = array_values($references);
    }

    /**
     * A map of deferred references (the keys are kept)
     *
     * @param string[] $references
     */
    public static function putDeferredReferenceMap(array & $json, string $field, array $references): void
    {
        $json[$field] = $references;
    }
}
