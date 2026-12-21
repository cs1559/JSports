<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');

/*
 * Every tool button gets the same fixed width and height.
 * - box-sizing keeps padding/border from changing the size.
 * - flex centers the label both ways; long labels wrap inside the box
 *   instead of stretching it.
 * Adjust the two custom properties to resize all buttons at once.
 */
Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineStyle('
.jsports-tools {
    --jsports-tool-btn-width: 260px;
    --jsports-tool-btn-height: 48px;
}
.jsports-tools td.jsports-tool-action {
    width: calc(var(--jsports-tool-btn-width) + 1rem);
    vertical-align: middle;
}
.jsports-tools td.jsports-tool-desc {
    vertical-align: middle;
}
.jsports-tools .jsports-tool-btn {
    box-sizing: border-box;
    width: var(--jsports-tool-btn-width);
    min-width: var(--jsports-tool-btn-width);
    max-width: var(--jsports-tool-btn-width);
    height: var(--jsports-tool-btn-height);
    min-height: var(--jsports-tool-btn-height);
    max-height: var(--jsports-tool-btn-height);
    padding: 0 .75rem;
    margin: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    white-space: normal;
    line-height: 1.15;
    overflow: hidden;
}
');

/*
 * Tool definitions. Add new tools here; the markup below renders them all
 * identically.
 */
$tools = [
    [
        'label'    => 'Newsletter Import',
        'url'      => 'index.php?option=com_jsports&task=tools.newsletterImport',
        'desc'     => 'Import contact emails into the newsletter program.',
        'disabled' => false,
    ],
    [
        'label'    => 'Purge Log Records',
        'url'      => 'index.php?option=com_jsports&task=tools.purgeLogs',
        'desc'     => 'Purge records from the JSports log table.',
        'disabled' => false,
    ],
    [
        'label'    => 'Refresh Standings',
        'url'      => 'index.php?option=com_jsports&task=tools.refreshStandings',
        'desc'     => 'Recalculate league standings from game results.',
        'disabled' => false,
    ],
    [
        'label'    => 'Audit Team Profiles (future)',
        'url'      => 'index.php?option=com_jsports&view=tools',
        'desc'     => 'Review team profiles for missing or incomplete information.',
        'disabled' => true,
    ],
];
?>

<div class="jsports-tools">
    <h2>JSports Tools</h2>
    <p>These are a collection of tools that can be used to manage your JSports installation.</p>

    <table class="table">
        <tbody>
        <?php foreach ($tools as $tool) : ?>
            <tr>
                <td class="jsports-tool-action">
                    <?php if ($tool['disabled']) : ?>
                        <span class="btn btn-primary jsports-tool-btn disabled" aria-disabled="true">
                            <?php echo $this->escape($tool['label']); ?>
                        </span>
                    <?php else : ?>
                        <a class="btn btn-primary jsports-tool-btn" role="button"
                           href="<?php echo Route::_($tool['url']); ?>">
                            <?php echo $this->escape($tool['label']); ?>
                        </a>
                    <?php endif; ?>
                </td>
                <td class="jsports-tool-desc"><?php echo $this->escape($tool['desc']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<form action="<?php echo Route::_('index.php?option=com_jsports&view=tools'); ?>" method="post" name="adminForm" id="adminForm">
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
