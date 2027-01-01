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
 * class JSONDeserializer extends EDeserializer is transient singleton
 */
class JSONDeserializer extends EDeserializer
{
    use JSONDeserializerOperations;

    private static ?JSONDeserializer $_instance = null;


    private function __construct()
    {
        parent::__construct();
    }

    public static function getInstance(): JSONDeserializer
    {
        if (self::$_instance === null) {
            self::$_instance = new JSONDeserializer();
        }
        return self::$_instance;
    }


}

