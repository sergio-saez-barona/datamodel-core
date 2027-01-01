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
 * class RemoteReferences is transient
 */
class RemoteReferences
{
    use RemoteReferencesOperations;

    // resolvers -> RemoteResolver {} is private transient
    private array $_resolvers = [];
    // objects -> EClass {} is private transient
    private array $_objects = [];
    // eResource -> EResource ? is transient
    private ?EResource $_eResource = null;

    protected function __construct()
    {
    }

    public static function create(): RemoteReferences
    {
        return new RemoteReferences();
    }

    /**
     * Remove internal references recursively
     * Objects are useless after this method has been invoked
     */
    public function cleanup(): void
    {
        // Release normal references
        $this->_resolvers = [];
        $this->_objects = [];
        $this->_eResource = null;
    }

    /**
     * Returns the map of references in #_resolvers
     * @return RemoteResolver[]
     */
    private function getResolvers(): array
    {
        return $this->_resolvers;
    }

    /**
     * Finds a #RemoteResolver in map #_resolvers, null otherwise
     */
    private function findInResolvers(string $_key): ?RemoteResolver
    {
        if (array_key_exists($_key, $this->_resolvers)) {
            return $this->_resolvers[$_key];
        } else {
            return null;
        }
    }

    /**
     * Adds a #RemoteResolver to the map in #_resolvers
     */
    private function addToResolvers(RemoteResolver $remoteResolver, string $_key): void
    {
        $this->_resolvers[$_key] = $remoteResolver;
    }

    /**
     * Removes a #RemoteResolver from the map in #_resolvers
     */
    private function removeFromResolvers(string $_key): void
    {
        if (array_key_exists($_key, $this->_resolvers)) {
            unset($this->_resolvers[$_key]);
        }
    }

    /**
     * Clears the map of references in #_resolvers
     */
    private function unsetResolvers(): void
    {
        $this->_resolvers = [];
    }

    /**
     * Returns the map of references in #_objects
     * @return EClass[]
     */
    private function getObjects(): array
    {
        return $this->_objects;
    }

    /**
     * Finds a #EClass in map #_objects, null otherwise
     */
    private function findInObjects(string $_key): ?EClass
    {
        if (array_key_exists($_key, $this->_objects)) {
            return $this->_objects[$_key];
        } else {
            return null;
        }
    }

    /**
     * Adds a #EClass to the map in #_objects
     */
    private function addToObjects(EClass $eClass, string $_key): void
    {
        $this->_objects[$_key] = $eClass;
    }

    /**
     * Removes a #EClass from the map in #_objects
     */
    private function removeFromObjects(string $_key): void
    {
        if (array_key_exists($_key, $this->_objects)) {
            unset($this->_objects[$_key]);
        }
    }

    /**
     * Clears the map of references in #_objects
     */
    private function unsetObjects(): void
    {
        $this->_objects = [];
    }

    /**
     * Returns reference #_eResource
     */
    public final function getEResource(): ?EResource
    {
        return $this->_eResource;
    }

    /**
     * Sets reference #_eResource
     */
    public final function setEResource(?EResource $eResource): void
    {
        $this->_eResource = $eResource;
    }

    /**
     * Unsets reference #_eResource
     */
    public final function unsetEResource(): void
    {
        $this->_eResource = null;
    }


}

