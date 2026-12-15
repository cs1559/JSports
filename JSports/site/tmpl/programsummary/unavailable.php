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

/** @var \FP4P\Component\JSports\Site\View\Programsummary\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_jsports');
$wa->useStyle('com_jsports.teamprofile.style');
?>
<div class="container teamsummary">
	<h1><?php echo $this->escape($this->program->name); ?></h1>
	<div class="alert alert-info" role="alert">
		<?php echo $this->escape($this->message); ?>
	</div>
</div>
