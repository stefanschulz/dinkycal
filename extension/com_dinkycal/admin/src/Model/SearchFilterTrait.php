<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

trait SearchFilterTrait
{
    protected function applySearchFilter(
        QueryInterface $query,
        DatabaseInterface $db,
        string $search,
        string $idColumn = 'a.id',
        string $titleColumn = 'a.title'
    ): void {
        if ($search === '') {
            return;
        }

        if (stripos($search, 'id:') === 0) {
            $searchId = (int) substr($search, 3);
            $query->where($db->quoteName($idColumn) . ' = :search')
                ->bind(':search', $searchId, ParameterType::INTEGER);

            return;
        }

        $search = '%' . str_replace(' ', '%', trim($search)) . '%';
        $query->where($db->quoteName($titleColumn) . ' LIKE :search')
            ->bind(':search', $search);
    }
}
