<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
defined('_JEXEC') or die();

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Factory;
use FP4P\Component\JSports\Site\Services\GameService;
use FP4P\Component\JSports\Site\Helpers\JSHelper;
use Joomla\CMS\Component\ComponentHelper;
use FP4P\Component\JSports\Site\Ads\AdsManager;

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');

// Set Page Title and load specific stylesheet
// $document = Factory::getDocument();
$document = Factory::getApplication()->getDocument();

// Load Web Asset Manager
$wa = $this->document->getWebAssetManager();
$wa->getRegistry()->addExtensionRegistryFile('com_jsports');
$wa->useScript('com_jsports.jsports.script');
$wa->useStyle('com_jsports.teamprofile.style');
$wa->useStyle('com_jsports.campaigns.style');

$params = ComponentHelper::getParams('com_jsports');
$showlinks = $params->get('showpagelinks');
$showstandings = $params->get('showstandings');
$showlocation = $params->get('showlocation');
$showhits = $params->get('showhits');
$downloadschedule = $params->get('downloadcvsschedule');

$document->setTitle(Text::_('COM_JSPORTS_TEAMPROFILE_PAGE_TITLE'));

// If the standings program the program haven't been published, then suppress display on profile.
if (!$this->recentprogram->publishstandings) {
    $showstandings = false;
}

// "Top" link - defined once so every instance is identical
$topLabel = Text::_('COM_JSPORTS_PAGELINK_TOP');
$topLink  = '<a class="btn btn-outline-secondary rounded-pill text-nowrap pagelink-top" href="#teamprofile-top" title="'
          . $this->escape($topLabel) . '"><span class="fa fa-solid fa-arrow-up" aria-hidden="true"></span> '
          . $this->escape($topLabel) . '</a>';
?>


<?php
   echo AdsManager::renderCampaign('teamprofile-top');
?>

<div class="container" id="teamprofile-top">
	<form
		action="<?php echo Route::_('index.php?option=com_jsports&view=team&id=' . $this->data->id); ?>"
		method="post" name="profileform" id="profile-form"
		class="form-validate">


		<div class="teamprofile-section container">  <!--  Header/Menu -->
			<div class="row">
				<div class="teamprofile-header-name">
					<h1><?php echo $this->data->name; ?> Team Profile</h1>
				</div>
			</div>  <!--  END OF ROW -->
			<div class="row">
				<div class="teamprofile-header-actions">
    		<?php
                    if ($this->canEdit) {
                        echo $this->profilemenu;
                        
                        if (!$this->data->tournament && $this->active) {
                            ?>
                            <br/>
                            <div class="alert alert-warning" role="alert">
	                            <strong><?php echo Text::_('COM_JSPORTS_WARNING_NOTPLAYING_TOURNAMENT'); ?></strong>
                            </div>
                            <?php 
                        }
                    }
                    ?>
    			</div> <!--  END OF ACTIONS -->
    		</div> <!--  END OF ROW -->
    		

		</div> <!--  end of section -->

		<hr class="hr-bar">

			<div class="teamprofile-section container">  <!--  LOGO/General Data -->
				<div class="row">
					<div class="teamprofile-logo col-lg-3 text-center">
 <img class="img-fluid" alt="<?php echo $this->escape($this->data->name); ?> logo"
     src="<?php echo $this->teamlogo; ?>?v=<?php echo @filemtime(JPATH_ROOT . '/' . ltrim($this->teamlogo, '/')) ?: 1; ?>" />
     
					</div>
					<div class="teamprofile-info col-lg-5">
						<strong>Team ID:</strong>&nbsp;<?php echo $this->data->id; ?><br /> 
						<strong>Contact Name: </strong>&nbsp;<?php echo $this->data->contactname; ?><br /> 
						<?php if ($showlocation) {?>
							<strong>City/State:</strong>&nbsp;<?php echo $this->data->city . ", " . $this->data->state; ?><br />
						<?php } ?>
						<strong>Contact Phone:</strong>&nbsp;<?php echo $this->data->contactphone; ?><br />
						<strong>Contact Email: </strong>&nbsp;<?php echo HTMLHelper::_('email.cloak', $this->data->contactemail); ?><br />
						<strong>Website: </strong>&nbsp;
						<?php
						$website = trim((string) ($this->data->websiteurl ?? ''));
						if ($website !== '') {
						    // Add a scheme if the user entered something like "www.myteam.com"
						    $href = preg_match('#^https?://#i', $website) ? $website : 'https://' . $website;
						    ?>
                            <a href="<?php echo htmlspecialchars($href, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer">
                                <?php echo htmlspecialchars($website, ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                            <?php
                        } else {
                            echo 'N/A';
                        }
					   ?><br />
						      					
					</div>
					
					<div class="teamprofile-info col-lg-4">
						<strong>Most Recent Program: </strong>&nbsp;<?php echo $this->recentprogram->name; ?><br />
						<strong>Status:</strong>&nbsp;<?php 
						if ($this->active) {
						    echo Text::_('COM_JSPORTS_ACTIVE');
						} else {
						    echo Text::_('COM_JSPORTS_NONACTIVE');  
						}?> <br/>
						<?php if ($showhits) { ?>
							<strong>Hits:</strong>&nbsp;<?php echo $this->data->hits; ?><br />
						<?php } ?>
					</div>
				</div>
			</div>   <!--  end of section -->

<?php if ($showlinks) :
    $pageLinks = ['teamstaff' => Text::_('COM_JSPORTS_PAGELINK_STAFF')];
    if ($showstandings) {
        $pageLinks['divisionstandings'] = Text::_('COM_JSPORTS_PAGELINK_STANDINGS');
        $pageLinks['head2head']         = Text::_('COM_JSPORTS_PAGELINK_HEAD2HEAD');
    }
    $pageLinks['teamstats'] = Text::_('COM_JSPORTS_PAGELINK_STATS');
    $pageLinks['schedule']  = Text::_('COM_JSPORTS_PAGELINK_SCHEDULE');
    $pageLinks['roster']    = Text::_('COM_JSPORTS_PAGELINK_ROSTER');
?>
<nav id="bookmarks" class="teamprofile-pagelinks sticky-top bg-body py-2 mb-3 border-bottom"
     aria-label="<?php echo Text::_('COM_JSPORTS_PAGELINKS'); ?>">
  <div class="d-flex flex-nowrap align-items-center gap-2 overflow-auto">
    <?php foreach ($pageLinks as $anchor => $label) : ?>
      <a class="btn btn-sm btn-outline-primary rounded-pill text-nowrap" href="#<?php echo $anchor; ?>"><?php echo $label; ?></a>
    <?php endforeach; ?>
    <span class="ms-auto"><?php echo $topLink; ?></span>
  </div>
</nav>
<?php endif; ?>

<?php if ($this->summary && $showstandings) : $s = $this->summary; ?>
<div class="teamprofile-summary my-3">
  <div class="text-muted small mb-2">
    <?php echo Text::_('COM_JSPORTS_SUMMARY_BASEDON'); ?>
    <strong><?php echo $this->escape($s['program']); ?></strong>
    <?php if ($s['division'] !== '') : ?>
      &middot; <?php echo $this->escape($s['division']); ?>
    <?php endif; ?>
  </div>

  <div class="row g-2 text-center">
    <div class="col-6 col-md-3">
      <div class="card h-100 p-2 d-flex flex-column">
        <small class="text-muted">Record</small>
        <div class="flex-grow-1 d-flex align-items-center justify-content-center">
          <span class="fs-4 fw-bold"><?php echo $s['record']; ?></span>
        </div>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card h-100 p-2 d-flex flex-column">
        <small class="text-muted">Division Rank</small>
        <div class="flex-grow-1 d-flex align-items-center justify-content-center">
          <?php if ($s['gamesplayed'] === 0) : ?>
            <span class="fs-4 fw-bold text-muted">N/A</span>
          <?php else : ?>
            <span class="fs-4 fw-bold"><?php echo $s['rank'] . ' of ' . $s['teamcount']; ?></span>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card h-100 p-2 d-flex flex-column">
        <small class="text-muted">Run Diff</small>
        <div class="flex-grow-1 d-flex align-items-center justify-content-center">
          <span class="fs-4 fw-bold <?php echo $s['rundiff'] >= 0 ? 'text-success' : 'text-danger'; ?>">
            <?php echo ($s['rundiff'] > 0 ? '+' : '') . $s['rundiff']; ?>
          </span>
        </div>
      </div>
    </div>

    <div class="col-6 col-md-3">
      <div class="card h-100 p-2 d-flex flex-column">
        <small class="text-muted">Avg Run Diff / Game</small>
        <div class="flex-grow-1 d-flex align-items-center justify-content-center">
          <?php if ($s['avgrundiff'] === null) : ?>
            <span class="fs-4 fw-bold text-muted">N/A</span>
          <?php else : ?>
            <span class="fs-4 fw-bold <?php echo $s['avgrundiff'] >= 0 ? 'text-success' : 'text-danger'; ?>">
              <?php echo ($s['avgrundiff'] > 0 ? '+' : '') . number_format($s['avgrundiff'], 1); ?>
            </span>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="teamprofile-nextgame mt-2 small">
    <strong><?php echo Text::_('COM_JSPORTS_SUMMARY_NEXTGAME'); ?>:</strong>
    <?php if ($s['nextgame']) : $ng = $s['nextgame']; ?>
      <?php echo $this->escape($ng->gamedate . ' ' . JSHelper::displayGameTime($ng->gametime)); ?>
      &ndash; <?php echo $this->escape($ng->name); ?>
      <?php if (!empty($ng->location)) : ?>
        <span class="text-muted">(<?php echo $this->escape($ng->location); ?>)</span>
      <?php endif; ?>
    <?php else : ?>
      <span class="text-muted fst-italic"><?php echo Text::_('COM_JSPORTS_SUMMARY_NO_UPCOMING'); ?></span>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
   		
			<div class="teamprofile-section container">  <!--  Team Staff Data -->
				<h3 id="teamstaff"><?php echo Text::_('COM_JSPORTS_PROFILE_STAFF_HEADING'); ?></h3>
				<hr class="hr-bar">
				
				<?php if (count($this->rosterstaff) > 0) { ?>
						<div class="teamprofile-table-wrapper">
            				<table class="table">
            					<thead>
            						<tr>
            							<th scope="col"><?php echo Text::_('COM_JSPORTS_NAME'); ?></th>
            							<th scope="col"><?php echo Text::_('COM_JSPORTS_ROLE'); ?></th>
            						</tr>
            					</thead>
            					<tbody>
            	
            				<?php 
                        	foreach ($this->rosterstaff as $staffitem) {
                            ?>
                            	<tr>
                            		<td><?php echo $staffitem->firstname . " " . $staffitem->lastname; ?> </td>
                            		<td><?php echo $staffitem->role; ?></td>
                            	</tr>
                            <?php } ?>
                            
                            </tbody>
                            </table>
                        </div>
             	<?php } else {    ?>
             				* See Contact Information above *
             	<?php }?>
				<div class="teamprofile-section-footer"><?php echo $topLink; ?></div>
			</div>   <!--  end of section -->

    
<?php if ($showstandings) { ?>

			<div class="teamprofile-section container">  <!--  Divisional Standings -->
				<h3 id="divisionstandings"><?php echo Text::_('COM_JSPORTS_PROFILE_STANDINGS_HEADING'); ?>&nbsp; (<?php echo $this->divisionname; ?>)</h3>
				<hr class="hr-bar">
				
				<?php if (count($this->standings) > 0) { ?>
						<div class="teamprofile-table-wrapper">
            				<table class="table">
            					<thead>
            						<tr>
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
            	
            				<?php 
                        	foreach ($this->standings as $standingsitem) {
                            ?>
                            	<tr>
                            		<td>
                            			<a href="<?php echo Route::_('index.php?option=com_jsports&view=team&id=' . $standingsitem['teamid']); ?>">
                            			<?php echo $standingsitem['teamname']; ?>
                            			</a> 
                        			</td>
                            		<td><?php echo $standingsitem['wins']; ?></td>
                            		<td><?php echo $standingsitem['losses']; ?></td>
                            		<td><?php echo $standingsitem['ties']; ?></td>
                            		<td><?php echo $standingsitem['runsallowed']; ?></td>
                            		<td><?php echo $standingsitem['runsscored']; ?></td>
                        			<td><?php echo $standingsitem['points']; ?></td>
                            	</tr>
                            <?php } ?>
                            
                            </tbody>
                            </table>
                        </div>
             	<?php } else {    ?>
             				* No Standings Information Available *
             	<?php }?>
				<div class="teamprofile-section-footer"><?php echo $topLink; ?></div>
    
			</div>   <!--  end of section -->

<div class="teamprofile-section container">  <!--  Head to Head -->
    <h3 id="head2head"><?php echo Text::_('COM_JSPORTS_PROFILE_HEAD2HEAD'); ?>&nbsp;</h3>
    <hr class="hr-bar">
    NOTE: <?php echo Text::_('COM_JSPORTS_PROFILE_HEAD2HEAD_FOOTNOTE'); ?><br/>

    <?php if (!empty($this->head2headdata)) { ?>
        <div class="teamprofile-table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col"><?php echo Text::_('COM_JSPORTS_TEAMNAME'); ?></th>
                        <th scope="col">Program</th>
                        <th scope="col">W</th>
                        <th scope="col">L</th>
                        <th scope="col">T</th>
                        <th scope="col">RA</th>
                        <th scope="col">RS</th>
                        <th scope="col">Run Diff</th>
                        <th scope="col">Avg Run Diff</th>
                    </tr>
                </thead>
<tbody>
<?php
$prevOpponentId = -1;

foreach ($this->head2headdata as $head2headitem) {
    $currOpponentId = (int) $head2headitem->opponentid;
    $isNewOpponent  = ($currOpponentId !== $prevOpponentId);
    $prevOpponentId = $currOpponentId;
?>
    <tr<?php echo $isNewOpponent ? ' class="h2h-group-start"' : ''; ?>>
        <td>
            <?php if ($isNewOpponent) { ?>
                <a href="<?php echo Route::_('index.php?option=com_jsports&view=team&id=' . $currOpponentId); ?>">
                    <?php echo htmlspecialchars($head2headitem->opponent); ?>
                </a>
            <?php } ?>
        </td>
        <td><?php echo $head2headitem->program; ?></td>
        <td><?php echo $head2headitem->wins; ?></td>
        <td><?php echo $head2headitem->losses; ?></td>
        <td><?php echo $head2headitem->ties; ?></td>
        <td><?php echo $head2headitem->runs_allowed; ?></td>
        <td><?php echo $head2headitem->runs_scored; ?></td>
        <td><?php echo $head2headitem->run_diff; ?></td>
        <td><?php echo $head2headitem->avg_run_diff_per_game; ?></td>
    </tr>
<?php } ?>
</tbody>
            </table>
        </div>
    <?php } else { ?>
        * No Head to Head information available *
    <?php } ?>
				<div class="teamprofile-section-footer"><?php echo $topLink; ?></div>
    
</div>   <!--  end of section -->

<?php } ?>
			<div class="teamprofile-section container">
					<h3 id="teamstats"><?php echo Text::_('COM_JSPORTS_PROFILE_STATISTICS_HEADING'); ?></h3>
					<hr class="hr-bar">
						<div class="teamprofile-table-wrapper">
								<table class="table">
									<thead>
										<tr>
											<th scope="col">Program</th>
											<th scope="col">Division</th>
											<th scope="col">W</th>
											<th scope="col">L</th>
											<th scope="col">T</th>
											<th scope="col">RA</th>
											<th scope="col">RS</th>
											<th scope="col">Pts</th>
										</tr>
									</thead>
									<tbody>
    
                            <?php
                            foreach ($this->programstats as $item) {
                                ?>
                            <tr>
											<td><a
												href="<?php
												echo Route::_('index.php?option=com_jsports&view=teamsummary&teamid=' . $item->teamid . '&programid=' . $item->programid);
// 												echo Route::_('index.php?option=com_jsports&view=schedules&teamid=' . $item->teamid . '&programid=' . $item->programid);
                                ?>"><?php echo $item->programname; ?></a></td>
											<td>
											<?php  
											     if ($showstandings) { 
											         echo $item->divisionname;
											     } else {
											         echo "Unavailable";
											     }
											?> 
											</td>
											<td><?php echo $item->wins; ?> </td>
											<td><?php echo $item->losses; ?> </td>
											<td><?php echo $item->ties; ?> </td>
											<td><?php echo $item->runsallowed; ?> </td>
											<td><?php echo $item->runsscored; ?> </td>
											<td><?php echo $item->points; ?> </td>
										</tr>
    
                            <?php } ?>
                            
                            </tbody>
							</table>
						</div>
				<div class="teamprofile-section-footer"><?php echo $topLink; ?></div>
			</div>  <!--  end of section  -->

			<!--  SCHEDULE SECTION -->
			<div class="teamprofile-section container">   
				<h3 id="schedule">Schedule - <?php echo $this->recentprogram->name; ?>
				<?php if ($downloadschedule) { ?>
						<a href="<?php echo Route::_('index.php?option=com_jsports&task=team.downloadSchedule&tmpl=component&teamid=' . $this->teamid . '&programid=' . $this->programid);?>" target="new" title="Download as CSV" download>
							<span class="fa fa-solid fa-download fa-sm mt-4 me-2 schedule-download-icon" aria-hidden="true"></span>
						</a>
				<?php } ?>
				</h3>
					<hr class="hr-bar">
						<div class="teamprofile-table-wrapper">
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
	                            <?php
                                foreach ($this->games as $game) {
                                ?>
									<tr>
										<td><?php echo $game->gamedate; ?></td>
										<td><?php echo JSHelper::displayGameTime($game->gametime);?> </td>
										<td><?php echo $game->name; 
    										// Display indicator for NON-LEAGUE GAME
    										if (!$game->leaguegame) {
    										    echo '**';
    										}
    										?>
    										<br/>
    										<span class="game-location"><?php echo $game->location; ?></span>
										</td>
										<?php $wl = GameService::getWinLoss($this->data->id, $game);
$cls = ['W' => 'bg-success', 'L' => 'bg-danger', 'T' => 'bg-secondary'][substr($wl, 0, 1)] ?? ''; ?>
<td><?php echo $cls ? "<span class=\"badge $cls\">$wl</span>" : $wl; ?></td>
										<td><?php echo $game->awayteamscore; ?></td>
										<td><?php echo $game->hometeamscore; ?></td>
										<td><?php echo $game->gamestatus; ?></td>
									</tr>
                            	<?php } ?>
									</tbody>
								</table>
								<span class="game-legend"><?php echo Text::_('COM_JSPORTS_GAME_LEGEND'); ?></span>
								<br/>
						</div>
				<div class="teamprofile-section-footer"><?php echo $topLink; ?></div>
			</div>  <!--  end of section  -->

			<!-- ROSTER SECTION -->
			<div class="teamprofile-section container">  <!--  Team Staff Data -->
				<h3 id="roster"><?php echo Text::_('COM_JSPORTS_PROFILE_ROSTER_HEADING'); ?></h3>
				<hr class="hr-bar">
				
				<?php 
				if ($this->canSeeRoster) {
				    if (count($this->rosterplayers) > 0) { ?>
						<div class="teamprofile-table-wrapper">
            				<table class="table">
            					<thead>
            						<tr>
            							<th scope="col">Name</th>
        								<th scope="col">No.</th>
            						</tr>
            					</thead>
            					<tbody>
            	
            				<?php 
                        	foreach ($this->rosterplayers as $rosteritem) {
                            ?>
                            	<tr>
                            		<td><?php echo $rosteritem->firstname . " " . $rosteritem->lastname; ?> </td>
                            		<td><?php echo $rosteritem->playernumber; ?></td>
                            	</tr>
                            <?php } ?>
                            
                            </tbody>
                            </table>
                        </div>
             	<?php } else {    ?>
             				* No Players on Roster *
             	<?php 
                        }
				} else {
				    echo "No Players on File or not authorized to view roster";
				}
             	
             	
             	?>
				<div class="teamprofile-section-footer"><?php echo $topLink; ?></div>
			</div>   <!--  end of section -->


			<div class="teamprofile-section">									
			</div>	  <!--  end of section -->
	
	
	
		 <input type="hidden" name="task" value="">
			<?php echo HTMLHelper::_('form.token'); ?>

		
	</form>

</div>  <!--  end of container -->

<?php
    echo AdsManager::renderCampaign('teamprofile-bottom');
?>
