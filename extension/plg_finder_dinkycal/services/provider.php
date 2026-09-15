<?php

defined('_JEXEC') or die;

use Dinkycal\Plugin\Finder\Dinkycal\Extension\Dinkycal;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(Dinkycal::class, function (Container $container) {
                $plugin = new Dinkycal((array) PluginHelper::getPlugin('finder', 'dinkycal'));
                $plugin->setApplication(Factory::getApplication());
                $plugin->setDatabase($container->get(DatabaseInterface::class));

                return $plugin;
            })
        );
    }
};
