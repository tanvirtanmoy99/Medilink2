<?php
/**
 * Minimal PSR-4-style autoloader: App\Foo\Bar  ->  src/Foo/Bar.php
 * No Composer dependency so the project runs from a plain PHP install.
 */

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = BASE_PATH . '/src/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($path)) {
        require $path;
    }
});
