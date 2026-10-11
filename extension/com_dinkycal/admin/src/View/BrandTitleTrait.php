<?php

namespace Dinkycal\Component\Dinkycal\Administrator\View;

defined('_JEXEC') or die;

use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Sets an admin view's toolbar title with the DinkyCal mark and loads the stylesheet that defines
 * `.icon-dinkycal` (a currentColor mask of media/images/mark.svg), so the glyph follows the theme.
 * For the views of this component - they all use `getDocument()` of Joomla's HtmlView.
 */
trait BrandTitleTrait
{
    protected function brandTitle(string $title): void
    {
        $this->getDocument()->getWebAssetManager()->registerAndUseStyle('com_dinkycal.admin', 'com_dinkycal/admin.css');

        ToolbarHelper::title($title, 'dinkycal');
    }
}
