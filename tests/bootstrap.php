<?php

declare(strict_types=1);

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/app/vendor/autoload.php';

(new Dotenv())->bootEnv(dirname(__DIR__) . '/app/.env');
