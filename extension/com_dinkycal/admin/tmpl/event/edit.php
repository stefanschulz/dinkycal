<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Event\HtmlView;
use Dinkycal\Component\Dinkycal\Administrator\Helper\GeocoderHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var HtmlView $this */

$dateFormat = Text::_(ComponentHelper::getParams('com_dinkycal')->get('date_format', 'DATE_FORMAT_LC3'));

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')
    ->useScript('form.validate');
$wa->registerAndUseScript('com_dinkycal.event-form', 'com_dinkycal/event-form.js', [], ['defer' => true]);
// Leaflet ships with the component (media/vendor/leaflet, with its licence), so only the tiles come from outside.
$wa->registerAndUseStyle('leaflet', 'media/com_dinkycal/vendor/leaflet/leaflet.min.css', ['version' => '1.9.4']);
$wa->registerAndUseScript('leaflet', 'media/com_dinkycal/vendor/leaflet/leaflet.min.js', ['version' => '1.9.4'], ['defer' => true]);
$wa->registerAndUseScript('com_dinkycal.address-map', 'com_dinkycal/address-map.js', [], ['defer' => true], ['leaflet']);
$wa->registerAndUseScript(
    'com_dinkycal.event-venue-map',
    'com_dinkycal/event-venue-map.js',
    [],
    ['defer' => true],
    ['com_dinkycal.address-map', 'com_dinkycal.event-form']
);
Text::script('COM_DINKYCAL_WARNING_END_DATE_BEFORE_START_DATE');
Text::script('COM_DINKYCAL_WARNING_END_TIME_BEFORE_START_TIME');
Text::script('COM_DINKYCAL_WARNING_CATEGORY_REQUIRED');
Text::script('COM_DINKYCAL_EVENT_SAVE_AS_VENUE');
Text::script('COM_DINKYCAL_EVENT_SAVE_AS_VENUE_SUCCESS');
Text::script('COM_DINKYCAL_EVENT_SAVE_AS_VENUE_EXISTING');
Text::script('COM_DINKYCAL_EVENT_SAVE_AS_VENUE_SIMILAR');
Text::script('COM_DINKYCAL_MAP_NO_ADDRESS');
Text::script('COM_DINKYCAL_MAP_ADDRESS_NOT_FOUND');
Text::script('COM_DINKYCAL_MAP_LOAD_ERROR');
Text::script('COM_DINKYCAL_MAP_SEARCH');
Text::script('COM_DINKYCAL_MAP_CLICK_HINT');
Text::script('COM_DINKYCAL_MAP_ADDRESS_CHANGED');
Text::script('COM_DINKYCAL_MAP_VENUE_WITHOUT_POSITION');
$this->getDocument()->addScriptOptions('com_dinkycal.geocoder', ['url' => GeocoderHelper::url()]);
Text::script('JERROR_AN_ERROR_HAS_OCCURRED');
?>

<form
    action="<?php echo Route::_('index.php?option=com_dinkycal&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post"
    name="adminForm"
    id="event-form"
    aria-label="<?php echo Text::_('COM_DINKYCAL_EVENT_' . ((int) $this->item->id === 0 ? 'NEW' : 'EDIT'), true); ?>"
    class="form-validate"
>
    <?php echo LayoutHelper::render('joomla.edit.title_alias', $this); ?>

    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'myTab', ['active' => 'details', 'recall' => true, 'breakpoint' => 768]); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'details', Text::_('JDETAILS')); ?>
        <div class="row">
            <div class="col-lg-9">
                <div class="row">
                    <div class="col-md-6">
                        <?php echo $this->form->renderField('date_from'); ?>
                    </div>
                    <div class="col-md-6">
                        <?php // The description follows the button, so the button visibly belongs to the end date. ?>
                        <?php echo $this->form->renderField('date_to', null, null, ['hiddenDescription' => true]); ?>
                        <div class="control-group dinkycal-date-copy">
                            <div class="control-label"></div>
                            <div class="controls">
                                <?php // Outside the calendar field on purpose: Joomla's calendar takes the first <button> inside it as its own. ?>
                                <button type="button" id="dinkycal-copy-start-date" class="btn btn-sm btn-secondary" disabled>
                                    <?php echo Text::_('COM_DINKYCAL_EVENT_COPY_START_DATE'); ?>
                                </button>
                                <div id="jform_date_to-desc">
                                    <small class="form-text"><?php echo Text::_('COM_DINKYCAL_FIELD_DATE_TO_DESC'); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <?php echo $this->form->renderField('time_from'); ?>
                    </div>
                    <div class="col-md-6">
                        <?php echo $this->form->renderField('time_to'); ?>
                    </div>
                </div>
                <?php echo $this->form->renderField('link'); ?>
                <?php echo $this->form->renderField('image'); ?>
                <?php echo $this->form->renderField('description'); ?>
            </div>
            <div class="col-lg-3">
                <?php echo $this->form->renderField('category_id'); ?>
                <?php echo $this->form->renderField('tag_ids'); ?>
                <?php echo $this->form->renderField('published'); ?>
                <?php echo $this->form->renderField('notice'); ?>
                <?php echo $this->form->renderField('notice_text'); ?>
                <?php echo $this->form->renderField('id'); ?>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'venue', Text::_('COM_DINKYCAL_EVENT_TAB_VENUE')); ?>
        <div class="row">
            <div class="col-lg-9">
                <?php echo $this->form->renderField('venue_id'); ?>
                <?php echo $this->form->renderField('location'); ?>
                <?php echo $this->form->renderField('address'); ?>
                <div
                    id="dinkycal-admin-venue-map"
                    class="dinkycal-event-map mt-2"
                    style="height: 300px;"
                ><?php echo Text::_('COM_DINKYCAL_MAP_NO_ADDRESS'); ?></div>
            </div>
        </div>
        <script>
            window.dinkycalVenueAddresses = <?php echo json_encode(
                $this->getVenueAddresses(),
                \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT
            ); ?>;
            window.dinkycalVenuePositions = <?php echo json_encode(
                (object) $this->getVenuePositions(),
                \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT
            ); ?>;
        </script>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'tour', Text::_('COM_DINKYCAL_EVENT_TAB_TOUR')); ?>
        <?php $tourDates = $this->getTourDates(); ?>
        <div class="row">
            <div class="col-lg-9">
                <?php if ($tourDates) : ?>
                    <p><?php echo Text::sprintf('COM_DINKYCAL_TOUR_MEMBER', \count($tourDates)); ?></p>
                    <table class="table table-sm w-auto">
                        <caption class="visually-hidden"><?php echo Text::_('COM_DINKYCAL_EVENT_TAB_TOUR'); ?></caption>
                        <tbody>
                            <?php foreach ($tourDates as $date) : ?>
                                <tr>
                                    <td class="text-nowrap">
                                        <?php // $tz=false: calendar dates, not UTC instants. ?>
                                        <?php echo HTMLHelper::_('date', $date->date_from, $dateFormat, false); ?>
                                        <?php if ($date->date_to !== $date->date_from) : ?>
                                            &ndash; <?php echo HTMLHelper::_('date', $date->date_to, $dateFormat, false); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?php echo Route::_('index.php?option=com_dinkycal&task=event.edit&id=' . (int) $date->id); ?>">
                                            <?php echo $this->escape($date->title); ?></a>
                                        <?php if ((int) $date->published !== 1) : ?>
                                            <span class="badge bg-secondary"><?php echo Text::_('JUNPUBLISHED'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted"><?php echo $this->escape($date->venue_title ?: $date->location); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php echo $this->form->renderField('leave_tour'); ?>
                <?php else : ?>
                    <p><?php echo Text::_('COM_DINKYCAL_TOUR_NONE'); ?></p>
                    <p class="text-muted"><?php echo Text::_('COM_DINKYCAL_TOUR_HOWTO'); ?></p>
                <?php endif; ?>
                <?php echo $this->form->renderField('join_tour'); ?>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <?php echo $this->form->renderControlFields(); ?>
</form>
