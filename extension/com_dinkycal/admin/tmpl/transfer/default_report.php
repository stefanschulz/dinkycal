<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Transfer\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var HtmlView $this */

$report = $this->importReport;
$result = $report['result'] ?? null;
?>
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
            (int) $result['source']['venues'],
            (int) ($result['source']['tags'] ?? 0)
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
        'COM_DINKYCAL_TRANSFER_REPORT_TAGS_CREATED'       => $result['tags_created'] ?? 0,
        'COM_DINKYCAL_TRANSFER_REPORT_TAGS_REUSED'        => $result['tags_reused'] ?? 0,
        'COM_DINKYCAL_TRANSFER_REPORT_EVENT_TAGS_ADDED'   => $result['event_tags_added'] ?? 0,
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
