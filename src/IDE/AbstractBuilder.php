<?php

namespace IDE;

use Symfony\Component\Finder\Finder;

/**
 * @author Rodrigo Manara <me@rodrigomanara.co.uk>
 */
abstract class AbstractBuilder implements InterfaceBuilder {

    /** @var array<int, array{string, string}> directory and route prefix */
    protected array $paths = [];

    /** Only look at the files directly inside each path */
    protected bool $flat = false;

    public function setPath(string $path, string $prefix = ''): static {
        $this->paths[] = [$path, $prefix];

        return $this;
    }

    public function init(): array {
        $list = [];

        foreach ($this->paths as [$path, $prefix]) {
            // Which directories exist depends on the OpenCart version
            if (!is_dir($path)) {
                continue;
            }

            $finder = (new Finder())->files()->name('*.php')->in($path)->sortByName();

            if ($this->flat) {
                $finder->depth('== 0');
            }

            foreach ($finder as $file) {
                $route = substr(str_replace('\\', '/', $file->getRelativePathname()), 0, -strlen('.php'));
                $key = $this->getKey($prefix . $route);
                $class = $this->getClassName($file->getContents());

                if ($key === null || $class === null) {
                    continue;
                }

                if (!in_array($class, $list[$key] ?? [], true)) {
                    $list[$key][] = $class;
                }
            }
        }

        return $list;
    }

    /**
     * @param string $route prefix and path of the file relative to the scanned directory, without extension
     *
     * @return string|null the registry key, or null to skip the file
     */
    abstract protected function getKey(string $route): ?string;

    /**
     * Fully qualified name of the class declared in the given source. OpenCart 4
     * classes are namespaced, OpenCart 3 ones are mostly global.
     */
    protected function getClassName(string $content): ?string {
        if (!preg_match('/^\s*(?:(?:abstract|final|readonly)\s+)*class\s+(\w+)/mi', $content, $class)) {
            return null;
        }

        $namespace = '';

        if (preg_match('/^\s*(?:<\?php\s+)?namespace\s+([\w\\\\]+)\s*[;{]/mi', $content, $match)) {
            $namespace = '\\' . $match[1];
        }

        return $namespace . '\\' . $class[1];
    }
}
