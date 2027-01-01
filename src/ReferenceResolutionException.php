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
 * A reference with a resolution kind (lazy, volatile or remote) cannot be resolved
 */
class ReferenceResolutionException extends \RuntimeException
{
    private ?string $uri;

    public function __construct(string $message, ?string $uri = null, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->uri = $uri;
    }

    /**
     * The URI that could not be obtained, if the failure is about a remote resource
     */
    public function getURI(): ?string
    {
        return $this->uri;
    }
}
