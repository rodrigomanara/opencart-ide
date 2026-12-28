<?php

namespace IDE;

/**
 * @author Rodrigo Manara <me@rodrigomanara.co.uk>
 */
interface InterfaceBuilder {

    /**
     * Scan the configured paths.
     *
     * @return array<string, string[]> registry key => fully qualified class names
     */
    public function init(): array;

    /**
     * @param string $path   directory to scan
     * @param string $prefix route prefix of the files found in it, e.g. extension/opencart/
     */
    public function setPath(string $path, string $prefix = ''): static;
}
