<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

trait JSONFileResolverOperations
{
    // resolve (uri : EString) -> EClass
    public function resolve(string $uri): EClass
    {
        // file:///path/to/document.json, optionally followed by #eId to get an object that is not the root
        $parts = explode('#', $uri, 2);
        if (!preg_match('~^file://([^/?#]*)(/[^?#]*)$~i', $parts[0], $m)) {
            throw new ReferenceResolutionException("Cannot fetch '{$uri}': not a file URI (file:///path)", $uri);
        }
        if ($m[1] !== '' && strtolower($m[1]) !== 'localhost') {
            throw new ReferenceResolutionException("Cannot fetch '{$uri}': the host '{$m[1]}' of a file URI is not supported", $uri);
        }
        $path = rawurldecode($m[2]);
        $json = is_file($path) ? @file_get_contents($path) : false;
        if ($json === false) {
            throw new ReferenceResolutionException("Cannot fetch '{$uri}': cannot read the file '{$path}'", $uri);
        }
        try {
            $root = JSONDeserializer::getInstance()->read($json, $this->getStrict(), $parts[0]);
        } catch (\Throwable $e) {
            throw new ReferenceResolutionException("Cannot fetch '{$uri}': {$e->getMessage()}", $uri, $e);
        }
        if (!isset($parts[1])) {
            return $root;
        }
        $eId = rawurldecode($parts[1]);
        $obj = $root->getEResource()?->findInContents($eId);
        if ($obj === null) {
            throw new ReferenceResolutionException("Cannot fetch '{$uri}': no object '{$eId}' in the document", $uri);
        }
        return $obj;
    }
}
