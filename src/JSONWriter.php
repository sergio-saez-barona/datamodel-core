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
 * class JSONWriter extends EWriter is transient abstract
 */
abstract class JSONWriter extends EWriter
{

    protected function __construct()
    {
        parent::__construct();
    }

    // writeObject (obj -> EClass, serializer -> JSONSerializer) : EJSONOutput is abstract
    abstract public function writeObject(EClass $obj, JSONSerializer $serializer): array;
}

