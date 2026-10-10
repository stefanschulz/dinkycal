<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Event\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')
    ->useScript('form.validate');
$wa->registerAndUseScript('com_dinkycal.event-form', 'com_dinkycal/event-form.js', [], ['defer' => true]);
$wa->registerAndUseStyle('leaflet', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css');
$wa->registerAndUseScript('leaflet', 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js', [], ['defer' => true]);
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
Text::script('COM_DINKYCAL_EVENT_SAVE_AS_VENUE');
Text::script('COM_DINKYCAL_EVENT_SAVE_AS_VENUE_SUCCESS');
Text::script('COM_DINKYCAL_MAP_NO_ADDRESS');
Text::script('COM_DINKYCAL_MAP_ADDRESS_NOT_FOUND');
Text::script('COM_DINKYCAL_MAP_LOAD_ERROR');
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
                        <?php echo $this->form->renderField('date_to'); ?>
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
                <?php echo $this->form->renderField('published'); ?>
                <?php echo $this->form->renderField('cancelled'); ?>
                <?php echo $this->form->renderField('cancelled_label'); ?>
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
        </script>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <?php echo $this->form->renderControlFields(); ?>
</form>
