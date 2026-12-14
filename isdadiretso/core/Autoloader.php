<?php
/**
 * File: core/Autoloader.php
 * Beginner-friendly autoloader: a class named "OrderService" is loaded from
 * the first file called "OrderService.php" found in the registered folders
 * (sub-folders included). No Composer required, so the project runs on a
 * plain XAMPP/WAMP install.
 */
declare(strict_types=1);

final class Autoloader
{
    /** @var array<string,string> class name => file path */
    private static array $map = [];

    public static function register(array $folders): void
    {
        foreach ($folders as $folder) {
            $dir = BASE_PATH . '/' . $folder;
            if (!is_dir($dir)) {
                continue;
            }
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->getExtension() === 'php') {
                    self::$map[$file->getBasename('.php')] ??= $file->getPathname();
                }
            }
        }
        spl_autoload_register(static function (string $class): void {
            if (isset(self::$map[$class])) {
                require_once self::$map[$class];
            }
        });
    }
}
