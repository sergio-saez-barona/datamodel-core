<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

/**
 * class JSONReader extends EReader is transient abstract
 */
abstract class JSONReader extends EReader
{

    protected function __construct()
    {
        parent::__construct();
    }

    // readObject (data : EJSONInput, deserializer -> JSONDeserializer, strict : EBoolean) -> EClass is abstract
    abstract public function readObject(array $data, JSONDeserializer $deserializer, bool $strict): EClass;
}

