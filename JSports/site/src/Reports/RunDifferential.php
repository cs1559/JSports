<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Reports;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use FP4P\Component\JSports\Site\Helpers\MarginSettings;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Average Margin of Victory by Division.
 *
 * (Class and report key are still "RunDifferential" / "rundifferential" so existing
 * links keep working.)
 *
 * Uses completed league games only (leaguegame = 1), grouped by the game's division. Ties count
 * toward the game count but not the margin figures, since there is no winner. Forfeits
 * can't be identified reliably, so they are not excluded or flagged.
 *
 * Columns per division:
 *   games, ties, decided games,
 *   average margin, median margin, capped average (each margin limited to MARGIN_CAP),
 *   % one-run games and % blowouts (margin >= the "blowout" component option), both out of
 *   decided games.
 */
class RunDifferential extends AbstractReport
{
    /** Largest margin counted for one game in the capped average. */
    public const MARGIN_CAP = 10;

    /** Default blowout margin, used when the "blowout" component option is blank or invalid
     *  (see MarginSettings). A win by at least this many runs counts as a blowout. */
    public const BLOWOUT_MARGIN = 10;

    private $programid;

    public function __construct()
    {
        $this->setName("Margin of Victory By Division");
        $this->setLayout("reports.rundifferential");
    }

    public function getData(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('g.divisionid'),
                $db->quoteName('d.name'),
                $db->quoteName('g.hometeamscore'),
                $db->quoteName('g.awayteamscore'),
            ])
            ->from($db->quoteName('#__jsports_games', 'g'))
            ->innerJoin($db->quoteName('#__jsports_divisions', 'd') . ' ON ' . $db->quoteName('g.divisionid') . ' = ' . $db->quoteName('d.id'))
            ->where($db->quoteName('g.programid') . ' = :programid')
            ->where($db->quoteName('g.gamestatus') . " = 'C'")
            ->where($db->quoteName('g.leaguegame') . ' = 1')
            ->bind(':programid', $this->programid, ParameterType::INTEGER)
            ->order([$db->quoteName('d.ordering') . ' ASC', $db->quoteName('g.divisionid')]);

        $db->setQuery($query);

        return self::summarize($db->loadAssocList());
    }

    /**
     * Pure calculation (no database access) so it can be unit tested.
     *
     * @param array $games  rows: divisionid, name, hometeamscore, awayteamscore,
     *                      already in display order
     * @param int|null $blowout  blowout margin; null reads the "blowout" component option
     * @return array        one object per division
     */
    public static function summarize(array $games, ?int $blowout = null): array
    {
        // null = the "blowout" component option (tests pass a value to avoid reading config)
        $blowout ??= MarginSettings::blowout();

        $divs = [];
        foreach ($games as $g) {
            $id = (int) $g['divisionid'];
            $divs[$id] ??= ['name' => $g['name'], 'games' => 0, 'margins' => []];
            $divs[$id]['games']++;

            $m = abs((int) $g['hometeamscore'] - (int) $g['awayteamscore']);
            if ($m > 0) {
                $divs[$id]['margins'][] = $m;
            }
        }

        $rows = [];
        foreach ($divs as $id => $d) {
            $m = $d['margins'];
            $n = count($m);

            $rows[] = (object) [
                'divisionid'     => $id,
                'name'           => $d['name'],
                'gamecount'      => $d['games'],
                'ties'           => $d['games'] - $n,
                'decided'        => $n,
                'avg_margin'     => $n ? round(array_sum($m) / $n, 2) : null,
                'median_margin'  => $n ? self::median($m) : null,
                'capped_avg'     => $n ? round(array_sum(array_map(fn($x) => min($x, self::MARGIN_CAP), $m)) / $n, 2) : null,
                'pct_one_run'    => $n ? round(100 * count(array_filter($m, fn($x) => $x === 1)) / $n, 1) : null,
                'pct_blowout'    => $n ? round(100 * count(array_filter($m, fn($x) => $x >= $blowout)) / $n, 1) : null,
            ];
        }

        return $rows;
    }

    private static function median(array $values): float
    {
        sort($values);
        $n = count($values);
        $mid = intdiv($n, 2);

        return $n % 2 ? (float) $values[$mid] : ($values[$mid - 1] + $values[$mid]) / 2;
    }

    public function setContext(array $context): void
    {
        $this->filters   = $context['filters'];
        $this->programid = isset($this->filters['programid']) ? (int) $this->filters['programid'] : 0;
        $this->format    = isset($context['format']) ? $context['format'] : 'html';
    }
}
