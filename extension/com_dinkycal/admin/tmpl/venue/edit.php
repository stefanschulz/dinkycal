<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Venue\HtmlView;
use Dinkycal\Component\Dinkycal\Administrator\Helper\GeocoderHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/** @var HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->useScript('keepalive')
    ->useScript('form.validate');
// Leaflet ships with the component (media/vendor/leaflet, with its licence), so only the tiles come from outside.
$wa->registerAndUseStyle('leaflet', 'media/com_dinkycal/vendor/leaflet/leaflet.min.css', ['version' => '1.9.4']);
$wa->registerAndUseScript('leaflet', 'media/com_dinkycal/vendor/leaflet/leaflet.min.js', ['version' => '1.9.4'], ['defer' => true]);
$wa->registerAndUseScript('com_dinkycal.address-map', 'com_dinkycal/address-map.js', [], ['defer' => true], ['leaflet']);
$wa->registerAndUseScript(
    'com_dinkycal.venue-form',
    'com_dinkycal/venue-form.js',
    [],
    ['defer' => true],
    ['com_dinkycal.address-map']
);
Text::script('COM_DINKYCAL_MAP_NO_ADDRESS');
Text::script('COM_DINKYCAL_MAP_ADDRESS_NOT_FOUND');
Text::script('COM_DINKYCAL_MAP_LOAD_ERROR');
Text::script('COM_DINKYCAL_MAP_TAKE_PICTURE');
Text::script('COM_DINKYCAL_MAP_PICTURE_TAKEN');
Text::script('COM_DINKYCAL_MAP_PICTURE_NEEDS_MARKER');
Text::script('COM_DINKYCAL_MAP_PICTURE_OUTDATED');
Text::script('COM_DINKYCAL_MAP_SEARCH');
Text::script('COM_DINKYCAL_MAP_CLICK_HINT');
Text::script('COM_DINKYCAL_MAP_ADDRESS_CHANGED');
Text::script('COM_DINKYCAL_MAP_VENUE_WITHOUT_POSITION');
$this->getDocument()->addScriptOptions('com_dinkycal.geocoder', ['url' => GeocoderHelper::url()]);
?>

<form
    action="<?php echo Route::_('index.php?option=com_dinkycal&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post"
    name="adminForm"
    id="venue-form"
    aria-label="<?php echo Text::_('COM_DINKYCAL_VENUE_' . ((int) $this->item->id === 0 ? 'NEW' : 'EDIT'), true); ?>"
    class="form-validate"
>
    <?php echo LayoutHelper::render('joomla.edit.title_alias', $this); ?>

    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'myTab', ['active' => 'details', 'recall' => true, 'breakpoint' => 768]); ?>
        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'details', Text::_('JDETAILS')); ?>
        <div class="row">
            <div class="col-lg-9">
                <?php echo $this->form->renderField('address'); ?>
                <?php echo $this->form->renderField('lat'); ?>
                <?php echo $this->form->renderField('lon'); ?>
                <?php echo $this->form->renderField('map_zoom'); ?>
                <?php echo $this->form->renderField('map_picture'); ?>
                <?php $picture = (string) ($this->item->map_image ?? ''); ?>
                <?php if ($picture !== '' && is_file(JPATH_ROOT . '/' . $picture)) : ?>
                    <div class="control-group">
                        <div class="control-label"><?php echo Text::_('COM_DINKYCAL_VENUE_MAP_PICTURE'); ?></div>
                        <div class="controls">
                            <img id="dinkycal-map-picture" src="<?php echo $this->escape(Uri::root(true) . '/' . $picture); ?>" alt="" class="img-fluid border">
                        </div>
                    </div>
                <?php endif; ?>
                <?php echo $this->form->renderField('description'); ?>
            </div>
            <div class="col-lg-3">
                <?php echo $this->form->renderField('published'); ?>
                <?php echo $this->form->renderField('id'); ?>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <?php echo $this->form->renderControlFields(); ?>
</form>
