<?php
declare(strict_types=1);

use App\Model\LegalSectionRepository;
use App\Model\NavigationRepository;
use App\Model\ReferenceRepository;
use App\Model\ResponsiveImageManager;
use App\Model\SiteContentRepository;

if (PHP_SAPI !== 'cli') {
	fwrite(STDERR, "Tento nástroj lze spustit pouze z příkazové řádky.\n");
	exit(1);
}

$container = require dirname(__DIR__) . '/bootstrap.php';
$container->getByType(SiteContentRepository::class)->seedDefaults();
$container->getByType(NavigationRepository::class)->seedDefaults();
$container->getByType(LegalSectionRepository::class)->seedDefaults();
$container->getByType(ReferenceRepository::class)->seedDefaults();
$images = $container->getByType(ResponsiveImageManager::class);
foreach (require dirname(__DIR__) . '/data/site-content.php' as $key => $value) {
	if (str_starts_with($key, 'home.image.')) {
		$images->ensureResponsiveVariants($value);
	}
}

fwrite(STDOUT, "Výchozí obsah, navigace, GDPR, reference a responzivní fotografie byly připraveny.\n");
