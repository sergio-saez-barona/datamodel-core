<?php
/**
 * This file is part of ssaezba/datamodel-core.
 *
 * @author Sergio Sáez <ssaezba@upv.edu.es>
 * @copyright 2026-2027 Sergio Sáez
 * @license MIT
 */

namespace Ssaezba\DataModelCore;

trait RemoteReferencesOperations
{
    // addResolver (resolver -> RemoteResolver, scheme : EString)
    public function addResolver(RemoteResolver $resolver, string $scheme): void
    {
        $this->addToResolvers($resolver, strtolower($scheme));
    }

    // fetch (uri : EString) -> EClass
    public function fetch(string $uri): EClass
    {
        $absolute = $this->resolveURI($uri);
        return $this->findInObjects($absolute) ?? $this->load($absolute);
    }

    // refresh (uri : EString) -> EClass
    public function refresh(string $uri): EClass
    {
        // If it fails, load() throws and the previous object stays in the cache
        return $this->load($this->resolveURI($uri));
    }

    // getRemoteURI (obj -> EClass) : EString
    public function getRemoteURI(EClass $obj): string
    {
        $uri = array_search($obj, $this->getObjects(), true);
        return ($uri === false) ? '' : (string)$uri;
    }

    // resolveURI (reference : EString) : EString
    public function resolveURI(string $reference): string
    {
        if ($reference === '') {
            throw new ReferenceResolutionException("Cannot fetch '': empty URI", '');
        }
        $ref = self::splitURI($reference);
        if ($ref['scheme'] !== null) {
            $target = $ref;
            $target['path'] = self::removeDotSegments($ref['path']);
        } else {
            $baseURI = $this->getEResource()?->getURI() ?? '';
            $base = self::splitURI($baseURI);
            if ($baseURI === '' || $base['scheme'] === null) {
                throw new ReferenceResolutionException("Cannot fetch '{$reference}': relative URI and no base URI", $reference);
            }
            // RFC 3986, section 5.2.2
            $target = ['scheme' => $base['scheme'], 'authority' => null, 'path' => '', 'query' => null, 'fragment' => $ref['fragment']];
            if ($ref['authority'] !== null) {
                $target['authority'] = $ref['authority'];
                $target['path'] = self::removeDotSegments($ref['path']);
                $target['query'] = $ref['query'];
            } else {
                if ($ref['path'] === '') {
                    $target['path'] = $base['path'];
                    $target['query'] = $ref['query'] ?? $base['query'];
                } else {
                    if (str_starts_with($ref['path'], '/')) {
                        $target['path'] = self::removeDotSegments($ref['path']);
                    } else {
                        $target['path'] = self::removeDotSegments(self::mergePaths($base, $ref['path']));
                    }
                    $target['query'] = $ref['query'];
                }
                $target['authority'] = $base['authority'];
            }
        }
        return self::joinURI($target);
    }

    /**
     * Gets the object of an absolute URI with the resolver of its scheme and stores it in the cache
     */
    private function load(string $uri): EClass
    {
        $scheme = strtolower(self::splitURI($uri)['scheme'] ?? '');
        $resolver = $this->findInResolvers($scheme);
        if ($resolver === null) {
            throw new ReferenceResolutionException(
                "Cannot fetch '{$uri}': no resolver registered for scheme '{$scheme}'", $uri);
        }
        // A resolver that reads a document changes the current resource of the registry
        $registry = EFactoryRegistry::getInstance();
        $currentResource = $registry->getEResource();
        try {
            $obj = $resolver->resolve($uri);
        } catch (ReferenceResolutionException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new ReferenceResolutionException("Cannot fetch '{$uri}': {$e->getMessage()}", $uri, $e);
        } finally {
            $registry->setEResource($currentResource);
        }
        // The resource of the object knows where it comes from
        $objResource = $obj->getEResource();
        if ($objResource !== null && $objResource->getURI() === '') {
            $objResource->setURI(explode('#', $uri, 2)[0]);
        }
        $this->addToObjects($obj, $uri);
        return $obj;
    }

    /**
     * The components of a URI (RFC 3986, appendix B); absent components are null
     *
     * @return array{scheme: ?string, authority: ?string, path: string, query: ?string, fragment: ?string}
     */
    private static function splitURI(string $uri): array
    {
        preg_match('~^(?:([^:/?#]+):)?(?://([^/?#]*))?([^?#]*)(?:\?([^#]*))?(?:#(.*))?$~s', $uri, $m, PREG_UNMATCHED_AS_NULL);
        return [
            'scheme' => $m[1] ?? null,
            'authority' => $m[2] ?? null,
            'path' => $m[3] ?? '',
            'query' => $m[4] ?? null,
            'fragment' => $m[5] ?? null,
        ];
    }

    private static function joinURI(array $parts): string
    {
        $uri = '';
        if ($parts['scheme'] !== null) {
            $uri .= $parts['scheme'] . ':';
        }
        if ($parts['authority'] !== null) {
            $uri .= '//' . $parts['authority'];
        }
        $uri .= $parts['path'];
        if ($parts['query'] !== null) {
            $uri .= '?' . $parts['query'];
        }
        if ($parts['fragment'] !== null) {
            $uri .= '#' . $parts['fragment'];
        }
        return $uri;
    }

    /**
     * RFC 3986, section 5.2.3
     */
    private static function mergePaths(array $base, string $path): string
    {
        if ($base['authority'] !== null && $base['path'] === '') {
            return '/' . $path;
        }
        $lastSlash = strrpos($base['path'], '/');
        return ($lastSlash === false) ? $path : substr($base['path'], 0, $lastSlash + 1) . $path;
    }

    /**
     * RFC 3986, section 5.2.4
     */
    private static function removeDotSegments(string $path): string
    {
        $output = [];
        $segments = explode('/', $path);
        $last = count($segments) - 1;
        foreach ($segments as $i => $segment) {
            if ($segment === '.') {
                if ($i === $last) {
                    $output[] = '';
                }
            } elseif ($segment === '..') {
                if (count($output) > 1 || (count($output) === 1 && $output[0] !== '')) {
                    array_pop($output);
                }
                if ($i === $last) {
                    $output[] = '';
                }
            } else {
                $output[] = $segment;
            }
        }
        return implode('/', $output);
    }
}
