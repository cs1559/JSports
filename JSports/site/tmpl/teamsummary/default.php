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
use Joomla\CMS\Layout\LayoutHelper;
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

// Tiles, Team Statistics and Highlights are shared with the Team Profile.
$layoutBase = JPATH_SITE . '/components/com_jsports/layouts';

$profileUrl = Route::_('index.php?option=com_jsports&view=team&id=' . (int) $this->team->id);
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
		<?php echo LayoutHelper::render('jsports.teamsummary.tiles', [
		    'summary'   => $s,
		    'position'  => $this->position,
		    'teamcount' => count($this->standings),
		    'showrank'  => true,
		], $layoutBase); ?>
	</div>

	<!-- SPLITS -->
	<div class="teamprofile-section container">
		<h3 id="splits"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_SPLITS_HEADING'); ?></h3>
		<hr class="hr-bar">
		<?php echo LayoutHelper::render('jsports.teamsummary.splits', ['summary' => $s], $layoutBase); ?>
	</div>

	<!-- HIGHLIGHTS -->
	<div class="teamprofile-section container">
		<h3 id="highlights"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_HIGHLIGHTS_HEADING'); ?></h3>
		<hr class="hr-bar">
		<?php echo LayoutHelper::render('jsports.teamsummary.highlights', ['summary' => $s], $layoutBase); ?>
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
