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
 * class RemoteResolver is transient abstract
 */
abstract class RemoteResolver
{

    protected function __construct()
    {
    }

    // resolve (uri : EString) -> EClass is abstract
    abstract public function resolve(string $uri): EClass;
}

