<?php

namespace Dinkycal\Component\Dinkycal\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

trait ListFilterTrait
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

        // Escape LIKE wildcards so "50%" or "a_b" match literally; spaces stay wildcards
        // on purpose so "foo bar" finds "foo ... bar".
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($search));
        $search  = '%' . str_replace(' ', '%', $escaped) . '%';
        $query->where($db->quoteName($titleColumn) . ' LIKE :search')
            ->bind(':search', $search);
    }

    protected function applyPublishedFilter(
        QueryInterface $query,
        DatabaseInterface $db,
        string $published,
        string $column = 'a.published'
    ): void {
        if (is_numeric($published)) {
            $publishedInt = (int) $published;
            $query->where($db->quoteName($column) . ' = :published')
                ->bind(':published', $publishedInt, ParameterType::INTEGER);

            return;
        }

        if ($published === '') {
            $query->where($db->quoteName($column) . ' IN (0, 1)');
        }
    }
}
