<?php

use Tests\Integration\Certificacion\Support\ContextoCertificacion;

require_once dirname(__DIR__, 3).'/vendor/autoload.php';

ini_set('zend.exception_ignore_args', '1');
ContextoCertificacion::exigir();
