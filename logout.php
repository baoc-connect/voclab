<?php

/**
 * User logout endpoint.
 *
 * This script clears the current authenticated session
 * and redirects the user to the login page.
 */

require_once __DIR__ . '/app/auth.php';
require_once __DIR__ . '/app/i18n.php';

logout_user();

redirect(authentication_url('login'));