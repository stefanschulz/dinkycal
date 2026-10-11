<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Extension\DinkycalComponent;
use Joomla\CMS\Component\Router\RouterFactoryInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Dinkycal\\Component\\Dinkycal'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Dinkycal\\Component\\Dinkycal'));
        $container->registerServiceProvider(new RouterFactory('\\Dinkycal\\Component\\Dinkycal'));

        $container->set(
            ComponentInterface::class,
            function (Container $container) {
                $component = new DinkycalComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));
                $component->setRouterFactory($container->get(RouterFactoryInterface::class));

                return $component;
            }
        );
    }
};
