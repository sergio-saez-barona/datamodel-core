<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

trait EFactoryRegistryOperations
{
    // create (eType : EString, eId : EString) -> EClass
    public function create(string $eType, string $eId): EClass
    {
        list($ePackage, $typeName) = explode('/', $eType);
        $factory = $this->findInFactories($ePackage);
        if (!$factory) {
            throw new \Exception("Factory for package '$ePackage' not found");
        }

        // Create the object using the factory
        $obj = $factory->create($typeName, $eId);

        if ($this->getEResource() === null) {
            // If no eResource is set, create a new one and set it
            $eResource = EResource::create();
            $this->setEResource($eResource);
        }

        // Add the created object to the eResource contents
        $this->getEResource()->addToContents($obj);

        return $obj;
    }

}

