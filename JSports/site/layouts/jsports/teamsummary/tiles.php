<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Shared layout: summary tiles for a team in one program (Team Summary and Team Profile).
 *
 * $displayData:
 *   summary    array     TeamSummaryStatistics::getSummary()
 *   position   int|null  1-based place in the division standings (null = not available)
 *   teamcount  int       number of teams in the division standings
 *   showrank   bool      false hides the place (standings not published)
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;

$s        = $displayData['summary'];
$overall  = $s['overall'];
$position = $displayData['showrank'] ? ($displayData['position'] ?? null) : null;

$pct = static function (float $v) : string {
    $str = number_format($v, 3);
    return $v < 1 ? ltrim($str, '0') : $str;
};
$ordinal = static function (int $n) : string {
    $suffix = 'th';
    if (!in_array($n % 100, [11, 12, 13], true)) {
        $suffix = [1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th';
    }
    return $n . $suffix;
};
$diff = (int) $overall['diff'];
?>
<div class="teamsummary-tiles">
	<div class="ts-tile">
		<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RECORD'); ?></div>
		<div class="ts-value"><?php echo $overall['w'] . '-' . $overall['l'] . '-' . $overall['t']; ?></div>
		<div class="ts-sub"><?php echo Text::sprintf('COM_JSPORTS_TEAMSUMMARY_GP', $overall['gp']); ?></div>
	</div>
	<div class="ts-tile">
		<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_WINPCT'); ?></div>
		<div class="ts-value"><?php echo $pct((float) $overall['winpct']); ?></div>
	</div>
	<div class="ts-tile">
		<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RUNS'); ?></div>
		<div class="ts-value"><?php echo $overall['rs'] . ' / ' . $overall['ra']; ?></div>
		<div class="ts-sub"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RS_RA'); ?></div>
	</div>
	<div class="ts-tile">
		<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_RUNDIFF'); ?></div>
		<div class="ts-value <?php echo $diff > 0 ? 'ts-pos' : ($diff < 0 ? 'ts-neg' : ''); ?>"><?php echo $diff > 0 ? '+' . $diff : $diff; ?></div>
	</div>
	<div class="ts-tile">
		<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_STREAK'); ?></div>
		<div class="ts-value"><?php echo htmlspecialchars((string) $s['streak'], ENT_QUOTES, 'UTF-8'); ?></div>
	</div>
	<div class="ts-tile">
		<div class="ts-label"><?php echo Text::_('COM_JSPORTS_TEAMSUMMARY_DIVRANK'); ?></div>
		<div class="ts-value"><?php echo $position ? $ordinal((int) $position) : '-'; ?></div>
		<div class="ts-sub">
			<?php echo $position
			    ? Text::sprintf('COM_JSPORTS_TEAMSUMMARY_OF_N', (int) $displayData['teamcount'])
			    : Text::_('COM_JSPORTS_TEAMSUMMARY_NA'); ?>
		</div>
	</div>
</div>
	