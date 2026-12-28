<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Layout for the Head to Head report.  $displayData is the row list from HeadToHead::getData(),
 * one row per opponent and program, already sorted by opponent and program (newest first).
 */
defined('_JEXEC') or die;

$e    = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$diff = function ($v, int $dec = 0) {
    $cls = $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : '');
    return '<span class="' . $cls . '">' . ($v == 0 ? number_format(0, $dec) : sprintf('%+.' . $dec . 'f', $v)) . '</span>';
};

// The stat cells are the same for program rows, opponent totals and the overall total.
$statCells = function ($s) use ($diff) {
    $gp    = (int) $s->gp;
    $cells = [
        $gp,
        (int) $s->wins,
        (int) $s->losses,
        (int) $s->ties,
        $gp ? number_format($s->wins / $gp, 3) : '&ndash;',
        (int) $s->runs_scored,
        (int) $s->runs_allowed,
        $gp ? $diff((int) $s->run_diff) : '&ndash;',
        $gp ? $diff($s->run_diff / $gp, 2) : '&ndash;',
    ];
    return '<td class="text-end">' . implode('</td><td class="text-end">', $cells) . '</td>';
};

$sum = function (array $rows) {
    $total = [];
    foreach (['gp', 'wins', 'losses', 'ties', 'runs_scored', 'runs_allowed', 'run_diff'] as $col) {
        $total[$col] = array_sum(array_column($rows, $col));
    }
    return (object) $total;
};
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<?php if (empty($displayData)) : ?>
<div class="alert alert-info mt-3">No other teams were found in this team's division for the selected program.</div>
<?php return; endif; ?>

<?php
$opponents = [];
foreach ($displayData as $row) {
    $opponents[$row->opponentid][] = $row;
}
?>

<h4 class="mt-3"><?php echo $e($displayData[0]->team); ?> &ndash; Head to Head</h4>

<div class="report-table-wrap">
<table class="table table-hover table-sm report-table" style="min-width:0; width:100%;">

<thead>
<tr>
  <th>Opponent</th>
  <th>Program</th>
  <th class="text-end">GP</th>
  <th class="text-end">W</th>
  <th class="text-end">L</th>
  <th class="text-end">T</th>
  <th class="text-end">Win %</th>
  <th class="text-end">RS</th>
  <th class="text-end">RA</th>
  <th class="text-end">Run Diff</th>
  <th class="text-end">Diff / G</th>
</tr>
</thead>

<tbody>
<?php foreach ($opponents as $rows) : ?>
    <?php foreach ($rows as $i => $row) : ?>
    <tr>
        <td><?php echo $i === 0 ? '<strong>' . $e($row->opponent) . '</strong>' : ''; ?></td>
        <?php if ((int) $row->gp === 0) : ?>
            <td colspan="10" class="text-muted fst-italic"><?php echo $e($row->program); ?></td>
        <?php else : ?>
            <td><?php echo $e($row->program); ?></td>
            <?php echo $statCells($row); ?>
        <?php endif; ?>
    </tr>
    <?php endforeach; ?>
    <?php if (count($rows) > 1) : ?>
    <tr class="table-light fw-bold">
        <td></td>
        <td>Total</td>
        <?php echo $statCells($sum($rows)); ?>
    </tr>
    <?php endif; ?>
<?php endforeach; ?>
</tbody>

<tfoot>
<tr class="table-secondary fw-bold">
    <td colspan="2">All Opponents</td>
    <?php echo $statCells($sum($displayData)); ?>
</tr>
</tfoot>
</table>
</div>
