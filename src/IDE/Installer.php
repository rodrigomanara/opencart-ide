<?php

namespace IDE;

use Composer\Factory;
use Composer\Script\Event;

/**
 * Composer script which documents the magic properties of OpenCart
 *
 * @author Rodrigo Manara <me@rodrigomanara.co.uk>
 */
class Installer {

    public static function Init(Event $event): void {
        $root = dirname(realpath(Factory::getComposerFile()) ?: getcwd() . '/composer.json');

        // The upload directory only exists in the OpenCart repository layout
        $dir = is_dir($root . '/upload/system/engine') ? $root . '/upload' : $root;

        try {
            self::build($dir);
        } catch (\RuntimeException $e) {
            // IDE hints are never worth failing a composer install
            $event->getIO()->writeError('<warning>opencart-ide: ' . $e->getMessage() . '</warning>');
        }
    }

    /**
     * @param string $dir directory which contains the catalog and system directories
     *
     * @throws \RuntimeException
     */
    public static function build(string $dir): void {
        $model = new Model();

        // The admin directory is often renamed, so look for any application
        foreach (glob($dir . '/*/model', GLOB_ONLYDIR) ?: [] as $path) {
            if (basename(dirname($path)) !== 'install') {
                $model->setPath($path);
            }
        }

        // OpenCart 4 extensions: extension/<code>/<application>/model
        foreach (glob($dir . '/extension/*/*/model', GLOB_ONLYDIR) ?: [] as $path) {
            $model->setPath($path, 'extension/' . basename(dirname($path, 2)) . '/');
        }

        $system = (new System())
            ->setPath($dir . '/system/engine')
            ->setPath($dir . '/system/library')
            ->setPath($dir . '/system/library/cart');

        $list = array_merge($system->init(), $model->init());

        new Writer($list, $dir . '/system/engine/controller.php');
        new Writer($list, $dir . '/system/engine/model.php');
    }
}
