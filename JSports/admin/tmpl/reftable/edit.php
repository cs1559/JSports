<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');

$action = 'index.php?option=com_jsports&view=reftable&layout=edit&table=' . $this->definition['name']
	. ($this->key === '' ? '' : '&key=' . rawurlencode($this->key));

?>
<form action="<?php echo Route::_($action); ?>" method="post" name="adminForm" id="reftable-form" class="form-validate">
	<div class="main-card p-4">
		<?php if ($this->usage) : ?>
			<div class="alert alert-info">
				<span class="fa fa-info-circle" aria-hidden="true"></span>
				<?php echo Text::sprintf('COM_JSPORTS_REFTABLE_USEDBY', implode(', ', $this->usage)); ?>
			</div>
		<?php endif; ?>
		<div class="row">
			<div class="col-lg-9">
				<?php echo $this->form->renderFieldset('details'); ?>
			</div>
		</div>
	</div>
	<input type="hidden" name="task" value="">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
