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
 * class SingleReference extends PendingReference is transient
 */
class SingleReference extends PendingReference
{
    // referenceValue : EString is transient
    private string $_referenceValue = '';

    protected function __construct()
    {
        parent::__construct();
    }

    public static function create(): SingleReference
    {
        return new SingleReference();
    }

    /**
     * Returns attribute #_referenceValue
     */
    public final function getReferenceValue(): string
    {
        return $this->_referenceValue;
    }

    /**
     * Sets attribute #_referenceValue
     */
    public final function setReferenceValue(string $referenceValue): void
    {
        $this->_referenceValue = $referenceValue;
    }

    /**
     * Unsets attribute #_referenceValue
     */
    public final function unsetReferenceValue(): void
    {
        $this->_referenceValue = '';
    }

}

