<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Events\HtmlView;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var HtmlView $this */

['user' => $user, 'userId' => $userId, 'listOrder' => $listOrder, 'listDirn' => $listDirn] = $this->prepareListDisplayVars();

$dateFormat = Text::_(ComponentHelper::getParams('com_dinkycal')->get('date_format', 'DATE_FORMAT_LC3'));
?>
<form action="<?php echo Route::_('index.php?option=com_dinkycal&view=events'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
                <?php if (empty($this->items)) : ?>
                    <div class="alert alert-info">
                        <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
                        <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
                    </div>
                <?php else : ?>
                    <table class="table" id="eventList"
                        data-venue-confirm="<?php echo $this->escape(Text::_('COM_DINKYCAL_BATCH_VENUE_CONFIRM')); ?>">
                        <caption class="visually-hidden">
                            <?php echo Text::_('COM_DINKYCAL_EVENTS_TABLE_CAPTION'); ?>,
                            <span id="orderedBy"><?php echo Text::_('JGLOBAL_SORTED_BY'); ?> </span>,
                            <span id="filteredBy"><?php echo Text::_('JGLOBAL_FILTERED_BY'); ?></span>
                        </caption>
                        <thead>
                            <tr>
                                <td class="w-1 text-center">
                                    <?php echo HTMLHelper::_('grid.checkall'); ?>
                                </td>
                                <th scope="col" class="w-1 text-center">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.published', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="w-15 d-none d-md-table-cell">
                                    <?php echo Text::_('COM_DINKYCAL_FIELD_CATEGORY_LABEL'); ?>
                                </th>
                                <th scope="col" class="w-15 d-none d-lg-table-cell">
                                    <?php echo Text::_('COM_DINKYCAL_EVENTS_COL_VENUE'); ?>
                                </th>
                                <th scope="col" class="w-15 d-none d-md-table-cell">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_DINKYCAL_FIELD_DATE_FROM_LABEL', 'a.date_from', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="w-5 d-none d-md-table-cell">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($this->items as $i => $item) :
                                $canEdit    = $user->authorise('core.edit', 'com_dinkycal');
                                $canCheckin = $user->authorise('core.manage', 'com_checkin') || $item->checked_out == $userId || is_null($item->checked_out);
                                $canChange  = $user->authorise('core.edit.state', 'com_dinkycal') && $canCheckin;
                                ?>
                                <?php // The free-text place a batch "set venue" would replace (see admin-events.js). ?>
                                <tr class="row<?php echo $i % 2; ?>"<?php echo !$item->venue_id && ($item->location !== '' || $item->address !== '') ? ' data-freetext="1"' : ''; ?>>
                                    <td class="text-center">
                                        <?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->title); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php echo HTMLHelper::_('jgrid.published', $item->published, $i, 'events.', $canChange, 'cb'); ?>
                                    </td>
                                    <th scope="row">
                                        <div>
                                            <?php if ($item->checked_out) : ?>
                                                <?php echo HTMLHelper::_('jgrid.checkedout', $i, $item->editor, $item->checked_out_time, 'events.', $canCheckin); ?>
                                            <?php endif; ?>
                                            <?php if ($canEdit) : ?>
                                                <a href="<?php echo Route::_('index.php?option=com_dinkycal&task=event.edit&id=' . (int) $item->id); ?>" title="<?php echo Text::_('JACTION_EDIT'); ?> <?php echo $this->escape($item->title); ?>">
                                                    <?php echo $this->escape($item->title); ?></a>
                                            <?php else : ?>
                                                <?php echo $this->escape($item->title); ?>
                                            <?php endif; ?>
                                            <?php if ((int) $item->tour_size > 1) : ?>
                                                <span class="badge dinkycal-badge-tour" title="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_TOUR_BADGE_TITLE', (int) $item->tour_size)); ?>">
                                                    <?php echo $this->escape(Text::sprintf('COM_DINKYCAL_TOUR_BADGE', (int) $item->tour_size)); ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ($item->notice !== '') : ?>
                                                <span class="badge bg-warning text-dark"><?php echo $item->notice_text !== '' ? $this->escape($item->notice_text) : Text::_('COM_DINKYCAL_NOTICE_' . strtoupper($item->notice)); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($item->tags)) : ?>
                                            <div class="small">
                                                <?php foreach ($item->tags as $tag) : ?>
                                                    <span class="badge bg-secondary<?php echo (int) $tag->published === 1 ? '' : ' opacity-50'; ?>"><?php echo $this->escape($tag->title); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </th>
                                    <td class="small d-none d-md-table-cell">
                                        <?php echo $item->category_title ? $this->escape($item->category_title) : Text::_('COM_DINKYCAL_FIELD_CATEGORY_NONE'); ?>
                                    </td>
                                    <td class="small d-none d-lg-table-cell">
                                        <?php if ($item->venue_title) : ?>
                                            <?php echo $this->escape($item->venue_title); ?>
                                        <?php elseif ($item->location !== '') : ?>
                                            <span class="fst-italic text-muted" title="<?php echo $this->escape(Text::_('COM_DINKYCAL_EVENTS_FREE_TEXT_VENUE')); ?>"><?php echo $this->escape($item->location); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small d-none d-md-table-cell">
                                        <?php // $tz=false: date_from/date_to are calendar dates without a time component, not UTC instants. ?>
                                        <?php echo HTMLHelper::_('date', $item->date_from, $dateFormat, false); ?>
                                        <?php if ($item->date_to && $item->date_to !== $item->date_from) : ?>
                                            &ndash; <?php echo HTMLHelper::_('date', $item->date_to, $dateFormat, false); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="d-none d-md-table-cell">
                                        <?php echo (int) $item->id; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php echo $this->pagination->getListFooter(); ?>

                    <?php if ($user->authorise('core.edit', 'com_dinkycal')) : ?>
                        <template id="joomla-dialog-batch"><?php echo $this->loadTemplate('batch_body'); ?></template>
                    <?php endif; ?>
                <?php endif; ?>

                <?php echo $this->filterForm->renderControlFields(); ?>
            </div>
        </div>
    </div>
</form>
