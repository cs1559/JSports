<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 *
 * Shared layout: the Team Statistics (splits) table for a team in one program
 * (Team Summary and Team Profile).
 *
 * $displayData:
 *   summary  array  TeamSummaryStatistics::getSummary()
 */
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;

$s = $displayData['summary'];

$splits = [
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_OVERALL'   => $s['overall'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_LEAGUE'    => $s['league'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_NONLEAGUE' => $s['nonleague'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_HOME'      => $s['home'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_AWAY'      => $s['away'],
    'COM_JSPORTS_TEAMSUMMARY_SPLIT_ONERUN'    => $s['onerun'],
];

$pct = static function (float $v) : string {
    $str = number_format($v, 3);
    return $v < 1 ? ltrim($str, '0') : $str;
};
?>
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
		<?php foreach ($splits as $label => $rec) {
		    $d = (int) $rec['diff']; ?>
			<tr>
				<th scope="row"><?php echo Text::_($label); ?></th>
				<td><?php echo $rec['gp']; ?></td>
				<td><?php echo $rec['w']; ?></td>
				<td><?php echo $rec['l']; ?></td>
				<td><?php echo $rec['t']; ?></td>
				<td><?php echo $rec['gp'] ? $pct((float) $rec['winpct']) : '-'; ?></td>
				<td><?php echo $rec['rs']; ?></td>
				<td><?php echo $rec['ra']; ?></td>
				<td class="<?php echo $d > 0 ? 'ts-pos' : ($d < 0 ? 'ts-neg' : ''); ?>"><?php echo $d > 0 ? '+' . $d : $d; ?></td>
				<td><?php echo $rec['gp'] ? number_format($rec['rspg'], 1) : '-'; ?></td>
				<td><?php echo $rec['gp'] ? number_format($rec['rapg'], 1) : '-'; ?></td>
			</tr>
		<?php } ?>
		</tbody>
	</table>
</div>
