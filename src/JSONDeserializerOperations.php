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
    // read (inputString : EString, strict : EBoolean, uri : EString = "") -> EClass
    public function read(string $inputString, bool $strict, string $uri = ''): EClass
    {
        // The objects that are read are added to a new resource (see EFactoryRegistry::create())
        $eResource = EResource::create();
        try {
            return $this->readInto($inputString, $eResource, $strict, $uri);
        } finally {
            EFactoryRegistry::getInstance()->setEResource($eResource);
        }
    }

    // readInto (inputString : EString, eResource -> EResource, strict : EBoolean, uri : EString = "") -> EClass
    public function readInto(string $inputString, EResource $eResource, bool $strict, string $uri = ''): EClass
    {
        $data = json_decode($inputString, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \RuntimeException("Invalid JSON input: " . json_last_error_msg());
        }
        $registry = EFactoryRegistry::getInstance();
        $previousResource = $registry->getEResource();
        $previousURI = $eResource->getURI();
        $previousContents = $eResource->getContents();
        $registry->setEResource($eResource);
        if ($uri !== '') {
            $eResource->setURI($uri);
        }
        ECoreJSONReader::setRejectDuplicates(true);
        try {
            $this->resetPendingReferences();
            // First pass: create objects without resolving references
            $obj = $this->readObject($data, $strict);
            // All the referenced objects must have been read
            $this->checkPendingReferences();
            // Second pass: resolve the references of the objects that have been read (not the ones already in the resource)
            foreach (array_diff_key($eResource->getContents(), $previousContents) as $content) {
                $this->resolveObjectReferences($content);
            }
            return $obj;
        } catch (\Throwable $e) {
            // The resource stays as it was
            foreach (array_keys(array_diff_key($eResource->getContents(), $previousContents)) as $key) {
                $eResource->removeFromContents((string)$key);
            }
            $eResource->setURI($previousURI);
            throw $e;
        } finally {
            ECoreJSONReader::setRejectDuplicates(false);
            $registry->setEResource($previousResource);
        }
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

