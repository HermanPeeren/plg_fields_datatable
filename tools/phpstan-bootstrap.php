<?php

/**
 * The Joomla constants the plugin reads.
 *
 * Joomla defines these when an application boots, so they exist at runtime but
 * in no file an analyser reads. Only the ones this plugin uses are here.
 */

declare(strict_types=1);

// The Joomla version, which the install script checks.
\define('JVERSION', '6.2.2');

// Where plugins are installed, which the form field reads to find its layout.
\define('JPATH_PLUGINS', __DIR__ . '/../joomla/plugins');
