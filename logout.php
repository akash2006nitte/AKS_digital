<?php
/**
 * AKS Digital - Logout
 */

require_once __DIR__ . '/config.php';

logout_user();
redirect(BASE_URL . '/login.php');
