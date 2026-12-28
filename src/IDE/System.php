<?php

namespace IDE;

/**
 * Finds the services stored in the registry: $this->db, $this->config, $this->cart...
 *
 * @author Rodrigo Manara <me@rodrigomanara.co.uk>
 */
class System extends AbstractBuilder {

    /** Files which do not match the registry key, null when they are never in the registry */
    private const KEYS = [
        // engine
        'loader'     => 'load',
        'action'     => null,
        'controller' => null,
        'model'      => null,
        'proxy'      => null,
        'registry'   => null,
        'router'     => null,
        // library
        'api'        => null,
        'curl'       => null,
        'image'      => null,
        'mail'       => null,
        'pagination' => null,
    ];

    protected bool $flat = true;

    protected function getKey(string $route): ?string {
        return array_key_exists($route, self::KEYS) ? self::KEYS[$route] : $route;
    }
}
