<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Layout for the Possible Duplicate Players by Age Group report.  $displayData is the
 * array built by DuplicatePlayersByAgeGroup::analyze().
 */
defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Reports\DuplicatePlayersByAgeGroup as Report;

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$badge = function (string $confidence) {
    $cls = ['High' => 'bg-danger', 'Medium' => 'bg-warning text-dark', 'Low' => 'bg-secondary'][$confidence] ?? 'bg-secondary';
    return '<span class="badge ' . $cls . '">' . $confidence . '</span>';
};

$player = function (array $p) use ($e) {
    $html = '<strong>' . $e($p['lastname']) . ', ' . $e($p['firstname']) . '</strong>';
    if ($p['substitute']) {
        $html .= ' <span class="badge bg-info text-dark">Sub</span>';
    }
    $html .= '<br><span class="small">' . $e($p['teamname']) . '</span>'
           . '<br><span class="small text-muted">' . $e($p['agegrouplabel']) . ' &ndash; ' . $e($p['divisionname']) . '</span>';
    return $html;
};

$counts = $displayData['counts'];

$sections = [
    Report::TYPE_SAME => [
        'title' => 'Same age group &ndash; possible rule violations',
        'class' => 'text-danger',
        'note'  => 'A player may not be on more than one roster within the same age group.',
        'open'  => true,
    ],
    Report::TYPE_UNKNOWN => [
        'title' => 'Age group unknown',
        'class' => 'text-warning',
        'note'  => 'At least one team is in a division with no age group, so the rule cannot be checked.',
        'open'  => true,
    ],
    Report::TYPE_CROSS => [
        'title' => 'Different age groups &ndash; for information',
        'class' => 'text-secondary',
        'note'  => 'Allowed by the rule; listed so you can see players rostered in more than one age group.',
        'open'  => false,
    ],
];
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

<div class="mt-3">
    <p class="mb-1"><strong>Program:</strong> <?php echo $e($displayData['programname']); ?></p>
    <p class="text-muted small">
        Compares every player on a participating team (published map record) with players on
        the program's other teams. A pair is listed only when <em>both</em> the first and last
        names match closely, which keeps siblings out. Matching ignores case, accents,
        punctuation and suffixes (Jr., III), and accepts common nicknames (Mike / Michael),
        shortened names (Chris / Christopher), one-letter typos and sound-alike spellings.
        <em>High</em> = both names exact or nickname; <em>Medium</em> = one exact, one close.
        These are <em>possible</em> duplicates for review; compare with the soundex-based
        Possible Duplicate Players report.
    </p>
</div>

<div class="row g-3 mb-3">
    <div class="col-auto"><div class="border rounded p-2 bg-white">
        <div class="small text-muted">Same age group</div>
        <div class="fs-5 <?php echo $counts[Report::TYPE_SAME] ? 'text-danger fw-bold' : ''; ?>"><?php echo $counts[Report::TYPE_SAME]; ?></div>
    </div></div>
    <div class="col-auto"><div class="border rounded p-2 bg-white">
        <div class="small text-muted">Different age groups</div>
        <div class="fs-5"><?php echo $counts[Report::TYPE_CROSS]; ?></div>
    </div></div>
    <?php if ($counts[Report::TYPE_UNKNOWN]) : ?>
    <div class="col-auto"><div class="border rounded p-2 bg-white">
        <div class="small text-muted">Age group unknown</div>
        <div class="fs-5 text-warning"><?php echo $counts[Report::TYPE_UNKNOWN]; ?></div>
    </div></div>
    <?php endif; ?>
    <div class="col-auto"><div class="border rounded p-2 bg-white">
        <div class="small text-muted">Players checked</div>
        <div class="fs-5"><?php echo $displayData['playerschecked']; ?></div>
    </div></div>
</div>

<?php foreach ($sections as $type => $s) :
    $pairs = array_filter($displayData['pairs'], fn($p) => $p['type'] === $type);
    if (!$pairs && $type === Report::TYPE_UNKNOWN) {
        continue;
    } ?>
<details class="mb-3" <?php echo $s['open'] ? 'open' : ''; ?>>
    <summary>
        <strong class="<?php echo $s['class']; ?>"><?php echo $s['title']; ?></strong>
        (<?php echo count($pairs); ?>)
    </summary>
    <p class="small text-muted mt-1 mb-2"><?php echo $s['note']; ?></p>

    <?php if (!$pairs) : ?>
        <p class="small fst-italic">None found.</p>
    <?php else : ?>
    <div class="report-table-wrap">
    <table class="table table-sm table-striped table-hover report-table">
        <thead><tr>
            <th>Confidence</th>
            <th>Player</th>
            <th>Possible duplicate</th>
        </tr></thead>
        <tbody>
        <?php foreach ($pairs as $p) : ?>
            <tr>
                <td><?php echo $badge($p['confidence']); ?></td>
                <td><?php echo $player($p['player1']); ?></td>
                <td><?php echo $player($p['player2']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</details>
<?php endforeach; ?>
