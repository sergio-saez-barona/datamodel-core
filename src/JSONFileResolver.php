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
 * class JSONFileResolver extends RemoteResolver is transient
 */
class JSONFileResolver extends RemoteResolver
{
    use JSONFileResolverOperations;

    // strict : EBoolean = true is transient
    private bool $_strict = true;

    protected function __construct()
    {
        parent::__construct();
    }

    public static function create(): JSONFileResolver
    {
        return new JSONFileResolver();
    }

    /**
     * Returns attribute #_strict
     */
    public final function getStrict(): bool
    {
        return $this->_strict;
    }

    /**
     * Sets attribute #_strict
     */
    public final function setStrict(bool $strict): void
    {
        $this->_strict = $strict;
    }

    /**
     * Unsets attribute #_strict
     */
    public final function unsetStrict(): void
    {
        $this->_strict = true;
    }


}

