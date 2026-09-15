<?php

namespace Dinkycal\Module\Dinkycal\Site\Dispatcher;

defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData(): array|false
    {
        // AbstractModuleDispatcher::getLayoutData() is documented as `array|false` - false
        // tells dispatch() to skip rendering entirely. The base implementation always
        // returns an array, but we still honour the contract instead of assuming that.
        $data = parent::getLayoutData();

        if ($data === false) {
            return false;
        }

        $data['items'] = $this->getHelperFactory()
            ->getHelper('DinkycalHelper')
            ->getEvents($data['params'], $this->getApplication());

        return $data;
    }
}
