<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Venues\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var HtmlView $this */
?>
<form action="<?php echo Route::_('index.php?option=com_dinkycal&view=venues&layout=merge'); ?>" method="post" name="adminForm" id="adminForm">
    <p><?php echo Text::_('COM_DINKYCAL_VENUES_MERGE_INTRO'); ?></p>

    <table class="table" id="mergeList">
        <caption class="visually-hidden"><?php echo Text::_('COM_DINKYCAL_VENUES_MERGE_TITLE'); ?></caption>
        <thead>
            <tr>
                <th scope="col" class="w-1 text-center"><?php echo Text::_('COM_DINKYCAL_VENUES_MERGE_KEEP'); ?></th>
                <th scope="col"><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                <th scope="col"><?php echo Text::_('COM_DINKYCAL_FIELD_ADDRESS_LABEL'); ?></th>
                <th scope="col" class="w-10 text-end"><?php echo Text::_('COM_DINKYCAL_VENUES_COL_EVENTS'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->mergeVenues as $venue) : ?>
                <tr>
                    <td class="text-center">
                        <input type="radio" class="form-check-input" name="keep" id="keep-<?php echo (int) $venue->id; ?>"
                            value="<?php echo (int) $venue->id; ?>"<?php echo (int) $venue->id === $this->mergeSuggested ? ' checked' : ''; ?>>
                        <input type="hidden" name="cid[]" value="<?php echo (int) $venue->id; ?>">
                    </td>
                    <th scope="row">
                        <label for="keep-<?php echo (int) $venue->id; ?>" class="mb-0 fw-bold"><?php echo $this->escape($venue->title); ?></label>
                        <span class="small text-muted">#<?php echo (int) $venue->id; ?></span>
                    </th>
                    <td class="small"><?php echo $this->escape($venue->address); ?></td>
                    <td class="text-end"><?php echo (int) $venue->event_count; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="alert alert-warning">
        <span class="icon-exclamation-triangle" aria-hidden="true"></span>
        <?php echo Text::_('COM_DINKYCAL_VENUES_MERGE_WARNING'); ?>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
