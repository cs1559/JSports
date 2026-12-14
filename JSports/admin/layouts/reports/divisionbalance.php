<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Layout for the Division Balance report.  $displayData is the array built by
 * DivisionBalance::analyze().
 */
defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Reports\DivisionBalance;

$e   = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$num = fn($v) => $v === null ? '&ndash;' : sprintf('%+.2f', $v);

$statusClass = [
    'Balanced'   => 'bg-success',
    'Review'     => 'bg-warning text-dark',
    'Unbalanced' => 'bg-danger',
    'n/a'        => 'bg-secondary',
];
$tierClass = [
    'Top'     => 'text-success fw-bold',
    'Upper'   => 'text-success',
    'Lower'   => 'text-danger',
    'Bottom'  => 'text-danger fw-bold',
    'Unrated' => 'text-muted',
];
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="mt-3">
    <p class="mb-1">
        <strong>Checking:</strong> <?php echo $e($displayData['programname']); ?>
        &nbsp;|&nbsp;
        <strong>Ratings from:</strong>
        <?php if ($displayData['priorprogramid']) : ?>
            <?php echo $e($displayData['priorprogramname']); ?>
            <?php echo $displayData['priorauto'] ? '<span class="text-muted">(auto-selected)</span>' : ''; ?>
        <?php else : ?>
            <span class="text-danger">No earlier program with completed games was found. Every team is unrated.</span>
        <?php endif; ?>
    </p>
    <p class="text-muted small">
        A rating is a team's average run margin per game last season (each game capped at
        &plusmn;<?php echo DivisionBalance::MARGIN_CAP; ?>), adjusted for the strength of the
        opponents it played and scaled down for teams with few games. 0 is league average, and +2.0
        means about 2 runs a game better than average. Teams with no prior data are unrated: they
        stay where they are and are left out of the averages. An age group is
        <em>Balanced</em> when the division averages are within
        <?php echo DivisionBalance::BALANCED_SPREAD; ?> runs of each other, and <em>Unbalanced</em>
        when they are more than <?php echo DivisionBalance::REVIEW_SPREAD; ?> runs apart.
    </p>
</div>

<?php foreach ($displayData['agegroups'] as $g) : ?>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <strong>Age group: <?php echo $e($g['label']); ?></strong>
        <span>
            Spread: <?php echo $g['spread'] === null ? '&ndash;' : sprintf('%.2f', $g['spread']); ?> runs/game
            <span class="badge <?php echo $statusClass[$g['status']]; ?> ms-2"><?php echo $e($g['status']); ?></span>
        </span>
    </div>
    <div class="card-body">

        <h6>Division summary</h6>
        <div class="report-table-wrap mb-3">
        <table class="table table-sm table-striped report-table" style="min-width:0">
            <thead><tr>
                <th>Division</th><th>Teams</th><th>Rated</th><th>Unrated</th>
                <th>Avg rating</th><th>Best</th><th>Worst</th>
                <th>Top-quartile teams</th><th>Bottom-quartile teams</th>
            </tr></thead>
            <tbody>
            <?php foreach ($g['divisions'] as $d) : ?>
                <tr>
                    <td><?php echo $e($d['name']); ?></td>
                    <td><?php echo $d['teams']; ?></td>
                    <td><?php echo $d['rated']; ?></td>
                    <td><?php echo $d['unrated']; ?></td>
                    <td><strong><?php echo $num($d['avg']); ?></strong></td>
                    <td><?php echo $num($d['best']); ?></td>
                    <td><?php echo $num($d['worst']); ?></td>
                    <td><?php echo $d['top']; ?></td>
                    <td><?php echo $d['bottom']; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <h6>Suggested swaps</h6>
        <?php if (empty($g['swaps'])) : ?>
            <p class="text-muted">No swap of rated teams would narrow the gap between divisions.</p>
        <?php else : ?>
            <p class="text-muted small mb-1">
                Each swap builds on the ones above it. Only teams with ratings are moved, and every division
                keeps its size. Location and other constraints are not considered, so treat these as suggestions.
            </p>
            <div class="report-table-wrap mb-3">
            <table class="table table-sm report-table" style="min-width:0">
                <thead><tr><th>#</th><th>Move</th><th>From &rarr; To</th><th>&harr; Move</th><th>From &rarr; To</th><th>Spread after</th></tr></thead>
                <tbody>
                <?php foreach ($g['swaps'] as $i => $s) : ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo $e($s['teamA']); ?> (<?php echo $num($s['ratingA']); ?>)</td>
                        <td><?php echo $e($s['divA']); ?> &rarr; <?php echo $e($s['divB']); ?></td>
                        <td><?php echo $e($s['teamB']); ?> (<?php echo $num($s['ratingB']); ?>)</td>
                        <td><?php echo $e($s['divB']); ?> &rarr; <?php echo $e($s['divA']); ?></td>
                        <td><?php echo sprintf('%.2f &rarr; %.2f', $s['spreadBefore'], $s['spreadAfter']); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>

        <h6>Teams</h6>
        <div class="report-table-wrap">
        <table class="table table-sm table-striped table-hover report-table" style="min-width:0">
            <thead><tr>
                <th>Division</th><th>Team</th><th>Prior GP</th><th>Prior W-L-T</th>
                <th>Prior RD/game</th><th>Rating</th><th>Tier</th>
            </tr></thead>
            <tbody>
            <?php foreach ($g['teams'] as $t) : ?>
                <tr>
                    <td><?php echo $e($t['divisionname']); ?></td>
                    <td><?php echo $e($t['teamname']); ?></td>
                    <td><?php echo $t['games'] ?: '&ndash;'; ?></td>
                    <td><?php echo $t['record'] !== '' ? $e($t['record']) : '&ndash;'; ?></td>
                    <td><?php echo $num($t['rdpg']); ?></td>
                    <td><strong><?php echo $num($t['rating']); ?></strong></td>
                    <td class="<?php echo $tierClass[$t['tier']] ?? ''; ?>"><?php echo $e($t['tier']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>

    </div>
</div>
<?php endforeach; ?>
