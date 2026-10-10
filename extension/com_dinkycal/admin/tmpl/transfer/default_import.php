<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Transfer\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var HtmlView $this */

// Warns before a too large file is sent (the server would drop the whole request).
$this->getDocument()->getWebAssetManager()->registerAndUseScript('com_dinkycal.transfer', 'com_dinkycal/transfer.js', [], ['defer' => true]);

$report = $this->importReport;
$result = $report['result'] ?? null;
?>
<p><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_INTRO'); ?></p>
<ul>
    <li><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RULE_ADD'); ?></li>
    <li><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RULE_MATCH'); ?></li>
    <li><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RULE_IMAGES'); ?></li>
    <li><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RULE_FILTER'); ?></li>
</ul>

<h2 class="h4"><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_FILE_HEADING'); ?></h2>

<form action="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.upload'); ?>" method="post" enctype="multipart/form-data" class="mb-3">
    <label for="dinkycal-upload" class="form-label"><?php echo Text::_('COM_DINKYCAL_TRANSFER_UPLOAD_LABEL'); ?></label>
    <div class="input-group w-auto">
        <input class="form-control" type="file" name="archive" id="dinkycal-upload" accept=".json,.zip,application/json,application/zip" required
            data-max-bytes="<?php echo (int) $this->uploadLimit; ?>"
            data-too-big="<?php echo $this->escape(Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOAD_TOO_BIG', $this->formatSize($this->uploadLimit))); ?>">
        <button type="submit" class="btn btn-secondary"><?php echo Text::_('COM_DINKYCAL_TRANSFER_UPLOAD_BUTTON'); ?></button>
    </div>
    <div class="form-text">
        <?php if ($this->uploadLimit > 0) : ?>
            <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOAD_LIMIT', $this->formatSize($this->uploadLimit)); ?>
        <?php endif; ?>
        <?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_UPLOAD_HINT', '<code>' . $this->escape($this->storage->directory()) . '</code>'); ?>
    </div>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>

<?php if (empty($this->files)) : ?>
    <p><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_NO_FILES'); ?></p>
<?php else : ?>
    <form action="<?php echo Route::_('index.php?option=com_dinkycal&view=transfer'); ?>" method="post" class="mb-4">
        <fieldset>
            <legend class="h6"><?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_CHOOSE'); ?></legend>
            <?php foreach ($this->files as $i => $file) : ?>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="file" id="dinkycal-import-file-<?php echo $i; ?>"
                        value="<?php echo $this->escape($file['name']); ?>"
                        <?php echo ($report['file'] ?? ($i === 0 ? $file['name'] : '')) === $file['name'] ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="dinkycal-import-file-<?php echo $i; ?>">
                        <?php echo $this->escape($file['name']); ?>
                        <span class="text-muted">
                            &ndash; <?php echo $this->formatSize($file['size']); ?>,
                            <?php echo HTMLHelper::_('date', $file['mtime'], Text::_('DATE_FORMAT_LC5')); ?>
                        </span>
                    </label>
                </div>
            <?php endforeach; ?>
        </fieldset>
        <div class="mt-3">
            <button type="submit" class="btn btn-secondary"
                formaction="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.analyze'); ?>">
                <?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_ANALYZE'); ?>
            </button>
            <button type="submit" class="btn btn-primary"
                onclick="return confirm(<?php echo $this->escape(json_encode(Text::_('COM_DINKYCAL_TRANSFER_IMPORT_CONFIRM'))); ?>);"
                formaction="<?php echo Route::_('index.php?option=com_dinkycal&task=transfer.import'); ?>">
                <?php echo Text::_('COM_DINKYCAL_TRANSFER_IMPORT_RUN'); ?>
            </button>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
<?php endif; ?>

<?php if ($result) : ?>
    <h2 class="h4">
        <?php echo Text::_($result['dry_run'] ? 'COM_DINKYCAL_TRANSFER_REPORT_DRY_RUN' : 'COM_DINKYCAL_TRANSFER_REPORT_DONE'); ?>
        <span class="small text-muted"><?php echo $this->escape($report['file']); ?></span>
    </h2>

    <p class="small text-muted">
        <?php echo Text::sprintf(
            'COM_DINKYCAL_TRANSFER_REPORT_SOURCE',
            $this->escape($result['source']['exported_at'] !== '' ? $result['source']['exported_at'] : '?'),
            $this->escape($result['source']['component_version'] !== '' ? $result['source']['component_version'] : '?'),
            (int) $result['source']['events'],
            (int) $result['source']['categories'],
            (int) $result['source']['venues']
        ); ?>
        <?php echo Text::_($result['source']['has_images'] ? 'COM_DINKYCAL_TRANSFER_REPORT_WITH_IMAGES' : 'COM_DINKYCAL_TRANSFER_REPORT_WITHOUT_IMAGES'); ?>
    </p>

    <?php
    $rows = [
        'COM_DINKYCAL_TRANSFER_REPORT_EVENTS_CREATED'     => $result['events_created'],
        'COM_DINKYCAL_TRANSFER_REPORT_EVENTS_EXISTING'    => $result['events_existing'],
        'COM_DINKYCAL_TRANSFER_REPORT_CATEGORIES_CREATED' => $result['categories_created'],
        'COM_DINKYCAL_TRANSFER_REPORT_CATEGORIES_REUSED'  => $result['categories_reused'],
        'COM_DINKYCAL_TRANSFER_REPORT_VENUES_CREATED'     => $result['venues_created'],
        'COM_DINKYCAL_TRANSFER_REPORT_VENUES_REUSED'      => $result['venues_reused'],
        'COM_DINKYCAL_TRANSFER_REPORT_IMAGES_WRITTEN'     => $result['images_written'],
        'COM_DINKYCAL_TRANSFER_REPORT_IMAGES_IDENTICAL'   => $result['images_identical'],
        'COM_DINKYCAL_TRANSFER_REPORT_IMAGES_RENAMED'     => $result['images_renamed'],
        'COM_DINKYCAL_TRANSFER_REPORT_IMAGES_FAILED'      => $result['images_failed'],
        'COM_DINKYCAL_TRANSFER_REPORT_IMAGES_UNAVAILABLE' => $result['images_unavailable'],
    ];
    ?>
    <table class="table table-sm w-auto">
        <tbody>
            <?php foreach ($rows as $labelKey => $value) : ?>
                <tr>
                    <th scope="row" class="fw-normal"><?php echo Text::_($labelKey); ?></th>
                    <td class="text-end"><?php echo (int) $value; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($result['errors']) : ?>
        <h3 class="h5 text-danger"><?php echo Text::sprintf('COM_DINKYCAL_TRANSFER_REPORT_ERRORS', (int) $result['error_count']); ?></h3>
        <ul>
            <?php foreach ($result['errors'] as $error) : ?>
                <li>#<?php echo (int) $error['id']; ?> <?php echo $this->escape($error['title']); ?>: <?php echo $this->escape($error['detail']); ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($result['warnings']) : ?>
        <h3 class="h5"><?php echo Text::_('COM_DINKYCAL_TRANSFER_REPORT_WARNINGS'); ?></h3>
        <?php foreach ($result['warnings'] as $code => $warnings) : ?>
            <details class="mb-2">
                <summary>
                    <strong><?php echo (int) ($result['warning_counts'][$code] ?? \count($warnings)); ?>&times;</strong>
                    <?php echo Text::_('COM_DINKYCAL_TRANSFER_WARNING_' . strtoupper($code)); ?>
                </summary>
                <ul class="mt-2">
                    <?php foreach ($warnings as $warning) : ?>
                        <li>
                            <?php if ($warning['id'] > 0) : ?>#<?php echo (int) $warning['id']; ?><?php endif; ?>
                            <?php echo $this->escape($warning['title']); ?>
                            <?php if ($warning['detail'] !== '') : ?>
                                <span class="text-muted">&ndash; <?php echo $this->escape($warning['detail']); ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
