<?php
declare(strict_types=1);
// Shared page wrapper. The performer slug comes from the owning directory.
require '/home/sites/33b/7/78a0ecb40e/.comedian-builder/portfolio/public-gigs.php';
cpSeedSites();
$slug=basename(dirname(__DIR__));
$site=cpSite($slug);
if(!$site || $site['slug']!==$slug){http_response_code(404);exit('Not found');}
cpRenderPublicGigsPage($site);
