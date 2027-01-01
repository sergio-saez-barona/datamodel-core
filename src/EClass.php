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
 * class EClass is transient abstract
 */
abstract class EClass
{
    private const _salt = 'EClass';
    private static $_counter = 0;

    // eId : EString is transient
    private string $_eId = '';
    // eType : EString is transient
    private string $_eType = '';
    // eContainer -> EClass ? is transient
    private ?EClass $_eContainer = null;
    // eResource -> EResource is transient
    private ?EResource $_eResource = null;

    protected function __construct(string $eType)
    {
        $hash = md5(self::$_counter . self::_salt);
        self::$_counter++;

        $this->setEId(substr($hash, 0, 12));
        $this->setEType($eType);
    }

    /**
     * Remove internal references recursively
     * Objects are useless after this method has been invoked
     */
    public function cleanup(): void
    {
        // Release normal references
        $this->_eContainer = null;
        $this->_eResource = null;
    }

    /**
     * Returns attribute #_eId
     */
    public final function getEId(): string
    {
        return $this->_eId;
    }

    /**
     * Sets attribute #_eId
     */
    public final function setEId(string $eId): void
    {
        $this->_eId = $eId;
    }

    /**
     * Unsets attribute #_eId
     */
    public final function unsetEId(): void
    {
        $this->_eId = '';
    }

    /**
     * Returns attribute #_eType
     */
    public final function getEType(): string
    {
        return $this->_eType;
    }

    /**
     * Sets attribute #_eType
     */
    public final function setEType(string $eType): void
    {
        $this->_eType = $eType;
    }

    /**
     * Unsets attribute #_eType
     */
    public final function unsetEType(): void
    {
        $this->_eType = '';
    }

    /**
     * Returns reference #_eContainer
     */
    public final function getEContainer(): ?EClass
    {
        return $this->_eContainer;
    }

    /**
     * Sets reference #_eContainer
     */
    public final function setEContainer(?EClass $eContainer): void
    {
        $this->_eContainer = $eContainer;
    }

    /**
     * Unsets reference #_eContainer
     */
    public final function unsetEContainer(): void
    {
        $this->_eContainer = null;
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

