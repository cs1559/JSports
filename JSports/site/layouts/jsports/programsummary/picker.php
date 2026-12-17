<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Shared layout: the program picker on the Program Summary (default and unavailable layouts).
 *
 * $displayData:
 *   programs    array<object>  programs to list (id, name)
 *   selectedid  int            the program being shown
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$programs   = $displayData['programs'] ?? [];
$selectedid = (int) ($displayData['selectedid'] ?? 0);
$listed     = in_array($selectedid, array_map(static fn($p) => (int) $p->id, $programs), true);
$e          = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<form class="ps-picker" method="get" action="<?php echo Route::_('index.php'); ?>">
	<input type="hidden" name="option" value="com_jsports">
	<input type="hidden" name="view" value="programsummary">
	<label for="ps-programid"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_PROGRAM'); ?></label>
	<select id="ps-programid" name="programid" class="form-select" onchange="if (this.value) this.form.submit()">
		<?php if (!$listed) { ?>
			<option value="" selected><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_SELECT_PROGRAM'); ?></option>
		<?php } ?>
		<?php foreach ($programs as $prog) { ?>
			<option value="<?php echo (int) $prog->id; ?>"<?php echo (int) $prog->id === $selectedid ? ' selected' : ''; ?>>
				<?php echo $e($prog->name); ?>
			</option>
		<?php } ?>
	</select>
	<noscript><button type="submit" class="btn btn-primary"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_GO'); ?></button></noscript>
</form>
