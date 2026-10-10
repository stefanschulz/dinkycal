<?php

defined('_JEXEC') or die;

use Dinkycal\Component\Dinkycal\Administrator\View\Migration\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var HtmlView $this */

$report = $this->report;
$result = $report['result'] ?? null;
?>
<div class="main-card p-4">
    <p><?php echo Text::_('COM_DINKYCAL_MIGRATION_INTRO'); ?></p>

    <?php if (!$this->available) : ?>
        <div class="alert alert-warning"><?php echo Text::_('COM_DINKYCAL_MIGRATION_NOT_AVAILABLE'); ?></div>
    <?php else : ?>
        <h2 class="h4"><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULES_HEADING'); ?></h2>
        <ul>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_PERIOD'); ?></li>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_DATES'); ?></li>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_TIME'); ?></li>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_VENUE'); ?></li>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_DESCRIPTION'); ?></li>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_LINK'); ?></li>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_NOTICE'); ?></li>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_DROPPED'); ?></li>
            <li><?php echo Text::_('COM_DINKYCAL_MIGRATION_RULE_RERUN'); ?></li>
        </ul>

        <form action="<?php echo Route::_('index.php?option=com_dinkycal&view=migration'); ?>" method="post" class="mb-4">
            <button type="submit" class="btn btn-secondary"
                formaction="<?php echo Route::_('index.php?option=com_dinkycal&task=migration.analyze'); ?>">
                <?php echo Text::_('COM_DINKYCAL_MIGRATION_ANALYZE'); ?>
            </button>
            <button type="submit" class="btn btn-primary"
                onclick="return confirm(<?php echo $this->escape(json_encode(Text::_('COM_DINKYCAL_MIGRATION_RUN_CONFIRM'))); ?>);"
                formaction="<?php echo Route::_('index.php?option=com_dinkycal&task=migration.run'); ?>">
                <?php echo Text::_('COM_DINKYCAL_MIGRATION_RUN'); ?>
            </button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>

        <?php if ($report) : ?>
            <h2 class="h4">
                <?php echo Text::_($report['dry_run'] ? 'COM_DINKYCAL_MIGRATION_REPORT_DRY_RUN' : 'COM_DINKYCAL_MIGRATION_REPORT_DONE'); ?>
            </h2>

            <?php
            $rows = [
                'COM_DINKYCAL_MIGRATION_SOURCE_EVENTS'      => $report['stats']['source_events'],
                'COM_DINKYCAL_MIGRATION_SOURCE_CATEGORIES'  => $report['stats']['source_categories'],
                'COM_DINKYCAL_MIGRATION_EVENTS_CREATED'     => $result['events_created'],
                'COM_DINKYCAL_MIGRATION_EVENTS_EXISTING'    => $result['events_existing'],
                'COM_DINKYCAL_MIGRATION_EXTRA_DATE_EVENTS'  => $report['stats']['extra_date_events'],
                'COM_DINKYCAL_MIGRATION_CATEGORIES_CREATED' => $result['categories_created'],
                'COM_DINKYCAL_MIGRATION_CATEGORIES_REUSED'  => $result['categories_reused'],
                'COM_DINKYCAL_MIGRATION_VENUES_CREATED'     => $result['venues_created'],
                'COM_DINKYCAL_MIGRATION_VENUES_REUSED'      => $result['venues_reused'],
                'COM_DINKYCAL_MIGRATION_FREE_TEXT_PLACES'   => $report['stats']['free_text_places'],
                'COM_DINKYCAL_MIGRATION_WITH_LINK'          => $report['stats']['with_link'],
                'COM_DINKYCAL_MIGRATION_NOTICE_CANCELLED'   => $report['stats']['notice_cancelled'] ?? 0,
                'COM_DINKYCAL_MIGRATION_NOTICE_SOLDOUT'     => $report['stats']['notice_soldout'] ?? 0,
                'COM_DINKYCAL_MIGRATION_NOTICE_CHANGED'     => $report['stats']['notice_changed'] ?? 0,
                'COM_DINKYCAL_MIGRATION_SKIPPED_EVENTS'     => $report['stats']['skipped_events'],
                'COM_DINKYCAL_MIGRATION_GEO_DROPPED'        => $report['stats']['with_geo_dropped'],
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
                <h3 class="h5 text-danger"><?php echo Text::sprintf('COM_DINKYCAL_MIGRATION_ERRORS', \count($result['errors'])); ?></h3>
                <ul>
                    <?php foreach ($result['errors'] as $error) : ?>
                        <li>#<?php echo (int) $error['source_id']; ?> <?php echo $this->escape($error['title']); ?>: <?php echo $this->escape($error['detail']); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($report['warnings']) : ?>
                <h3 class="h5"><?php echo Text::_('COM_DINKYCAL_MIGRATION_WARNINGS'); ?></h3>
                <?php foreach ($report['warnings'] as $code => $warnings) : ?>
                    <details class="mb-2">
                        <summary>
                            <strong><?php echo \count($warnings); ?>&times;</strong>
                            <?php echo Text::_('COM_DINKYCAL_MIGRATION_WARNING_' . strtoupper($code)); ?>
                        </summary>
                        <ul class="mt-2">
                            <?php foreach ($warnings as $warning) : ?>
                                <li>
                                    #<?php echo (int) $warning['source_id']; ?>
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
    <?php endif; ?>
</div>
