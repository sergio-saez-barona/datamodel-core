<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

trait EResourceOperations
{
    /**
     * The resource of the owner of a reference to resolve
     */
    private static function resourceOf(EClass $owner, string $reference): EResource
    {
        $eResource = $owner->getEResource();
        if ($eResource === null) {
            throw new ReferenceResolutionException(
                "Reference '{$reference}' cannot be resolved: the object '{$owner->getEId()}' is not in a resource");
        }
        return $eResource;
    }

    // resolve (owner -> EClass, reference : EString, kind : EReferenceResolution) -> EClass is static
    public static function resolve(EClass $owner, string $reference, int $kind): EClass
    {
        $eResource = self::resourceOf($owner, $reference);
        if ($kind === EReferenceResolution::Remote) {
            return $eResource->fetch($reference);
        }
        $target = $eResource->findInContents($reference);
        if ($target === null) {
            throw new ReferenceResolutionException(
                "Unresolved reference '{$reference}' of '{$owner->getEId()}': object is not in the resource");
        }
        return $target;
    }

    // resolveAll (owner -> EClass, references : EString {}, kind : EReferenceResolution) -> EClass {} is static
    public static function resolveAll(EClass $owner, array $references, int $kind): array
    {
        // All or nothing: it throws without returning anything
        $targets = [];
        foreach ($references as $key => $reference) {
            $targets[$key] = self::resolve($owner, $reference, $kind);
        }
        return $targets;
    }

    // refresh (owner -> EClass, reference : EString) -> EClass is static
    public static function refresh(EClass $owner, string $reference): EClass
    {
        return self::resourceOf($owner, $reference)->refreshRemote($reference);
    }

    // refreshAll (owner -> EClass, references : EString {}) -> EClass {} is static
    public static function refreshAll(EClass $owner, array $references): array
    {
        $targets = [];
        foreach ($references as $key => $reference) {
            $targets[$key] = self::refresh($owner, $reference);
        }
        return $targets;
    }

    // uriOf (owner -> EClass, target -> EClass) : EString is static
    public static function uriOf(EClass $owner, EClass $target): string
    {
        $uri = self::resourceOf($owner, $target->getEId())->getRemoteURI($target);
        if ($uri === '') {
            throw new ReferenceResolutionException(
                "Object '{$target->getEId()}' has no URI: a remote reference can only point to an object obtained with fetch()");
        }
        return $uri;
    }

    // getRemote () -> RemoteReferences
    public function getRemote(): RemoteReferences
    {
        if ($this->getRemoteReferences() === null) {
            $remote = RemoteReferences::create();
            $remote->setEResource($this);
            $this->setRemoteReferences($remote);
        }
        return $this->getRemoteReferences();
    }

    // fetch (uri : EString) -> EClass
    public function fetch(string $uri): EClass
    {
        return $this->getRemote()->fetch($uri);
    }

    // refreshRemote (uri : EString) -> EClass
    public function refreshRemote(string $uri): EClass
    {
        return $this->getRemote()->refresh($uri);
    }

    // getRemoteURI (obj -> EClass) : EString
    public function getRemoteURI(EClass $obj): string
    {
        return $this->getRemote()->getRemoteURI($obj);
    }

    // addToRemoteResolvers (resolver -> RemoteResolver, scheme : EString)
    public function addToRemoteResolvers(RemoteResolver $resolver, string $scheme): void
    {
        $this->getRemote()->addResolver($resolver, $scheme);
    }
}
