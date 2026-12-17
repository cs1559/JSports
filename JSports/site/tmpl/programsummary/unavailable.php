<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Program Summary - shown when the program isn't set up yet or is registration only.
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

/** @var \FP4P\Component\JSports\Site\View\Programsummary\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_jsports');
$wa->useStyle('com_jsports.teamprofile.style');
$wa->useStyle('com_jsports.teamsummary.style');
$wa->useStyle('com_jsports.programsummary.style');
?>
<div class="container teamsummary programsummary">
	<div class="teamprofile-section container">
		<div class="ps-header">
			<div>
				<h1 class="teamsummary-title"><?php echo $this->escape($this->program->name); ?></h1>
				<div class="teamsummary-subtitle"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_HEADING'); ?></div>
			</div>
			<?php if (count($this->programlist) > 0) {
			    echo LayoutHelper::render('jsports.programsummary.picker', [
			        'programs'   => $this->programlist,
			        'selectedid' => (int) $this->program->id,
			    ], JPATH_SITE . '/components/com_jsports/layouts');
			} ?>
		</div>
	</div>

	<hr class="hr-bar">

	<div class="teamprofile-section container">
		<div class="alert alert-info" role="alert">
			<?php echo $this->escape($this->message); ?>
		</div>
	</div>
</div>
