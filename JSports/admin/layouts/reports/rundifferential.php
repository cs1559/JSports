<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Layout for the Margin of Victory by Division report.  $displayData is the array of
 * row objects from RunDifferential::getData().
 */
defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Reports\RunDifferential;
use FP4P\Component\JSports\Site\Helpers\MarginSettings;

$e   = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$num = fn($v) => $v === null ? '&ndash;' : sprintf('%.2f', $v);
$pct = fn($v) => $v === null ? '&ndash;' : sprintf('%.1f%%', $v);
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<p class="text-muted small mt-3" style="max-width:60rem;">
    Margins are computed from completed league games with a winner (ties are counted separately).
    <em>Capped avg</em> limits each game's margin to <?php echo RunDifferential::MARGIN_CAP; ?> runs
    so a few blowouts don't dominate. <em>Blowouts</em> are wins by
    <?php echo MarginSettings::blowout(); ?> or more runs. Possible forfeits are included,
    because they can't be identified reliably.
</p>

<div class="report-table-wrap" style="display:inline-block; max-width:100%; width: 100%;">
<table class="table table-striped table-hover table-sm report-table" style="min-width:0; width:100%;">

<thead>
<tr>
  <th>DivID</th>
  <th>Division Name</th>
  <th class="text-end">Games</th>
  <th class="text-end">Ties</th>
  <th class="text-end">Avg Margin</th>
  <th class="text-end">Median</th>
  <th class="text-end">Capped Avg</th>
  <th class="text-end">One-Run Games</th>
  <th class="text-end">Blowouts</th>
</tr>
</thead>

<tbody>
<?php foreach ($displayData as $row) : ?>
    <tr>
        <td><?php echo (int) $row->divisionid; ?></td>
        <td><?php echo $e($row->name); ?></td>
        <td class="text-end"><?php echo (int) $row->gamecount; ?></td>
        <td class="text-end"><?php echo (int) $row->ties; ?></td>
        <td class="text-end"><?php echo $num($row->avg_margin); ?></td>
        <td class="text-end"><?php echo $row->median_margin === null ? '&ndash;' : $e(rtrim(rtrim(sprintf('%.1f', $row->median_margin), '0'), '.')); ?></td>
        <td class="text-end"><?php echo $num($row->capped_avg); ?></td>
        <td class="text-end"><?php echo $pct($row->pct_one_run); ?></td>
        <td class="text-end"><?php echo $pct($row->pct_blowout); ?></td>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
