<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View;

defined('_JEXEC') or die;

use Joomla\CMS\User\User;

/**
 * Shared setup for the admin list templates (Events/Categories default.php):
 * the "table.columns"/"multiselect" web assets and the current user/list-ordering
 * variables every such template needs.
 */
trait AdminListViewTrait
{
    /**
     * @return array{user: User, userId: int, listOrder: string, listDirn: string}
     */
    protected function prepareListDisplayVars(): array
    {
        $this->getDocument()->getWebAssetManager()
            ->useScript('table.columns')
            ->useScript('multiselect');

        $user = $this->getCurrentUser();

        return [
            'user'      => $user,
            'userId'    => $user->id,
            'listOrder' => $this->escape($this->state->get('list.ordering')),
            'listDirn'  => $this->escape($this->state->get('list.direction')),
        ];
    }
}
