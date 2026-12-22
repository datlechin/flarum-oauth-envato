<?php

/*
 * This file is part of datlechin/flarum-oauth-envato.
 *
 * Copyright (c) 2023 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Flarum\Testing\integration\Setup\SetupScript;
use Flarum\Testing\integration\UsesTmpDir;

require __DIR__.'/../vendor/autoload.php';

// flarum/phpstan installs the test site in every PHPStan worker when there is
// none, and the workers race. Install it once here instead.
$tmp = (new class() {
    use UsesTmpDir;
})->tmpDir();

if (file_exists("$tmp/config.php")) {
    return;
}

(new SetupScript())->run();
