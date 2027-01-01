<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

trait JSONDeserializerOperations
{
    // read (inputString : EString, strict : EBoolean) -> EClass
    public function read(string $inputString, bool $strict): EClass
    {
        $data = json_decode($inputString, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Invalid JSON input: " . json_last_error_msg());
        }

        // The objects that are read are added to a new resource (see EFactoryRegistry::create())
        $registry = EFactoryRegistry::getInstance();
        $registry->setEResource(EResource::create());
        $this->resetPendingReferences();
        // First pass: create objects without resolving references
        $obj = $this->readObject($data, $strict);
        // All the referenced objects must have been read
        $this->checkPendingReferences();
        // Second pass: resolve the references of every object that has been read
        foreach ($registry->getEResource()->getContents() as $content) {
            $this->resolveObjectReferences($content);
        }

        return $obj;
    }

    // readObject (inputJSON : EJSONInput, strict : EBoolean) -> EClass
    public function readObject(array $inputJSON, bool $strict): EClass
    {
        if (!isset($inputJSON['eType']) || !is_string($inputJSON['eType']) || !str_contains($inputJSON['eType'], '/')) {
            throw new \RuntimeException("JSON object without a valid 'eType'");
        }
        list($ePackage, $typeName) = explode('/', $inputJSON['eType']);
        $reader = $this->findInReaders($ePackage);
        if (!$reader) {
            throw new \Exception("No JSON reader found for package '$ePackage'");
        }

        $obj = $reader->readObject($inputJSON, $this, $strict);

        return $obj;
    }

    // resolveObjectReferences (obj -> EClass)
    public function resolveObjectReferences(EClass $obj): void
    {
        list($ePackage, $typeName) = explode('/', $obj->getEType());
        $reader = $this->findInReaders($ePackage);
        if (!$reader) {
            throw new \Exception("No JSON reader found for package '$ePackage'");
        }

        $reader->resolveReferences($obj, EFactoryRegistry::getInstance()->getEResource(), $this);
    }
}

