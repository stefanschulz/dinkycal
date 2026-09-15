<?php

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Dinkycal\Component\Dinkycal\Administrator\View\Events\HtmlView $this */
?>
<form action="<?php echo Route::_('index.php?option=com_dinkycal&view=events'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <?php if (empty($this->items)) : ?>
                <div class="alert alert-info">
                    <?php echo Text::_('COM_DINKYCAL_NO_EVENTS_FOUND'); ?>
                </div>
            <?php else : ?>
                <table class="table" id="eventList">
                    <caption class="visually-hidden">
                        <?php echo Text::_('COM_DINKYCAL_MANAGER_EVENTS'); ?>
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col"><?php echo Text::_('JSTATUS'); ?></th>
                            <th scope="col"><?php echo Text::_('JGLOBAL_TITLE'); ?></th>
                            <th scope="col" style="width: 8ch"><?php echo Text::_('JGRID_HEADING_ID'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($this->items as $item) : ?>
                        <tr>
                            <td><?php echo (int) $item->published; ?></td>
                            <td><?php echo $this->escape($item->title); ?></td>
                            <td><?php echo (int) $item->id; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php echo $this->pagination->getListFooter(); ?>
            <?php endif; ?>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
