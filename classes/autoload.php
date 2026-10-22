<?php
defined('ABSPATH') || exit;
spl_autoload_register(static function ($class) {
    $prefix = 'Raschgroup\\SeoSuite\\';

    $baseDir = __DIR__ . '/';

	$len = strlen($prefix);

	if (strncmp($prefix, $class, $len) !== 0) {
		return;
	}

	$relativeClass = substr($class, $len);

	$file = $baseDir .
		str_replace('\\', '/', $relativeClass) .
		'.php';

	if (is_file($file)) {
		require_once $file;
	}
});
