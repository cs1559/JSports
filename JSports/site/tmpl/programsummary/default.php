<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Program Summary - league-level statistics for a program.
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Layout\LayoutHelper;
use FP4P\Component\JSports\Site\Objects\stats\ProgramSummaryStatistics;
use FP4P\Component\JSports\Site\Helpers\MarginSettings;

/** @var \FP4P\Component\JSports\Site\View\Programsummary\HtmlView $this */

$wa = $this->getDocument()->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_jsports');
$wa->useStyle('com_jsports.teamprofile.style');
$wa->useStyle('com_jsports.teamsummary.style');
$wa->useStyle('com_jsports.programsummary.style');

$showstandings = (bool) ComponentHelper::getParams('com_jsports')->get('showstandings');

$sched   = $this->schedule;
$m       = $this->margins;
$h       = $this->highlights;
$showLeaders = $showstandings && count($this->leaders) > 0;

$teamUrl = fn(int $teamid) => Route::_('index.php?option=com_jsports&view=teamsummary&teamid=' . $teamid
    . '&programid=' . (int) $this->program->id);

$gameLine = function (?array $g) : string {
    if ($g === null) {
        return '-';
    }
    return $this->escape($g['away']) . ' ' . $g['awayscore'] . ', '
        . $this->escape($g['home']) . ' ' . $g['homescore'];
};
$gameSub = function (?array $g) : string {
    if ($g === null) {
        return '';
    }
    return $this->escape(trim($g['division'] . ' · ' . $this->shortDate($g['gamedate']), ' ·'));
};
?>

<div class="container teamsummary programsummary">

	<!-- HEADER -->
	<div class="teamprofile-section container">
		<div class="ps-header">
			<div>
				<h1 class="teamsummary-title"><?php echo $this->escape($this->program->name); ?></h1>
				<div class="teamsummary-subtitle"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_HEADING'); ?></div>
			</div>
			<?php echo LayoutHelper::render('jsports.programsummary.picker', [
			    'programs'   => $this->programlist,
			    'selectedid' => (int) $this->program->id,
			], JPATH_SITE . '/components/com_jsports/layouts'); ?>
		</div>
	</div>

	<hr class="hr-bar">

	<?php if ($this->message !== '') { ?>
	<div class="teamprofile-section container">
		<div class="alert alert-info" role="alert"><?php echo $this->escape($this->message); ?></div>
	</div>
	<?php } ?>

	<!-- KEY FIGURES -->
	<div class="teamprofile-section container">
		<div class="teamsummary-tiles">
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_TEAMS'); ?></div>
				<div class="ts-value"><?php echo (int) $sched['teams']; ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_DIVISIONS'); ?></div>
				<div class="ts-value"><?php echo (int) $sched['divisions']; ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_PLAYERS'); ?></div>
				<div class="ts-value"><?php echo (int) $this->players; ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_GAMES_PLAYED'); ?></div>
				<div class="ts-value"><?php echo (int) $sched['completed']; ?></div>
				<div class="ts-sub"><?php echo Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_OF_DUE', $sched['due'], $this->pct($sched['completion'])); ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_AVG_MARGIN'); ?></div>
				<div class="ts-value"><?php echo $this->num($m->avg_margin ?? null); ?></div>
				<div class="ts-sub"><?php echo Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_MEDIAN', $this->num($m->median_margin ?? null)); ?></div>
			</div>
			<div class="ts-tile">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_ONERUN'); ?></div>
				<div class="ts-value"><?php echo $this->pct($m->pct_one_run ?? null); ?></div>
				<div class="ts-sub"><?php echo Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_BLOWOUTS', $this->pct($m->pct_blowout ?? null)); ?></div>
			</div>
		</div>
	</div>

	<!-- SEASON HIGHLIGHTS -->
	<div class="teamprofile-section container">
		<h3 id="highlights"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_HIGHLIGHTS_HEADING'); ?></h3>
		<hr class="hr-bar">
		<div class="ps-highlights">
			<div class="ps-card">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_HIGHEST_SCORING'); ?></div>
				<div class="ps-card-value"><?php echo $gameLine($h['highestscoring']); ?></div>
				<div class="ts-sub"><?php echo $gameSub($h['highestscoring']); ?></div>
			</div>
			<div class="ps-card">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_BIGGEST_WIN'); ?></div>
				<div class="ps-card-value"><?php echo $gameLine($h['biggestwin']); ?></div>
				<div class="ts-sub"><?php echo $gameSub($h['biggestwin']); ?></div>
			</div>
			<div class="ps-card">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_LONGEST_STREAK'); ?></div>
				<?php if ($s = $h['longeststreak']) { ?>
					<div class="ps-card-value"><?php echo Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_N_WINS', $s['value']); ?></div>
					<div class="ts-sub"><a href="<?php echo $teamUrl($s['teamid']); ?>"><?php echo $this->escape($s['teamname']); ?></a> &middot; <?php echo $this->escape($s['division']); ?></div>
				<?php } else { ?>
					<div class="ps-card-value">-</div>
				<?php } ?>
			</div>
			<div class="ps-card">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_MOST_ONERUN'); ?></div>
				<?php if ($s = $h['mostonerun']) { ?>
					<div class="ps-card-value"><?php echo (int) $s['value']; ?></div>
					<div class="ts-sub"><a href="<?php echo $teamUrl($s['teamid']); ?>"><?php echo $this->escape($s['teamname']); ?></a> &middot; <?php echo $this->escape($s['division']); ?></div>
				<?php } else { ?>
					<div class="ps-card-value">-</div>
				<?php } ?>
			</div>
			<?php foreach (['marginone'  => Text::_('COM_JSPORTS_PROGRAMSUMMARY_DECIDED_BY_ONE'),
			                'marginband' => Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_DECIDED_BY_RANGE', ProgramSummaryStatistics::MARGIN_BAND_LOW, MarginSettings::bandHigh()),
			                'marginover' => Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_DECIDED_BY_MORE', MarginSettings::bandHigh() + 1)] as $key => $label) { ?>
			<div class="ps-card">
				<div class="ts-label"><?php echo $label; ?></div>
				<div class="ps-card-value"><?php echo (int) $h[$key]['count']; ?></div>
				<div class="ts-sub"><?php echo Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_OF_DECIDED', $this->pct($h[$key]['pct'])); ?></div>
			</div>
			<?php } ?>
			<div class="ps-card">
				<div class="ts-label"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_UNBEATEN'); ?></div>
				<div class="ps-card-value"><?php echo count($h['unbeaten']); ?></div>
				<div class="ts-sub">
					<?php foreach ($h['unbeaten'] as $i => $u) {
					    echo $i ? ', ' : ''; ?>
						<a href="<?php echo $teamUrl($u['teamid']); ?>"><?php echo $this->escape($u['teamname']); ?></a> (<?php echo $this->escape($u['record']); ?>)
					<?php } ?>
				</div>
			</div>
		</div>
	</div>

	<div class="teamsummary-footnote">
		<?php echo Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_FOOTNOTE',
		    MarginSettings::blowout(),
		    ProgramSummaryStatistics::UNBEATEN_MIN_GAMES); ?>
	</div>

	<!-- COMPETITIVENESS BY DIVISION -->
	<div class="teamprofile-section container">
		<h3 id="competitiveness"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_COMPETITIVE_HEADING'); ?></h3>
		<hr class="hr-bar">
		<?php if (count($this->divisionmargins) === 0) { ?>
			<p><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_NOGAMES'); ?></p>
		<?php } else { ?>
		<div class="teamprofile-table-wrapper">
			<table class="table teamsummary-table ps-table">
				<thead>
					<tr>
						<th scope="col"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_DIVISION'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_GAMES'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_AVG_MARGIN_SHORT'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_MEDIAN_SHORT'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_ONERUN_SHORT'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_RANGE_SHORT', ProgramSummaryStatistics::MARGIN_BAND_LOW, MarginSettings::bandHigh()); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_MORE_SHORT', MarginSettings::bandHigh() + 1); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_BLOWOUTS_SHORT'); ?></th>
						<?php if ($showLeaders) { ?>
							<th scope="col"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_LEADER'); ?></th>
						<?php } ?>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($this->divisionmargins as $d) {
				    $leader = $this->leaders[$d->divisionid] ?? null; ?>
					<tr>
						<th scope="row"><?php echo $this->escape($d->name); ?></th>
						<td class="ps-num"><?php echo (int) $d->gamecount; ?></td>
						<td class="ps-num"><?php echo $this->num($d->avg_margin); ?></td>
						<td class="ps-num"><?php echo $this->num($d->median_margin); ?></td>
						<td class="ps-num"><?php echo $this->pct($d->pct_one_run); ?></td>
						<td class="ps-num"><?php echo $this->pct($d->pct_band); ?></td>
						<td class="ps-num"><?php echo $this->pct($d->pct_over); ?></td>
						<td class="ps-num"><?php echo $this->pct($d->pct_blowout); ?></td>
						<?php if ($showLeaders) { ?>
							<td>
								<?php if ($leader) { ?>
									<a href="<?php echo $teamUrl((int) $leader['teamid']); ?>"><?php echo $this->escape($leader['teamname']); ?></a>
								<?php } else { echo '-'; } ?>
							</td>
						<?php } ?>
					</tr>
				<?php } ?>
				</tbody>
			</table>
		</div>
		<?php } ?>
	</div>


	<!-- SCHEDULE HEALTH BY DIVISION -->
	<div class="teamprofile-section container">
		<h3 id="schedule"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_SCHEDULE_HEADING'); ?></h3>
		<hr class="hr-bar">
		<p class="ps-note"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_SCHEDULE_NOTE'); ?></p>
		<div class="teamprofile-table-wrapper">
			<table class="table teamsummary-table ps-table ps-sticky-first">
				<thead>
					<tr>
						<th scope="col"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_DIVISION'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_TEAMS'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_SCHEDULED'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_PLAYED'); ?></th>
						<th scope="col" class="ps-bar-col"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_COMPLETION'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_RAINEDOUT'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_CANCELLED'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_UNREPORTED'); ?></th>
						<th scope="col" class="ps-num"><?php echo Text::_('COM_JSPORTS_PROGRAMSUMMARY_UPCOMING'); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach (array_merge($sched['bydivision'], [null]) as $d) {
				    $isTotal = $d === null;
				    $row     = $isTotal ? $sched : $d;
				    $w       = $row['completion'] === null ? 0 : (int) round($row['completion']);
				    if ($isTotal) { ?>
				</tbody>
				<tfoot>
				<?php } ?>
					<tr>
						<th scope="row"><?php echo $isTotal ? Text::_('COM_JSPORTS_PROGRAMSUMMARY_ALL') : $this->escape($d['name']); ?></th>
						<td class="ps-num"><?php echo (int) $row['teams']; ?></td>
						<td class="ps-num"><?php echo (int) $row['total']; ?></td>
						<td class="ps-num"><?php echo (int) $row['completed']; ?></td>
						<td class="ps-bar-col">
							<div class="ps-bar-row">
								<span class="ps-bar" aria-hidden="true"><span class="ps-bar-fill" style="width: <?php echo $w; ?>%"></span></span>
								<span class="ps-bar-value"><?php echo $this->pct($row['completion']); ?></span>
							</div>
						</td>
						<td class="ps-num"><?php echo (int) $row['rainedout']; ?></td>
						<td class="ps-num"><?php echo (int) $row['cancelled']; ?></td>
						<td class="ps-num"><?php echo (int) $row['unreported']; ?></td>
						<td class="ps-num"><?php echo (int) $row['upcoming']; ?></td>
					</tr>
				<?php } ?>
				</tfoot>
			</table>
		</div>
	</div>


</div>
