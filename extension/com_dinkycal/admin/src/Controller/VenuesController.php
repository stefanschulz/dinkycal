<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Controller;

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\Model\VenueModel;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;

/**
 * Instantiated by Joomla's ComponentDispatcher from the "venues" view name / "venues.*" task,
 * not referenced directly anywhere in this codebase.
 */
class VenuesController extends AdminController
{
    protected $text_prefix = 'COM_DINKYCAL_VENUES';

    public function getModel($name = 'Venue', $prefix = 'Administrator', $config = ['ignore_request' => true]): BaseDatabaseModel|bool
    {
        return parent::getModel($name, $prefix, $config);
    }

    public const MERGE_STATE_KEY = 'com_dinkycal.venues.merge';

    /** Step 1 of merging: the marked venues go to a page that asks which one to keep. */
    public function mergeForm(): void
    {
        $this->checkToken();

        $list = Route::_('index.php?option=com_dinkycal&view=venues', false);
        $ids  = array_values(array_unique(array_filter(array_map('intval', (array) $this->input->post->get('cid', [], 'array')))));

        if (!$this->allowedToMerge()) {
            $this->setRedirect($list, Text::_('JLIB_APPLICATION_ERROR_ACCESS_FORBIDDEN'), 'error');

            return;
        }

        if (\count($ids) < 2) {
            $this->setRedirect($list, Text::_('COM_DINKYCAL_VENUES_MERGE_SELECT_TWO'), 'warning');

            return;
        }

        if ($this->app instanceof CMSWebApplicationInterface) {
            $this->app->setUserState(self::MERGE_STATE_KEY, $ids);
        }

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=venues&layout=merge', false));
    }

    /** Step 2: the chosen venue stays, the events of the others move to it, the others are deleted. */
    public function merge(): void
    {
        $this->checkToken();

        $list = Route::_('index.php?option=com_dinkycal&view=venues', false);

        if (!$this->allowedToMerge()) {
            $this->setRedirect($list, Text::_('JLIB_APPLICATION_ERROR_ACCESS_FORBIDDEN'), 'error');

            return;
        }

        $keep = $this->input->post->getInt('keep', 0);
        $ids  = (array) $this->input->post->get('cid', [], 'array');

        /** @var VenueModel $model */
        $model = $this->getModel('Venue', 'Administrator', ['ignore_request' => true]);

        try {
            $result = $model->merge($keep, $ids);
        } catch (\RuntimeException $e) {
            $this->setRedirect($list, $e->getMessage(), 'error');

            return;
        }

        if ($this->app instanceof CMSWebApplicationInterface) {
            $this->app->setUserState(self::MERGE_STATE_KEY, null);
        }

        $removed = array_map(
            static fn (array $v): string => $v['title'] . ($v['address'] !== '' ? ' (' . mb_substr($v['address'], 0, 60) . ')' : ''),
            $result['removed']
        );

        $this->setRedirect(
            $list,
            Text::sprintf('COM_DINKYCAL_VENUES_MERGE_DONE', \count($result['removed']), $result['events'], implode('; ', $removed))
        );
    }

    public function cancelMerge(): void
    {
        if ($this->app instanceof CMSWebApplicationInterface) {
            $this->app->setUserState(self::MERGE_STATE_KEY, null);
        }

        $this->setRedirect(Route::_('index.php?option=com_dinkycal&view=venues', false));
    }

    private function allowedToMerge(): bool
    {
        $user = $this->app->getIdentity();

        return $user !== null && $user->authorise('core.edit', 'com_dinkycal') && $user->authorise('core.delete', 'com_dinkycal');
    }
}
