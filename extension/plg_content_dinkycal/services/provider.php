<?php

defined('_JEXEC') or die;

use Dinkycal\Plugin\Content\Dinkycal\Extension\Dinkycal;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(Dinkycal::class, function (Container $container) {
                $plugin = new Dinkycal((array) PluginHelper::getPlugin('content', 'dinkycal'));

                // This closure only ever runs while the DI container resolves a plugin for an
                // already-running application (plugins are booted from inside
                // CMSApplication::execute()), so Factory::getApplication() cannot realistically
                // throw here - same as in Joomla core's own content plugin providers (e.g.
                // plg_content_loadmodule), which don't guard this call either.
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            })
        );
    }
};
