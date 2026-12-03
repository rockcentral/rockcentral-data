<?php
/**
 * Compatibility entry point for isolated Lucky Seven regression tests.
 * The laptop-independent pilot deployer currently publishes only
 * rewards/lib/registration.php. Keep public and CLI behaviour identical.
 */
declare(strict_types=1);
require_once __DIR__.'/registration.php';
