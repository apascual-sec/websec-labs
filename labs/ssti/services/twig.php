<?php
/** Renders the template on standard input with Twig. Run by render.py for the seating cards. */
declare(strict_types=1);

if (!function_exists('trigger_deprecation')) {
    function trigger_deprecation(string $package, string $version, string $message, mixed ...$args): void
    {
    }
}
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'Twig\\')) {
        $file = '/opt/twig/src/' . str_replace('\\', '/', substr($class, 5)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
foreach (['core', 'debug', 'escaper', 'string_loader'] as $shim) {
    require '/opt/twig/src/Resources/' . $shim . '.php';
}

try {
    $twig = new \Twig\Environment(new \Twig\Loader\ArrayLoader(['card' => (string) stream_get_contents(STDIN)]), ['autoescape' => false]);
    echo $twig->render('card', json_decode((string) getenv('CONTEXT'), true) ?: []);
} catch (\Throwable $problem) {
    fwrite(STDERR, get_class($problem) . ': ' . $problem->getMessage());
    exit(1);
}
