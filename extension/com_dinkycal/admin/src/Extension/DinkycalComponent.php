<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\MVCComponent;

/**
 * The component object: Joomla's MVC component plus the router service, so the site application
 * builds and parses DinkyCal URLs with Site\Service\Router (see services/provider.php).
 */
class DinkycalComponent extends MVCComponent implements RouterServiceInterface
{
    use RouterServiceTrait;
}
