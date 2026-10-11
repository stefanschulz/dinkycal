<?php

namespace Dinkycal\Component\Dinkycal\Site\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Categories\CategoryFactoryInterface;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Factory;
use Joomla\CMS\Menu\AbstractMenu;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Search-engine friendly URLs: an event is `<menu item>/<id>-<alias>` (e.g. /termine/2656-madis-live-tour-2026).
 * The id stays in the URL on purpose - aliases are not unique (the dates of a tour are copies with one
 * alias) - and also makes the URL robust against a renamed event.
 *
 * Views: "events" (the list, with or without category menu item) and its child "event".
 */
class Router extends RouterView
{
    private DatabaseInterface $db;

    /** @var array<int, string> aliases looked up in this request, by event id */
    private array $aliases = [];

    public function __construct(SiteApplication $app, AbstractMenu $menu, ?CategoryFactoryInterface $categoryFactory = null, ?DatabaseInterface $db = null)
    {
        $this->db = $db ?? Factory::getContainer()->get(DatabaseInterface::class);

        $events = new RouterViewConfiguration('events');
        $this->registerView($events);

        $event = new RouterViewConfiguration('event');
        $event->setKey('id')->setParent($events);
        $this->registerView($event);

        parent::__construct($app, $menu);

        $this->attachRule(new MenuRules($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }

    /**
     * The URL segment of an event: "<id>:<alias>" (Joomla turns the colon into a hyphen). Links built by
     * the component already carry the alias (`id=2656:alias`); a bare id gets its alias looked up.
     *
     * @param   string  $id     "2656" or "2656:alias"
     * @param   array   $query  The request that is built right now
     *
     * @return  array|string
     */
    public function getEventSegment($id, $query)
    {
        $id = (string) $id;

        if (str_contains($id, ':')) {
            return [(int) $id => $id];
        }

        $number = (int) $id;
        $alias  = $this->getAlias($number);

        return [$number => $alias !== '' ? $number . ':' . $alias : (string) $number];
    }

    /**
     * The event id of a URL segment ("2656-madis-live-tour-2026" -> 2656). The alias has to be the one the
     * event has: an old URL of another extension (iCagenda's `/kalender/407-stromspiesser-xxi`) carries ids
     * of its own, and taking just the number would show an unrelated event under it. A segment that does
     * not fit answers 404 - which is also what lets Joomla's redirect component forward such old URLs.
     *
     * @param   string  $segment  Segment to retrieve the ID for
     * @param   array   $query    The request that is parsed right now
     *
     * @return  int|false
     */
    public function getEventId($segment, $query)
    {
        // Joomla hands the segment over with the first hyphen turned back into a colon.
        if (!preg_match('/^(\d+)(?:[:-](.*))?$/s', (string) $segment, $m)) {
            return false;
        }

        $id = (int) $m[1];

        return $id > 0 && $this->getAlias($id) === ($m[2] ?? '') ? $id : false;
    }

    private function getAlias(int $id): string
    {
        if ($id <= 0) {
            return '';
        }

        if (!isset($this->aliases[$id])) {
            $query = $this->db->createQuery()
                ->select($this->db->quoteName('alias'))
                ->from($this->db->quoteName('#__dinkycal_events'))
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER);
            $this->db->setQuery($query);

            $this->aliases[$id] = (string) $this->db->loadResult();
        }

        return $this->aliases[$id];
    }
}
