<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

trait EDeserializerOperations
{
    // resolveReference (eId : EString, strict : EBoolean) -> EClass ?
    public function resolveReference(string $eId, bool $strict): ?EClass
    {
        $_target = EFactoryRegistry::getInstance()->getEResource()->findInContents($eId);
        if ($_target === null && $strict) {
            throw new \RuntimeException("Unresolved reference: eId '{$eId}'");
        }
        return $_target;
    }

    // addSingleReference (key : EString, eId : EString)
    public function addSingleReference(string $key, string $eId): void
    {
        $_pendingRef = SingleReference::create();
        $_pendingRef->setReferenceKey($key);
        $_pendingRef->setReferenceValue($eId);

        $this->addToPendingRefs($_pendingRef);
    }

    // getSingleReference (key : EString, strict : EBoolean) -> SingleReference ?
    public function getSingleReference(string $key, bool $strict): ?SingleReference
    {
        $_reference = $this->findPendingReference($key, $strict);
        if (!$_reference instanceof SingleReference) {
            if ($strict) {
                throw new \RuntimeException("Incorrect single reference type for key '{$key}'");
            }
            return null;
        }
        return $_reference;
    }

    // addArrayReference (key : EString, eId : EString)
    public function addArrayReference(string $key, string $eId): void
    {
        $_pendingRef = $this->findInPendingRefs($key);
        if (is_null($_pendingRef)) {
            $_pendingRef = ArrayReferences::create();
            $_pendingRef->setReferenceKey($key);
            $this->addToPendingRefs($_pendingRef);
        } elseif (!$_pendingRef instanceof ArrayReferences) {
            throw new \RuntimeException("Incorrect reference type key: eId '{$eId}'");
        }

        /** @var ArrayReferences $_pendingRef */
        $_pendingRef->addToArrayReferenceValues($eId);
    }

    // getArrayReferences (key : EString, strict : EBoolean) -> ArrayReferences ?
    public function getArrayReferences(string $key, bool $strict): ?ArrayReferences
    {
        $_reference = $this->findPendingReference($key, $strict);
        if (!$_reference instanceof ArrayReferences) {
            if ($strict) {
                throw new \RuntimeException("Incorrect reference type for key '{$key}'");
            }
            return null;
        }
        return $_reference;
    }

    // addMapReference (key : EString, index : EString, eId : EString)
    public function addMapReference(string $key, string $index, string $eId): void
    {
        $_pendingRef = $this->findInPendingRefs($key);
        if (is_null($_pendingRef)) {
            $_pendingRef = MapReferences::create();
            $_pendingRef->setReferenceKey($key);
            $this->addToPendingRefs($_pendingRef);
        } elseif (!$_pendingRef instanceof MapReferences) {
            throw new \RuntimeException("Incorrect reference type key: eId '{$eId}'");
        }

        /** @var MapReferences $_pendingRef */
        $_pendingRef->addToMapReferenceValues($eId, $index);
    }

    // getMapReferences (key : EString, strict : EBoolean) -> MapReferences ?
    public function getMapReferences(string $key, bool $strict): ?MapReferences
    {
        $_reference = $this->findPendingReference($key, $strict);
        if (!$_reference instanceof MapReferences) {
            if ($strict) {
                throw new \RuntimeException("Incorrect reference type for key '{$key}'");
            }
            return null;
        }
        return $_reference;
    }

    // findPendingReference (key : EString) -> PendingReference ?
    private function findPendingReference(string $key, bool $strict): ?PendingReference
    {
        $_reference = $this->findInPendingRefs($key);
        if ($_reference === null && $strict) {
            throw new \RuntimeException("Unresolved internal reference: '{$key}'");
        }
        return $_reference;
    }


    /**
     * Forgets the pending references of a previous reading
     */
    public function resetPendingReferences(): void
    {
        $this->unsetPendingRefs();
    }

    /**
     * Checks that every pending reference points to an object that has been read: a serialized object must be
     * self-contained
     *
     * @throws \RuntimeException listing all the references whose objects are not in the data
     */
    public function checkPendingReferences(): void
    {
        $eResource = EFactoryRegistry::getInstance()->getEResource();
        $missing = [];
        foreach ($this->getPendingRefs() as $key => $pendingRef) {
            $values = match (true) {
                $pendingRef instanceof SingleReference => [$pendingRef->getReferenceValue()],
                $pendingRef instanceof ArrayReferences => $pendingRef->getArrayReferenceValues(),
                $pendingRef instanceof MapReferences => array_values($pendingRef->getMapReferenceValues()),
                default => [],
            };
            foreach ($values as $eId) {
                if (is_null($eResource?->findInContents($eId))) {
                    $missing[] = "'{$eId}' (in '{$key}')";
                }
            }
        }
        if (!empty($missing)) {
            throw new \RuntimeException(count($missing) . " referenced object(s) are not in the data: " .
                implode(', ', $missing));
        }
    }
}
