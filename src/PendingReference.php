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
 * class PendingReference is transient abstract
 */
abstract class PendingReference
{
    // referenceKey : EString is transient
    private string $_referenceKey = '';

    protected function __construct()
    {
    }

    /**
     * Returns attribute #_referenceKey
     */
    public final function getReferenceKey(): string
    {
        return $this->_referenceKey;
    }

    /**
     * Sets attribute #_referenceKey
     */
    public final function setReferenceKey(string $referenceKey): void
    {
        $this->_referenceKey = $referenceKey;
    }

    /**
     * Unsets attribute #_referenceKey
     */
    public final function unsetReferenceKey(): void
    {
        $this->_referenceKey = '';
    }

}

