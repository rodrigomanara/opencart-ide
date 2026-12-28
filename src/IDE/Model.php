<?php

namespace IDE;

/**
 * Finds the models reachable through $this->model_*
 *
 * @author Rodrigo Manara <me@rodrigomanara.co.uk>
 */
class Model extends AbstractBuilder {

    protected function getKey(string $route): ?string {
        // Same rule as Loader::model()
        return 'model_' . str_replace('/', '_', $route);
    }
}
