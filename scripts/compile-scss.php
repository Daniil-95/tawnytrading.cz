<?php
declare(strict_types=1);

use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\OutputStyle;

require dirname(__DIR__) . '/vendor/autoload.php';

$source = dirname(__DIR__) . '/src/scss/main.scss';
$destination = dirname(__DIR__) . '/www/assets/css/site.css';
$compiler = new Compiler();
$compiler->setImportPaths(dirname($source));
$compiler->setOutputStyle(OutputStyle::COMPRESSED);
$result = $compiler->compileString((string) file_get_contents($source), $source);

if (file_put_contents($destination, $result->getCss()) === false) {
	fwrite(STDERR, "CSS se nepodařilo zapsat do {$destination}.\n");
	exit(1);
}

fwrite(STDOUT, "CSS zkompilováno: {$destination}\n");
