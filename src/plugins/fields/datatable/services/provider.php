<?php

/**
 * @package     DataTable
 *
 * @copyright   Copyright (C) 2026 Yepr, Herman Peeren. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Yepr\Plugin\Fields\DataTable\Extension\DataTable;

/**
 * The composition root: the only place the plugin is put together.
 *
 * The plugin is a lazy proxy: it is only built when one of its events is dispatched.
 */
return new class () implements ServiceProviderInterface {
	public function register(Container $container): void
	{
		$container->set(
			PluginInterface::class,
			$container->lazy(DataTable::class, function (Container $container) {
				$plugin = new DataTable((array) PluginHelper::getPlugin('fields', 'datatable'));
				$plugin->setApplication(Factory::getApplication());

				return $plugin;
			})
		);
	}
};
