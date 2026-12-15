<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Shared layout: highlights for a team in one program (Team Summary and Team Profile).
 *
 * $displayData:
 *   summary  array  TeamSummaryStatistics::getSummary()
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;
use FP4P\Component\JSports\Site\Helpers\JSHelper;

$s = $displayData['summary'];

$e = static fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$gameText = static function ($g) use ($e) : string {
    return $g->teamscore . '-' . $g->oppscore . ' '
        . ($g->ishome ? 'vs ' : '@ ') . $e($g->opponentname)
        . ' (' . $e($g->gamedate) . ')';
};
?>
<div class="row">
	<div class="col-md-6">
		<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_LAST5'); ?>:</strong>
		<?php if (empty($s['lastfive'])) { ?>
			-
		<?php } else {
		    foreach ($s['lastfive'] as $r) { ?>
			<span class="ts-badge ts-badge-<?php echo strtolower($r); ?>"><?php echo $e($r); ?></span>
		<?php }
		} ?>
		<br/>
		<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_SHUTOUTS'); ?>:</strong>
		<?php echo Text::sprintf('COM_JSPORTS_TEAMSUMMARY_SHUTOUTS_VALUE', $s['shutoutsfor'], $s['shutoutsagainst']); ?>
		<br/>
		<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_BIGGESTWIN'); ?>:</strong>
		<?php echo $s['biggestwin'] ? $gameText($s['biggestwin']['game']) : '-'; ?>
		<br/>
		<strong><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_BIGGESTLOSS'); ?>:</strong>
		<?php echo $s['biggestloss'] ? $gameText($s['biggestloss']['game']) : '-'; ?>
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
		    echo $e($g->gamedate) . ' ' . JSHelper::displayGameTime($g->gametime) . ' '
		        . ($g->ishome ? 'vs ' : '@ ') . $e($g->opponentname);
		    if (!empty($g->location)) {
		        echo '<br/><span class="game-location">' . $e($g->location) . '</span>';
		    }
		} else { echo '-'; } ?>
	</div>
</div>
