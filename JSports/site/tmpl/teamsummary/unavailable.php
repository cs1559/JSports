<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Team Summary - shown when the program isn't ready or the team didn't participate in it.
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \FP4P\Component\JSports\Site\View\Teamsummary\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_jsports');
$wa->useStyle('com_jsports.teamprofile.style');
?>
<div class="container teamsummary">
	<h1><?php echo $this->escape($this->team->name); ?></h1>
	<div class="alert alert-info" role="alert">
		<?php echo $this->escape($this->message); ?>
	</div>
	<a href="<?php echo Route::_('index.php?option=com_jsports&view=team&id=' . (int) $this->team->id); ?>">
		<?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_VIEW_PROFILE'); ?>
	</a>
</div>
