<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use FP4P\Component\JSports\Administrator\Helpers\Html;
use Joomla\CMS\Component\ComponentHelper;
use FP4P\Component\JSports\Site\Services\UserService;
use FP4P\Component\JSports\Site\Services\SecurityService;

// Load Web Asset Manager
$wa = $this->document->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_jsports');
$wa->useScript('com_jsports.jsports.script');
$wa->useStyle('com_jsports.standings.style');
$params = ComponentHelper::getParams('com_jsports');
$showposition = $params->get('showposition');
if (!$this->program->setupfinal) {
    $season_note = Text::_('COM_JSPORTS_PROGRAM_PENDING');
} else {
    $season_note = null;
}
$showoverride = SecurityService::isAdmin();

// "Top" link - same look as the team profile page; defined once so every instance is identical
$topLabel = Text::_('COM_JSPORTS_PAGELINK_TOP');
$topLink  = '<div class="standings-section-footer">'
          . '<a class="btn btn-outline-secondary rounded-pill text-nowrap pagelink-top" href="#top" title="'
          . $this->escape($topLabel) . '"><span class="fa fa-solid fa-arrow-up" aria-hidden="true"></span> '
          . $this->escape($topLabel) . '</a></div>';
?>
<div id="standings-container">
<?php if (!$this->program->registrationonly) { ?>
		<h1><span id="standings-league-description">League Standings - <?php echo $this->program->name; ?></span></h1>
		<br/>
		<?php
		if (!is_null($season_note)) {
		    ?>
		    	<div class="alert alert-primary"><?php echo $season_note; ?></div>
			<?php
		}

		if (!$this->program->publishstandings && !$showoverride) {
                echo "<h3>Standings for this program have not been published</h3>";
		} else {
        ?>
		<?php
			// Only offer divisions that actually have a table on the page
			$divisionsWithTeams = array_flip(array_map(
				static fn ($row) => (int) $row['divisionid'],
				$this->standings ?? []
			));
		?>
		<?php if (!empty($divisionsWithTeams)) { ?>
		<div class="standings-division-jump">
			<label for="standings-division-select" class="standings-division-jump-label">
				<span class="fa fa-solid fa-arrow-down" aria-hidden="true"></span>
				<?php echo Text::_('COM_JSPORTS_STANDINGS_JUMPTO'); ?>
			</label>
			<select id="standings-division-select" class="form-select standings-division-select">
				<option value=""><?php echo Text::_('COM_JSPORTS_STANDINGS_JUMPTO_SELECT'); ?></option>
				<?php foreach ($this->divisions as $div) {
					if (!isset($divisionsWithTeams[(int) $div['id']])) {
						continue;
					} ?>
				<option value="div<?php echo (int) $div['id']; ?>"><?php echo $this->escape($div['name']); ?></option>
				<?php } ?>
			</select>
		</div>
		<?php } ?>

		<?php
			// Explain how this program's standings are ordered (matches the
			// ORDER BY used for each standingspolicy in StandingsService).
			switch ($this->program->standingspolicy ?? 'POINTS') {
				case 'PTSH2H':
					$rankIntro    = Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_POINTS');
					$rankSteps    = [
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_H2H_POINTS'),
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_H2H_RA'),
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_H2H_RS'),
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_RA'),
					];
					$rankOutro    = Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_H2H_RESTART');
					break;
				case 'WINPCT':
					$rankIntro    = Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_WINPCT');
					$rankSteps    = [
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_RA'),
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_RS'),
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_GP'),
					];
					$rankOutro    = '';
					break;
				default: // POINTS
					$rankIntro    = Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_POINTS');
					$rankSteps    = [
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_RA'),
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_RS'),
						Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_GP'),
					];
					$rankOutro    = '';
					break;
			}
		?>
		<details class="standings-rank-note">
			<summary>
				<span class="fa fa-solid fa-circle-info" aria-hidden="true"></span>
				<?php echo Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_TITLE'); ?>
			</summary>
			<p><?php echo $this->escape($rankIntro); ?></p>
			<p><?php echo Text::_('COM_JSPORTS_STANDINGS_RANKNOTE_TIES'); ?></p>
			<ol>
				<?php foreach ($rankSteps as $rankStep) { ?>
				<li><?php echo $this->escape($rankStep); ?></li>
				<?php } ?>
			</ol>
			<?php if ($rankOutro !== '') { ?>
			<p><?php echo $this->escape($rankOutro); ?></p>
			<?php } ?>
		</details>
		<?php
			$x = 0;
			$prevdiv = 0;
			$first = true;
			foreach ($this->standings as $item)
			{
				if ($x % 2) {
					$rowclass = "standings-row-even";
				} else {
					$rowclass = "standings-row-odd";
				}
				$x  += 1;
				if ($item['divisionid'] != $prevdiv) {

					if ($first) {

					}  else { ?>
					    </tbody>
					    </table>
					    </div>
					    <?php echo $topLink; ?>
					    <?php
					}
                    ?>
                    <div id="div<?php echo $item['divisionid']; ?>" class="jsports-table-wrapper">
					<h3 id="divtitle<?php echo $item['divisionid']; ?>" class="standings-division-title"><?php echo $item['divisionname'] ?></h3>

						<table class="table table-striped standings-table" aria-labelledby="divtitle<?php echo $item['divisionid']; ?>">

    					<thead>
    					<tr class="standings-table-division-subheader-row">
    					<?php  if ($showposition) { ?>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_POSITION'); ?></th>
    						<?php  } ?>
    						<th scope="col" class="standings-table-stats-cell-header standings-team-cell"><?php echo Text::_('COM_JSPORTS_TEAMNAME'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header standings-points-cell"><?php echo Text::_('COM_JSPORTS_POINTS'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_WINS'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_LOSSES'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_TIES'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_GP'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_RUNSSCORED_ABBR'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_RUNSALLOWED_ABBR'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_DIFF'); ?></th>
    						<th scope="col" class="standings-table-stats-cell-header"><?php echo Text::_('COM_JSPORTS_WINPCT'); ?></th>
    					</tr>
    					</thead>
    					<tbody>

    					<?php

					//echo "start table - " . $item['divisionname'] . '<br/>';
					$prevdiv = $item['divisionid'];
				}
                ?>
				<tr class="<?php echo $rowclass; ?>">
				<?php
        				if ($showposition) {
				?>

					<td class="standings-table-stats-cell">
						<?php echo $item['position']; ?>
					</td>
					<?php  } ?>
					<th scope="row" class="standings-team-cell">
						<?php
							$link		= Route::_( 'index.php?option=com_jsports&view=team&id=' .$item['teamid'] );
							echo "<a href=\"" . $link . "\">" . $item['teamname'] . "</a>";

							// Badges (trophies) earned by this team for this program —
							// added to the standings row by getProgramStandings().
							$teamBadges = $item['badges'] ?? [];
							if (!empty($teamBadges)) {
								$badgeTitles = array_map(
									static fn ($badge) => $badge['name'],
									$teamBadges
								);
								$badgeTooltip = htmlspecialchars(
									implode(', ', $badgeTitles),
									ENT_QUOTES,
									'UTF-8'
								);
								?>
								<span class="standings-team-badge" title="<?php echo $badgeTooltip; ?>">
									🏆
								</span>
								<?php
							}
						?>
					</th>
					<td class="standings-table-stats-cell standings-points-cell">
						<?php echo $item['points'];?>
					</td>
					<td class="standings-table-stats-cell">
						<?php echo $item['wins'];?>
					</td>
					<td class="standings-table-stats-cell">
						<?php echo $item['losses'];?>
					</td>
					<td class="standings-table-stats-cell">
						<?php echo $item['ties'];?>
					</td>
					<td class="standings-table-stats-cell">
						<?php //echo $item['wins'] + $item['losses'] + $item['ties'];?>
						<?php echo $item['gamesplayed'];?>
					</td>
					<td class="standings-table-stats-cell">
						<?php echo $item['runsscored'];?>
					</td>
					<td class="standings-table-stats-cell">
						<?php echo $item['runsallowed'];?>
					</td>
					<?php
						// Run differential: "+" on positive values, colored by sign
						$rundiff = (int) $item['runsscored'] - (int) $item['runsallowed'];
						if ($rundiff > 0) {
							$diffclass = ' standings-diff-positive';
							$difftext  = '+' . $rundiff;
						} elseif ($rundiff < 0) {
							$diffclass = ' standings-diff-negative';
							$difftext  = (string) $rundiff;
						} else {
							$diffclass = '';
							$difftext  = '0';
						}
					?>
					<td class="standings-table-stats-cell<?php echo $diffclass; ?>">
						<?php echo $difftext; ?>
					</td>
					<td class="standings-table-stats-cell">
						<?php
							//echo number_format($obj->getWinningPercentage(),4);
						   echo number_format($item['winpct'],4);
						   ?>

					</td>
				</tr>

				<?php
				$first = false;
 			}
			echo "</tbody></table></div>";

	?>
			<?php echo $topLink; ?>

			<?php if ($this->program->status !== 'C') { ?>
			<p class="standings-footnote">
				<?php echo Text::_('COM_JSPORTS_STANDINGS_FOOTNOTE'); ?>
			</p>
			<?php } ?>

	<?php }

}   // IF/THEN IF PUBLISHED
	?>
</div>
