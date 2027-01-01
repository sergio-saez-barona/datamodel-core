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
 * class EWriter is transient abstract
 */
abstract class EWriter
{
    // prefix : EString is transient
    private string $_prefix = '';

    protected function __construct()
    {
    }

    /**
     * Returns attribute #_prefix
     */
    public final function getPrefix(): string
    {
        return $this->_prefix;
    }

    /**
     * Sets attribute #_prefix
     */
    public final function setPrefix(string $prefix): void
    {
        $this->_prefix = $prefix;
    }

    /**
     * Unsets attribute #_prefix
     */
    public final function unsetPrefix(): void
    {
        $this->_prefix = '';
    }

}

