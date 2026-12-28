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
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

$name      = $this->definition['name'];
$keyColumn = $this->definition['key'];
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$canEdit   = $this->canDo->get('core.edit');
$canChange = $this->canDo->get('core.edit.state');
$listUrl   = 'index.php?option=com_jsports&view=reftables&table=';

?>
<div class="row">
	<div class="col-lg-3 mb-3">
		<nav class="list-group" aria-label="<?php echo Text::_('COM_JSPORTS_REFTABLES'); ?>">
			<?php foreach ($this->tables as $tableName => $table) : ?>
				<a class="list-group-item list-group-item-action<?php echo $tableName === $name ? ' active' : ''; ?>"
					<?php echo $tableName === $name ? 'aria-current="page"' : ''; ?>
					href="<?php echo Route::_($table['link'] ?? $listUrl . $tableName); ?>">
					<span class="<?php echo $table['icon']; ?> fa-fw me-2" aria-hidden="true"></span><?php echo Text::_($table['title']); ?>
				</a>
			<?php endforeach; ?>
		</nav>
	</div>

	<div class="col-lg-9">
		<p><?php echo Text::_($this->definition['description']); ?></p>

		<form action="<?php echo Route::_($listUrl . $name); ?>" method="post" name="adminForm" id="adminForm">
			<?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

			<?php if (empty($this->items)) : ?>
				<div class="alert alert-info">
					<span class="fa fa-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
					<?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
				</div>
			<?php else : ?>
				<table class="table" id="reftablesList">
					<thead>
						<tr>
							<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
							<?php if ($this->definition['published']) : ?>
								<th scope="col" class="w-10 text-center"><?php echo Text::_('JSTATUS'); ?></th>
							<?php endif; ?>
							<?php foreach ($this->definition['columns'] as $column => [$label, $type]) : ?>
								<th scope="col"><?php echo HTMLHelper::_('searchtools.sort', $label, $column, $listDirn, $listOrder); ?></th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($this->items as $i => $item) :
						$key     = (string) $item->$keyColumn;
						$first   = array_key_first($this->definition['columns']);
						$editUrl = Route::_('index.php?option=com_jsports&task=reftable.edit&table=' . $name . '&key=' . rawurlencode($key));
						?>
						<tr class="row<?php echo $i % 2; ?>">
							<td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $this->escape($key), false, 'cid', 'cb', $item->$first); ?></td>
							<?php if ($this->definition['published']) : ?>
								<td class="text-center"><?php echo HTMLHelper::_('jgrid.published', (int) $item->published, $i, 'reftables.', $canChange); ?></td>
							<?php endif; ?>
							<?php foreach ($this->definition['columns'] as $column => [$label, $type]) :
								$value = $this->escape((string) $item->$column);
								?>
								<?php if ($column === $first) : ?>
									<th scope="row">
										<?php if ($canEdit) : ?>
											<a href="<?php echo $editUrl; ?>"><span class="fa fa-pen-square me-2" aria-hidden="true"></span><?php echo $value; ?></a>
										<?php else : ?>
											<?php echo $value; ?>
										<?php endif; ?>
									</th>
								<?php elseif ($type === 'yesno') : ?>
									<td><?php echo Text::_($item->$column ? 'JYES' : 'JNO'); ?></td>
								<?php elseif ($type === 'items') : ?>
									<td>
										<a href="<?php echo Route::_($listUrl . 'groupitems&filter[groupcode]=' . rawurlencode($key)); ?>">
											<?php echo Text::sprintf('COM_JSPORTS_REFTABLE_VIEWITEMS', $value); ?>
										</a>
									</td>
								<?php else : ?>
									<td><?php echo $value; ?></td>
								<?php endif; ?>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>

				<?php echo $this->pagination->getListFooter(); ?>
			<?php endif; ?>

			<input type="hidden" name="task" value="">
			<input type="hidden" name="boxchecked" value="0">
			<?php echo HTMLHelper::_('form.token'); ?>
		</form>
	</div>
</div>
