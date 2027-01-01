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
 * class JSONSerializer extends ESerializer is transient singleton
 */
class JSONSerializer extends ESerializer
{
    use JSONSerializerOperations;

    private static ?JSONSerializer $_instance = null;


    private function __construct()
    {
        parent::__construct();
    }

    public static function getInstance(): JSONSerializer
    {
        if (self::$_instance === null) {
            self::$_instance = new JSONSerializer();
        }
        return self::$_instance;
    }


}

