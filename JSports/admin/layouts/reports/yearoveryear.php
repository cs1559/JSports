<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Layout for the Year-over-Year by Age Group report.  $displayData is the array built by
 * YearOverYear::analyze().
 */
defined('_JEXEC') or die;

$e     = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$pct   = fn($v) => $v === null ? '&ndash;' : sprintf('%+.1f%%', $v);
$ret   = fn($v) => $v === null ? '&ndash;' : sprintf('%.0f%%', $v);
$delta = function ($v) {
    $cls = $v > 0 ? 'text-success' : ($v < 0 ? 'text-danger' : 'text-muted');
    return '<span class="' . $cls . ' fw-bold">' . sprintf('%+d', $v) . '</span>';
};

$total = $displayData['total'];
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="mt-3">
    <p class="mb-1">
        <strong>Current:</strong> <?php echo $e($displayData['programname']); ?>
        &nbsp;|&nbsp;
        <strong>Compared with:</strong>
        <?php if ($displayData['priorprogramid']) : ?>
            <?php echo $e($displayData['priorprogramname']); ?>
            <?php echo $displayData['priorauto'] ? '<span class="text-muted">(auto-selected)</span>' : ''; ?>
        <?php else : ?>
            <span class="text-danger">No earlier program with participating teams was found.</span>
        <?php endif; ?>
    </p>
    <p class="text-muted small">
        Counts only teams with a published map record (teams that actually participated).
        <em>Returning</em> teams were in the same age group both years; <em>moved in</em> teams
        played in a different age group last year; <em>new</em> teams were not in the earlier program.
        <em>Lost</em> teams did not come back at all. <em>Retention</em> is the share of last
        year's teams in the age group that came back in any age group.
    </p>
</div>

<div class="row g-3 mb-3">
    <div class="col-auto"><div class="border rounded p-2 bg-white">
        <div class="small text-muted">Teams</div>
        <div class="fs-5"><?php echo $total['prior']; ?> &rarr; <?php echo $total['current']; ?>
            (<?php echo $delta($total['change']); ?>, <?php echo $pct($total['pctchange']); ?>)</div>
    </div></div>
    <div class="col-auto"><div class="border rounded p-2 bg-white">
        <div class="small text-muted">Divisions</div>
        <div class="fs-5"><?php echo $total['priordivs']; ?> &rarr; <?php echo $total['currentdivs']; ?></div>
    </div></div>
    <div class="col-auto"><div class="border rounded p-2 bg-white">
        <div class="small text-muted">Retention</div>
        <div class="fs-5"><?php echo $ret($total['retention']); ?></div>
    </div></div>
    <div class="col-auto"><div class="border rounded p-2 bg-white">
        <div class="small text-muted">New / Lost teams</div>
        <div class="fs-5"><?php echo $total['new']; ?> / <?php echo $total['lost']; ?></div>
    </div></div>
</div>

<div class="report-table-wrap mb-3">
<table class="table table-sm table-striped table-hover report-table">
    <thead><tr>
        <th>Age Group</th>
        <th class="text-end">Prior</th><th class="text-end">Current</th>
        <th class="text-end">Change</th><th class="text-end">% Change</th>
        <th class="text-end">Divisions</th>
        <th class="text-end">Returning</th><th class="text-end">Moved In</th><th class="text-end">New</th>
        <th class="text-end">Moved Out</th><th class="text-end">Lost</th>
        <th class="text-end">Retention</th>
    </tr></thead>
    <tbody>
    <?php foreach ($displayData['agegroups'] as $g) : ?>
        <tr>
            <td><?php echo $e($g['label']); ?></td>
            <td class="text-end"><?php echo $g['prior']; ?></td>
            <td class="text-end"><?php echo $g['current']; ?></td>
            <td class="text-end"><?php echo $delta($g['change']); ?></td>
            <td class="text-end"><?php echo $pct($g['pctchange']); ?></td>
            <td class="text-end"><?php echo $g['priordivs']; ?> &rarr; <?php echo $g['currentdivs']; ?></td>
            <td class="text-end"><?php echo $g['returning']; ?></td>
            <td class="text-end"><?php echo $g['movedin']; ?></td>
            <td class="text-end"><?php echo $g['new']; ?></td>
            <td class="text-end"><?php echo $g['movedout']; ?></td>
            <td class="text-end"><?php echo $g['lost']; ?></td>
            <td class="text-end"><?php echo $ret($g['retention']); ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot class="fw-bold">
        <tr>
            <td><?php echo $e($total['label']); ?></td>
            <td class="text-end"><?php echo $total['prior']; ?></td>
            <td class="text-end"><?php echo $total['current']; ?></td>
            <td class="text-end"><?php echo $delta($total['change']); ?></td>
            <td class="text-end"><?php echo $pct($total['pctchange']); ?></td>
            <td class="text-end"><?php echo $total['priordivs']; ?> &rarr; <?php echo $total['currentdivs']; ?></td>
            <td class="text-end" colspan="2"><?php echo $total['returning']; ?></td>
            <td class="text-end"><?php echo $total['new']; ?></td>
            <td class="text-end">&ndash;</td>
            <td class="text-end"><?php echo $total['lost']; ?></td>
            <td class="text-end"><?php echo $ret($total['retention']); ?></td>
        </tr>
    </tfoot>
</table>
</div>

<?php foreach ($displayData['agegroups'] as $g) :
    if (!$g['newteams'] && !$g['movedinteams'] && !$g['lostteams']) {
        continue;
    } ?>
<details class="mb-2">
    <summary><strong>Age group <?php echo $e($g['label']); ?></strong> &ndash; team changes</summary>
    <div class="row mt-2">
        <div class="col-md-4">
            <h6 class="text-success">New (<?php echo count($g['newteams']); ?>)</h6>
            <ul class="small"><?php foreach ($g['newteams'] as $n) : ?><li><?php echo $e($n); ?></li><?php endforeach; ?></ul>
        </div>
        <div class="col-md-4">
            <h6>Moved in (<?php echo count($g['movedinteams']); ?>)</h6>
            <ul class="small"><?php foreach ($g['movedinteams'] as $n) : ?><li><?php echo $e($n); ?></li><?php endforeach; ?></ul>
        </div>
        <div class="col-md-4">
            <h6 class="text-danger">Lost (<?php echo count($g['lostteams']); ?>)</h6>
            <ul class="small"><?php foreach ($g['lostteams'] as $n) : ?><li><?php echo $e($n); ?></li><?php endforeach; ?></ul>
        </div>
    </div>
</details>
<?php endforeach; ?>
