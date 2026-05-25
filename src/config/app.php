<?php

// Fallbacks para ambiente local quando src/theme não aponta para um tema.
// Em produção, APP_NAME e APP_TAGLINE já estão definidos pelo theme/identity.php.
defined('APP_NAME')    || define('APP_NAME',    'Ponto Árabe');
defined('APP_TAGLINE') || define('APP_TAGLINE', 'Peça pelo celular, retire na hora');

define('APP_VERSION', '1.0.0');
