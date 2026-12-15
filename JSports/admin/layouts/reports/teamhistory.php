<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Layout for the Team History by Age Group report.  $displayData is the row list from
 * TeamHistory::getData(), already sorted by age group, division, team and program (newest first).
 */
defined('_JEXEC') or die;

$e   = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$val = fn($v, int $dec = 0) => $v === null ? '&ndash;' : number_format((float) $v, $dec);
$pct = fn($v) => $v === null ? '&ndash;' : ltrim(number_format((float) $v, 3), '0');
$diff = function ($v, int $dec = 0) {
    if ($v === null) {
        return '&ndash;';
    }
    $cls = $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : '');
    return '<span class="' . $cls . '">' . sprintf('%+.' . $dec . 'f', $v) . '</span>';
};

$cols = 17;
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<?php if (empty($displayData)) : ?>
<div class="alert alert-info mt-3">No teams found for the selected program and age group.</div>
<?php return; endif; ?>

<div class="report-table-wrap mt-3">
<table class="table table-hover table-sm report-table">

<thead>
<tr>
  <th>Team</th>
  <th>Team ID</th>
  <th>Hist Program</th>
  <th>Hist Division</th>
  <th class="text-end">GP</th>
  <th class="text-end">W</th>
  <th class="text-end">L</th>
  <th class="text-end">T</th>
  <th class="text-end">Win %</th>
  <th class="text-end">Points</th>
  <th class="text-end">RS</th>
  <th class="text-end">RA</th>
  <th class="text-end">Run Diff</th>
  <th class="text-end">RS / G</th>
  <th class="text-end">RA / G</th>
  <th class="text-end">Diff / G</th>
  <!-- <th class="text-end">Hist Pgm ID</th>  -->
</tr>
</thead>

<tbody>
<?php
$lastGroup = null;
$lastDiv   = null;
$lastTeam  = null;

foreach ($displayData as $row) :

    if ($row->agegroup !== $lastGroup) :
        $lastGroup = $row->agegroup;
        $lastDiv   = null;
        ?>
        <tr class="table-dark">
            <td colspan="<?php echo $cols; ?>"><strong>Age Group: <?php echo $e($row->agegroup ?: 'None'); ?></strong></td>
        </tr>
        <?php
    endif;

    if ($row->current_division !== $lastDiv) :
        $lastDiv  = $row->current_division;
        $lastTeam = null;
        ?>
        <tr class="table-secondary">
            <td colspan="<?php echo $cols; ?>"><strong><?php echo $e($row->current_division); ?></strong></td>
        </tr>
        <?php
    endif;

    $newTeam  = $row->team_id !== $lastTeam;
    $lastTeam = $row->team_id;
    ?>
    <tr<?php echo $newTeam ? ' class="border-top"' : ''; ?>>
        <td><?php echo $newTeam ? '<strong>' . $e($row->team_name) . '</strong>' : ''; ?></td>
        <td><?php echo $newTeam ? (int) $row->team_id : ''; ?></td>
        <?php if ($row->hist_programid === null) : ?>
            <td colspan="<?php echo $cols - 2; ?>" class="text-muted fst-italic">No record history</td>
        <?php else : ?>
            <td><?php echo $e($row->hist_program); ?></td>
            <td><?php echo $e($row->hist_division); ?></td>
            <td class="text-end"><?php echo $val($row->gp); ?></td>
            <td class="text-end"><?php echo $val($row->wins); ?></td>
            <td class="text-end"><?php echo $val($row->losses); ?></td>
            <td class="text-end"><?php echo $val($row->ties); ?></td>
            <td class="text-end"><?php echo $pct($row->win_pct); ?></td>
            <td class="text-end"><?php echo $val($row->points); ?></td>
            <td class="text-end"><?php echo $val($row->runsscored); ?></td>
            <td class="text-end"><?php echo $val($row->runsallowed); ?></td>
            <td class="text-end"><?php echo $diff($row->run_diff); ?></td>
            <td class="text-end"><?php echo $val($row->avg_runs_scored_per_game, 2); ?></td>
            <td class="text-end"><?php echo $val($row->avg_runs_allowed_per_game, 2); ?></td>
            <td class="text-end"><?php echo $diff($row->avg_run_diff_per_game, 2); ?></td>
<!--             <td class="text-end"><?php echo (int) $row->hist_programid; ?></td>   -->
        <?php endif; ?>
    </tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
