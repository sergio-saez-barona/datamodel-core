<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

trait JSONSerializerOperations
{
    // write (obj -> EClass, normalizeIds : EBoolean = false) : EString
    public function write(EClass $obj, bool $normalizeIds = false): string
    {
        ECoreJSONWriter::startDocument($normalizeIds);
        $data = $this->writeObject($obj);
        ECoreJSONWriter::checkReferences();
        $json = json_encode($data, JSON_PRETTY_PRINT);
        return $json;
    }

    // writeObject (obj -> EClass) : EJSONOutput
    public function writeObject(EClass $obj): array
    {
        list($ePackage, $typeName) = explode('/', $obj->getEType());
        $writer = $this->findInWriters($ePackage);
        if (!$writer) {
            throw new \Exception("No JSON writer found for package '$ePackage'");
        }

        return $writer->writeObject($obj, $this);
    }

}

