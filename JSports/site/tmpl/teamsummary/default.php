<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Team Summary - statistical summary and game list for a team within a given program.
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Component\ComponentHelper;
use FP4P\Component\JSports\Site\Helpers\JSHelper;

/** @var \FP4P\Component\JSports\Site\View\Teamsummary\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_jsports');
$wa->useStyle('com_jsports.teamprofile.style');
$wa->useStyle('com_jsports.teamsummary.style');

$params           = ComponentHelper::getParams('com_jsports');
$showstandings    = $params->get('showstandings');
$downloadschedule = $params->get('downloadcvsschedule');

$s       = $this->summary;
$overall = $s['overall'];

$profileUrl = Route::_('index.php?option=com_jsports&view=team&id=' . (int) $this->team->id);

$splits = [
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_OVERALL'   => $s['overall'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_LEAGUE'    => $s['league'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_NONLEAGUE' => $s['nonleague'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_HOME'      => $s['home'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_AWAY'      => $s['away'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_ONERUN'    => $s['onerun'],
];

$diffClass = static function (int $d) : string {
    return $d > 0 ? 'ts-pos' : ($d < 0 ? 'ts-neg' : '');
};
$signed = static function (int $d) : string {
    return $d > 0 ? '+' . $d : (string) $d;
};
?>

<div class="container teamsummary">

	<!-- HEADER -->
	<div class="teamprofile-section container">
		<div class="row align-items-center">
			<div class="col-auto">
				<img class="teamsummary-logo img-responsive" src="<?php echo $this->escape($this->teamlogo); ?>"
					alt="<?php echo $this->escape($this->team->name); ?>" />
			</div>
			<div class="col">
				<h1 class="teamsummary-title"><?php echo $this->escape($this->team->name); ?></h1>
				<div class="teamsummary-subtitle">
					<?php echo $this->escape($this->program->name); ?> &middot;
					<?php echo $this->escape($this->divisionname); ?>
				</div>
				<a href="<?php echo $profileUrl; ?>"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_VIEW_PROFILE'); ?></a>
			</div>
		</div>
	</div>

	<hr class="hr-bar">

	<!-- KEY STATS -->
	<div class="teamprofile-section container">
		<div class="teamsummary-tiles">
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RECORD'); ?></div>
				<div class="ts-value"><?php echo $overall['w'] . '-' . $overall['l'] . '-' . $overall['t']; ?></div>
				<div class="ts-sub"><?php echo Text::sprintf('COM_JSPORTS_TEAMSUMMARY_GP', $overall['gp']); ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_WINPCT'); ?></div>
				<div class="ts-value"><?php echo $this->formatPct($overall['winpct']); ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RUNS'); ?></div>
				<div class="ts-value"><?php echo $overall['rs'] . ' / ' . $overall['ra']; ?></div>
				<div class="ts-sub"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RS_RA'); ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RUNDIFF'); ?></div>
				<div class="ts-value <?php echo $diffClass($overall['diff']); ?>"><?php echo $signed($overall['diff']); ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_STREAK'); ?></div>
				<div class="ts-value"><?php echo $s['streak']; ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_DIVRANK'); ?></div>
				<div class="ts-value">
					<?php echo $this->position ? $this->ordinal($this->position) : '-'; ?>
				</div>
				<div class="ts-sub">
					<?php echo $this->position
					    ? Text::sprintf('COM_JSPORTS_TEAMSUMMARY_OF_N', count($this->standings))
					    : Text::_('COM_JSPORTS_TEAMSUMMARY_NA'); ?>
				</div>
			</div>
		</div>
	</div>

	<!-- SPLITS -->
	<div class="teamprofile-section container">
		<h3 id="splits"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_SPLITS_HEADING'); ?></h3>
		<hr class="hr-bar">
		<div class="teamprofile-table-wrapper">
			<table class="table teamsummary-table">
				<thead>
					<tr>
						<th scope="col"></th>
						<th scope="col">GP</th>
						<th scope="col">W</th>
						<th scope="col">L</th>
						<th scope="col">T</th>
						<th scope="col">PCT</th>
						<th scope="col">RS</th>
						<th scope="col">RA</th>
						<th scope="col">DIFF</th>
						<th scope="col">RS/G</th>
						<th scope="col">RA/G</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($splits as $label => $rec) { ?>
					<tr>
						<th scope="row"><?php echo Text::_($label); ?></th>
						<td><?php echo $rec['gp']; ?></td>
						<td><?php echo $rec['w']; ?></td>
						<td><?php echo $rec['l']; ?></td>
						<td><?php echo $rec['t']; ?></td>
						<td><?php echo $rec['gp'] ? $this->formatPct($rec['winpct']) : '-'; ?></td>
						<td><?php echo $rec['rs']; ?></td>
						<td><?php echo $rec['ra']; ?></td>
						<td class="<?php echo $diffClass($rec['diff']); ?>"><?php echo $signed($rec['diff']); ?></td>
						<td><?php echo $rec['gp'] ? number_format($rec['rspg'], 1) : '-'; ?></td>
						<td><?php echo $rec['gp'] ? number_format($rec['rapg'], 1) : '-'; ?></td>
					</tr>
				<?php } ?>
				</tbody>
			</table>
		</div>
	</div>

	<!-- HIGHLIGHTS -->
	<div class="teamprofile-section container">
		<h3 id="highlights"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_HIGHLIGHTS_HEADING'); ?></h3>
		<hr class="hr-bar">
		<div class="row">
			<div class="col-md-6">
				<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_LAST5'); ?>:</strong>
				<?php if (empty($s['lastfive'])) { ?>
					-
				<?php } else {
				    foreach ($s['lastfive'] as $r) { ?>
					<span class="ts-badge ts-badge-<?php echo strtolower($r); ?>"><?php echo $r; ?></span>
				<?php }
				} ?>
				<br/>
				<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_SHUTOUTS'); ?>:</strong>
				<?php echo Text::sprintf('COM_JSPORTS_TEAMSUMMARY_SHUTOUTS_VALUE', $s['shutoutsfor'], $s['shutoutsagainst']); ?>
				<br/>
				<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_BIGGESTWIN'); ?>:</strong>
				<?php if ($s['biggestwin']) {
				    $g = $s['biggestwin']['game'];
				    echo $g->teamscore . '-' . $g->oppscore . ' '
				        . ($g->ishome ? 'vs ' : '@ ') . $this->escape($g->opponentname)
				        . ' (' . $this->escape($g->gamedate) . ')';
				} else { echo '-'; } ?>
				<br/>
				<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_BIGGESTLOSS'); ?>:</strong>
				<?php if ($s['biggestloss']) {
				    $g = $s['biggestloss']['game'];
				    echo $g->teamscore . '-' . $g->oppscore . ' '
				        . ($g->ishome ? 'vs ' : '@ ') . $this->escape($g->opponentname)
				        . ' (' . $this->escape($g->gamedate) . ')';
				} else { echo '-'; } ?>
			</div>
			<div class="col-md-6">
				<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_REMAINING'); ?>:</strong>
				<?php echo $s['scheduled']; ?>
				<br/>
				<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RAINOUTS'); ?>:</strong>
				<?php echo $s['rainedout']; ?> &nbsp;
				<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_CANCELLED'); ?>:</strong>
				<?php echo $s['cancelled']; ?>
				<br/>
				<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_NEXTGAME'); ?>:</strong>
				<?php if ($s['nextgame']) {
				    $g = $s['nextgame'];
				    echo $this->escape($g->gamedate) . ' ' . JSHelper::displayGameTime($g->gametime) . ' '
				        . ($g->ishome ? 'vs ' : '@ ') . $this->escape($g->opponentname);
				    if (!empty($g->location)) {
				        echo '<br/><span class="game-location">' . $this->escape($g->location) . '</span>';
				    }
				} else { echo '-'; } ?>
			</div>
		</div>
	</div>

<?php if ($showstandings && count($this->standings) > 0) { ?>
	<!-- DIVISION STANDINGS -->
	<div class="teamprofile-section container">
		<h3 id="divisionstandings"><?php echo Text::_('COM_JSPORTS_PROFILE_STANDINGS_HEADING'); ?>&nbsp;(<?php echo $this->escape($this->divisionname); ?>)</h3>
		<hr class="hr-bar">
		<div class="teamprofile-table-wrapper">
			<table class="table teamsummary-table">
				<thead>
					<tr>
						<th scope="col">#</th>
						<th scope="col"><?php echo Text::_('COM_JSPORTS_TEAMNAME'); ?></th>
						<th scope="col">W</th>
						<th scope="col">L</th>
						<th scope="col">T</th>
						<th scope="col">RA</th>
						<th scope="col">RS</th>
						<th scope="col">Pts</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($this->standings as $i => $row) {
				    $isThisTeam = ((int) $row['teamid'] === (int) $this->team->id);
				    $rowUrl = Route::_('index.php?option=com_jsports&view=teamsummary&teamid=' . (int) $row['teamid']
				        . '&programid=' . (int) $this->program->id);
				?>
					<tr class="<?php echo $isThisTeam ? 'ts-current-team' : ''; ?>">
						<td><?php echo $i + 1; ?></td>
						<td><a href="<?php echo $rowUrl; ?>"><?php echo $this->escape($row['teamname']); ?></a></td>
						<td><?php echo $row['wins']; ?></td>
						<td><?php echo $row['losses']; ?></td>
						<td><?php echo $row['ties']; ?></td>
						<td><?php echo $row['runsallowed']; ?></td>
						<td><?php echo $row['runsscored']; ?></td>
						<td><?php echo $row['points']; ?></td>
					</tr>
				<?php } ?>
				</tbody>
			</table>
		</div>
	</div>
<?php } ?>

	<!-- SCHEDULE (same layout as the Team Profile) -->
	<div class="teamprofile-section container">
		<h3 id="schedule"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_SCHEDULE_HEADING'); ?> - <?php echo $this->escape($this->program->name); ?>
		<?php if ($downloadschedule) { ?>
			<a href="index.php?option=com_jsports&task=team.downloadSchedule&tmpl=component&teamid=<?php echo (int) $this->team->id; ?>&programid=<?php echo (int) $this->program->id; ?>"
				target="new" title="Download as CSV" download>
				<span class="fa fa-solid fa-download fa-sm mt-4 me-2" aria-hidden="true" style="float: right;"></span>
			</a>
		<?php } ?>
		</h3>
		<hr class="hr-bar">
		<div class="teamprofile-table-wrapper">
		<?php if (count($this->games) === 0) { ?>
			<?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_NOGAMES'); ?>
		<?php } else { ?>
			<table class="table">
				<thead>
					<tr>
						<th scope="col">Date</th>
						<th scope="col">Time</th>
						<th scope="col">Name</th>
						<th scope="col">W/L</th>
						<th scope="col">Away</th>
						<th scope="col">Home</th>
						<th scope="col">Status*</th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($this->games as $game) { ?>
					<tr>
						<td><?php echo $this->escape($game->gamedate); ?></td>
						<td><?php echo JSHelper::displayGameTime($game->gametime); ?></td>
						<td><?php echo $this->escape($game->name);
							// Display indicator for NON-LEAGUE GAME
							if (!$game->leaguegame) {
							    echo '**';
							}
							?>
							<br/>
							<span class="game-location"><?php echo $this->escape($game->location); ?></span>
						</td>
						<td>
							<?php if (in_array($game->result, ['W', 'L', 'T'], true)) { ?>
								<span class="ts-badge ts-badge-<?php echo strtolower($game->result); ?>"><?php echo $game->result; ?></span>
							<?php } else { ?>
								-
							<?php } ?>
						</td>
						<td><?php echo $game->awayteamscore; ?></td>
						<td><?php echo $game->hometeamscore; ?></td>
						<td><?php echo $this->escape($game->gamestatus); ?></td>
					</tr>
				<?php } ?>
				</tbody>
			</table>
			<span class="game-legend"><?php echo Text::_('COM_JSPORTS_GAME_LEGEND'); ?></span>
		<?php } ?>
		</div>
	</div>

	<div class="teamsummary-footnote">
		<?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_FOOTNOTE'); ?>
	</div>
</div>
