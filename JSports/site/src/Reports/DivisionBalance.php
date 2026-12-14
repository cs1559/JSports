<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Reports;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Helpers\DateHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Division Balance report.
 *
 * Rates every team in the selected (upcoming) program using its results from a prior
 * program, then compares the divisions within each age group:
 *
 *   1. Each completed league game in the prior program gives a run margin, capped at
 *      +/- MARGIN_CAP so run-rule blowouts don't dominate.
 *   2. A Simple Rating System (SRS) adjusts each team's average margin for the strength
 *      of the opponents it actually played:  rating = avg margin + avg opponent rating.
 *   3. The rating is shrunk toward league average (0) by games / (games + SHRINK_K), so a
 *      team with only a few games doesn't swing the result.
 *   4. Teams with no prior data are "unrated": they stay where they are and are left
 *      out of the division averages (the report shows how many each division has).
 *   5. For each age group the report compares division averages and the number of
 *      top-quartile teams in each division, and suggests swaps of rated teams that
 *      would narrow the gap.
 *
 * filters:
 *   programid       the program whose divisions are being checked (required)
 *   priorprogramid  the program to take results from (optional; 0 = auto, which picks the
 *                   most recent earlier program in the same league that has completed games)
 */
class DivisionBalance extends AbstractReport
{
    /** Largest run margin counted for one game. */
    public const MARGIN_CAP = 10;

    /** Shrinkage constant: a team with SHRINK_K games keeps half its raw rating. */
    public const SHRINK_K = 4;

    /** Spread (runs per game) between the strongest and weakest division average. */
    public const BALANCED_SPREAD = 0.75;
    public const REVIEW_SPREAD   = 1.50;

    /** Maximum number of swap suggestions per age group. */
    public const MAX_SWAPS = 5;

    private int $programid = 0;
    private int $priorprogramid = 0;

    /** Cached result of analyze(). */
    private ?array $analysis = null;

    public function __construct()
    {
        $this->setName("Division Balance");
        $this->setLayout("reports.divisionbalance");
    }

    public function setContext(array $context): void
    {
        $this->filters        = $context['filters'] ?? [];
        $this->programid      = (int) ($this->filters['programid'] ?? 0);
        $this->priorprogramid = (int) ($this->filters['priorprogramid'] ?? 0);
        $this->format         = $context['format'] ?? 'html';
        $this->analysis       = null;
    }

    /**
     * Flat, one-row-per-team result set (used by the CSV export).
     */
    public function getData(): array
    {
        $analysis = $this->analyze();
        $rows = [];

        foreach ($analysis['agegroups'] as $group) {
            foreach ($group['teams'] as $t) {
                $rows[] = (object) [
                    'agegroup'      => $group['label'],
                    'division'      => $t['divisionname'],
                    'teamid'        => $t['teamid'],
                    'team'          => $t['teamname'],
                    'prior_games'   => $t['games'],
                    'prior_record'  => $t['record'],
                    'prior_rd_pg'   => $t['rdpg'] === null ? '' : round($t['rdpg'], 2),
                    'rating'        => $t['rating'] === null ? '' : round($t['rating'], 2),
                    'tier'          => $t['tier'],
                ];
            }
        }

        return $rows;
    }

    /**
     * HTML output: summary per age group, team detail and suggested swaps.
     */
    public function toHtml(): string
    {
        $analysis = $this->analyze();
        $this->totalrows = 0;
        foreach ($analysis['agegroups'] as $g) {
            $this->totalrows += count($g['teams']);
        }

        $base = JPATH_ADMINISTRATOR . '/components/com_jsports/layouts';
        $body = LayoutHelper::render($this->getLayout(), $analysis, $base);
        $footer = LayoutHelper::render('reports.footer', [
            'totalrows' => $this->totalrows,
            'generated' => DateHelper::nowFormatted(),
            'layout'    => $this->getLayout(),
        ], $base);

        return $body . $footer;
    }

    // ---------------------------------------------------------------------------------
    // Data access
    // ---------------------------------------------------------------------------------

    private function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * Finds the most recent earlier program in the same league that has completed games.
     */
    private function findPriorProgram(int $programid): int
    {
        $db = $this->db();

        $sub = $db->getQuery(true)
            ->select($db->quoteName('leagueid'))
            ->from($db->quoteName('#__jsports_programs'))
            ->where($db->quoteName('id') . ' = :pid1');

        $games = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('g.programid'))
            ->from($db->quoteName('#__jsports_games', 'g'))
            ->where($db->quoteName('g.gamestatus') . " = 'C'");

        $query = $db->getQuery(true)
            ->select($db->quoteName('p.id'))
            ->from($db->quoteName('#__jsports_programs', 'p'))
            ->where($db->quoteName('p.id') . ' < :pid2')
            ->where($db->quoteName('p.registrationonly') . ' = 0')
            ->where($db->quoteName('p.leagueid') . ' = (' . $sub . ')')
            ->where($db->quoteName('p.id') . ' IN (' . $games . ')')
            ->order($db->quoteName('p.id') . ' DESC')
            ->setLimit(1)
            ->bind(':pid1', $programid, ParameterType::INTEGER)
            ->bind(':pid2', $programid, ParameterType::INTEGER);

        $db->setQuery($query);

        return (int) $db->loadResult();
    }

    private function loadProgramName(int $programid): string
    {
        $db = $this->db();
        $query = $db->getQuery(true)
            ->select($db->quoteName('name'))
            ->from($db->quoteName('#__jsports_programs'))
            ->where($db->quoteName('id') . ' = :pid')
            ->bind(':pid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);

        return (string) $db->loadResult();
    }

    /**
     * Current division assignments for the program being checked.
     */
    private function loadAssignments(int $programid): array
    {
        $db = $this->db();
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('m.teamid'),
                $db->quoteName('t.name', 'teamname'),
                $db->quoteName('m.divisionid'),
                $db->quoteName('d.name', 'divisionname'),
                $db->quoteName('d.agegroup'),
                $db->quoteName('d.ordering'),
            ])
            ->from($db->quoteName('#__jsports_map', 'm'))
            ->innerJoin($db->quoteName('#__jsports_teams', 't') . ' ON ' . $db->quoteName('t.id') . ' = ' . $db->quoteName('m.teamid'))
            ->innerJoin($db->quoteName('#__jsports_divisions', 'd') . ' ON ' . $db->quoteName('d.id') . ' = ' . $db->quoteName('m.divisionid'))
            ->where($db->quoteName('m.programid') . ' = :pid')
            ->where($db->quoteName('m.published') . ' = 1')
            ->order([$db->quoteName('d.agegroup'), $db->quoteName('d.ordering'), $db->quoteName('t.name')])
            ->bind(':pid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);

        return $db->loadAssocList();
    }

    /**
     * Completed league games (both teams in the league) from the prior program.
     * Forfeits are excluded because their scores don't reflect how the teams played.
     */
    private function loadPriorGames(int $programid): array
    {
        $db = $this->db();
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('g.hometeamid'),
                $db->quoteName('g.awayteamid'),
                $db->quoteName('g.hometeamscore'),
                $db->quoteName('g.awayteamscore'),
            ])
            ->from($db->quoteName('#__jsports_games', 'g'))
            ->where($db->quoteName('g.programid') . ' = :pid')
            ->where($db->quoteName('g.gamestatus') . " = 'C'")
            ->where($db->quoteName('g.leaguegame') . ' = 1')
            ->where($db->quoteName('g.hometeamid') . ' > 0')
            ->where($db->quoteName('g.awayteamid') . ' > 0')
            ->where('(' . $db->quoteName('g.forfeit') . ' IS NULL OR ' . $db->quoteName('g.forfeit') . " IN ('', 'N'))")
            ->bind(':pid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);

        return $db->loadAssocList();
    }

    // ---------------------------------------------------------------------------------
    // Analysis
    // ---------------------------------------------------------------------------------

    /**
     * Runs the whole analysis and returns the structure the layout renders.
     */
    public function analyze(): array
    {
        if ($this->analysis !== null) {
            return $this->analysis;
        }

        $prior = $this->priorprogramid ?: $this->findPriorProgram($this->programid);

        $assignments = $this->loadAssignments($this->programid);
        $games       = $prior ? $this->loadPriorGames($prior) : [];

        $this->analysis = self::buildAnalysis($assignments, $games) + [
            'programid'        => $this->programid,
            'programname'      => $this->loadProgramName($this->programid),
            'priorprogramid'   => $prior,
            'priorprogramname' => $prior ? $this->loadProgramName($prior) : '',
            'priorauto'        => $this->priorprogramid === 0,
        ];

        return $this->analysis;
    }

    /**
     * Pure calculation (no database access) so it can be unit tested.
     *
     * @param array $assignments  rows: teamid, teamname, divisionid, divisionname, agegroup, ordering
     * @param array $games        rows: hometeamid, awayteamid, hometeamscore, awayteamscore
     */
    public static function buildAnalysis(array $assignments, array $games): array
    {
        $stats   = self::teamStats($games);
        $ratings = self::srsRatings($games);

        // Attach prior-season numbers to each current team.
        $groups = [];
        foreach ($assignments as $a) {
            $tid = (int) $a['teamid'];
            $s   = $stats[$tid] ?? null;
            $gp  = $s ? $s['games'] : 0;

            $rating = null;
            if ($gp > 0 && isset($ratings[$tid])) {
                $rating = $ratings[$tid] * $gp / ($gp + self::SHRINK_K);
            }

            $ag = ($a['agegroup'] === null || $a['agegroup'] === '') ? 0 : (int) $a['agegroup'];
            $groups[$ag]['teams'][] = [
                'teamid'       => $tid,
                'teamname'     => $a['teamname'],
                'divisionid'   => (int) $a['divisionid'],
                'divisionname' => $a['divisionname'],
                'games'        => $gp,
                'record'       => $s ? sprintf('%d-%d-%d', $s['w'], $s['l'], $s['t']) : '',
                'rdpg'         => $s ? $s['rd'] / $gp : null,
                'rating'       => $rating,
                'tier'         => '',
            ];
            $groups[$ag]['divorder'][(int) $a['divisionid']] = (float) $a['ordering'];
        }

        ksort($groups);

        $out = [];
        foreach ($groups as $ag => $g) {
            $teams = self::assignTiers($g['teams']);
            asort($g['divorder']);
            $divids = array_keys($g['divorder']);

            $out[] = [
                'agegroup'  => $ag,
                'label'     => $ag ? (string) $ag : 'No age group',
                'teams'     => $teams,
                'divisions' => self::divisionSummary($teams, $divids),
                'spread'    => self::spread($teams, $divids),
                'status'    => self::status(self::spread($teams, $divids)),
                'swaps'     => self::suggestSwaps($teams, $divids),
            ];
        }

        return ['agegroups' => $out];
    }

    /** W-L-T, games and capped run differential per team. */
    public static function teamStats(array $games): array
    {
        $s = [];
        foreach ($games as $g) {
            $h  = (int) $g['hometeamid'];
            $a  = (int) $g['awayteamid'];
            $m  = self::cap((int) $g['hometeamscore'] - (int) $g['awayteamscore']);

            foreach ([[$h, $m], [$a, -$m]] as [$tid, $margin]) {
                $s[$tid] ??= ['games' => 0, 'w' => 0, 'l' => 0, 't' => 0, 'rd' => 0];
                $s[$tid]['games']++;
                $s[$tid]['rd'] += $margin;
                if ($margin > 0) {
                    $s[$tid]['w']++;
                } elseif ($margin < 0) {
                    $s[$tid]['l']++;
                } else {
                    $s[$tid]['t']++;
                }
            }
        }

        return $s;
    }

    /**
     * Simple Rating System: rating = avg capped margin + avg rating of opponents.
     * Solved by damped iteration. Teams that never played each other, directly or
     * through common opponents (for example different age groups), form separate
     * groups, and each group is centered on 0.
     */
    public static function srsRatings(array $games, int $iterations = 200): array
    {
        $opps = [];
        $mov  = [];
        foreach ($games as $g) {
            $h = (int) $g['hometeamid'];
            $a = (int) $g['awayteamid'];
            $m = self::cap((int) $g['hometeamscore'] - (int) $g['awayteamscore']);
            $opps[$h][] = $a;
            $opps[$a][] = $h;
            $mov[$h][]  = $m;
            $mov[$a][]  = -$m;
        }

        $avgMov = [];
        foreach ($mov as $tid => $list) {
            $avgMov[$tid] = array_sum($list) / count($list);
        }

        $components = self::components($opps);
        $r = $avgMov;

        for ($i = 0; $i < $iterations; $i++) {
            $next = [];
            foreach ($opps as $tid => $list) {
                $sos = 0.0;
                foreach ($list as $o) {
                    $sos += $r[$o];
                }
                $calc = $avgMov[$tid] + $sos / count($list);
                $next[$tid] = 0.5 * $r[$tid] + 0.5 * $calc;   // damping avoids oscillation
            }
            foreach ($components as $members) {
                $mean = 0.0;
                foreach ($members as $tid) {
                    $mean += $next[$tid];
                }
                $mean /= count($members);
                foreach ($members as $tid) {
                    $next[$tid] -= $mean;
                }
            }
            $r = $next;
        }

        return $r;
    }

    /** Groups of teams connected through games played. */
    private static function components(array $opps): array
    {
        $seen = [];
        $out  = [];
        foreach (array_keys($opps) as $start) {
            if (isset($seen[$start])) {
                continue;
            }
            $stack = [$start];
            $seen[$start] = true;
            $members = [];
            while ($stack) {
                $t = array_pop($stack);
                $members[] = $t;
                foreach ($opps[$t] as $o) {
                    if (!isset($seen[$o])) {
                        $seen[$o] = true;
                        $stack[] = $o;
                    }
                }
            }
            $out[] = $members;
        }

        return $out;
    }

    private static function cap(int $margin): int
    {
        return max(-self::MARGIN_CAP, min(self::MARGIN_CAP, $margin));
    }

    /** Quartile tiers among rated teams in the age group (Top / Upper / Lower / Bottom). */
    private static function assignTiers(array $teams): array
    {
        $rated = array_filter($teams, fn($t) => $t['rating'] !== null);
        uasort($rated, fn($x, $y) => $y['rating'] <=> $x['rating']);
        $n = count($rated);
        $labels = ['Top', 'Upper', 'Lower', 'Bottom'];
        $rank = 0;
        foreach (array_keys($rated) as $idx) {
            $teams[$idx]['tier'] = $labels[min(3, intdiv($rank * 4, max(1, $n)))];
            $rank++;
        }
        foreach ($teams as &$t) {
            if ($t['rating'] === null) {
                $t['tier'] = 'Unrated';
            }
        }
        unset($t);

        // Sort for display: division order, then rating (unrated last).
        $order = [];
        foreach ($teams as $t) {
            $order[$t['divisionid']] ??= count($order);
        }
        usort($teams, function ($x, $y) use ($order) {
            return [$order[$x['divisionid']], $y['rating'] ?? -INF] <=> [$order[$y['divisionid']], $x['rating'] ?? -INF];
        });

        return $teams;
    }

    /** Average rating of the rated teams in each division. */
    private static function divisionMeans(array $teams, array $divids): array
    {
        $sum = array_fill_keys($divids, 0.0);
        $cnt = array_fill_keys($divids, 0);
        foreach ($teams as $t) {
            if ($t['rating'] !== null) {
                $sum[$t['divisionid']] += $t['rating'];
                $cnt[$t['divisionid']]++;
            }
        }
        $means = [];
        foreach ($divids as $d) {
            if ($cnt[$d] > 0) {
                $means[$d] = $sum[$d] / $cnt[$d];
            }
        }

        return $means;
    }

    private static function spread(array $teams, array $divids): ?float
    {
        $means = self::divisionMeans($teams, $divids);

        return count($means) < 2 ? null : max($means) - min($means);
    }

    private static function status(?float $spread): string
    {
        if ($spread === null) {
            return 'n/a';
        }
        if ($spread <= self::BALANCED_SPREAD) {
            return 'Balanced';
        }

        return $spread <= self::REVIEW_SPREAD ? 'Review' : 'Unbalanced';
    }

    private static function divisionSummary(array $teams, array $divids): array
    {
        $means = self::divisionMeans($teams, $divids);
        $rows  = [];
        foreach ($divids as $d) {
            $rows[$d] = [
                'divisionid' => $d, 'name' => '', 'teams' => 0, 'rated' => 0, 'unrated' => 0,
                'top' => 0, 'bottom' => 0, 'avg' => $means[$d] ?? null, 'best' => null, 'worst' => null,
            ];
        }
        foreach ($teams as $t) {
            $r = &$rows[$t['divisionid']];
            $r['name'] = $t['divisionname'];
            $r['teams']++;
            if ($t['rating'] === null) {
                $r['unrated']++;
            } else {
                $r['rated']++;
                $r['best']  = $r['best'] === null ? $t['rating'] : max($r['best'], $t['rating']);
                $r['worst'] = $r['worst'] === null ? $t['rating'] : min($r['worst'], $t['rating']);
                $r['top']    += $t['tier'] === 'Top' ? 1 : 0;
                $r['bottom'] += $t['tier'] === 'Bottom' ? 1 : 0;
            }
            unset($r);
        }

        return array_values($rows);
    }

    /**
     * Greedy pairwise swaps of rated teams between divisions in the same age group.
     * Each step picks the swap that most reduces the variance of the division averages.
     * Swaps keep every division the same size. Unrated teams never move.
     */
    private static function suggestSwaps(array $teams, array $divids): array
    {
        if (count($divids) < 2) {
            return [];
        }

        $objective = function (array $ts) use ($divids): float {
            $means = self::divisionMeans($ts, $divids);
            if (count($means) < 2) {
                return 0.0;
            }
            $avg = array_sum($means) / count($means);
            $v = 0.0;
            foreach ($means as $m) {
                $v += ($m - $avg) ** 2;
            }

            return $v;
        };

        $names = [];
        foreach ($teams as $t) {
            $names[$t['divisionid']] = $t['divisionname'];
        }

        $swaps = [];
        $current = $objective($teams);
        $n = count($teams);

        for ($step = 0; $step < self::MAX_SWAPS; $step++) {
            $best = null;
            for ($i = 0; $i < $n; $i++) {
                if ($teams[$i]['rating'] === null) {
                    continue;
                }
                for ($j = $i + 1; $j < $n; $j++) {
                    if ($teams[$j]['rating'] === null || $teams[$i]['divisionid'] === $teams[$j]['divisionid']) {
                        continue;
                    }
                    $trial = $teams;
                    [$trial[$i]['divisionid'], $trial[$j]['divisionid']] = [$teams[$j]['divisionid'], $teams[$i]['divisionid']];
                    $score = $objective($trial);
                    if ($score < $current - 0.0001 && ($best === null || $score < $best['score'])) {
                        $best = ['i' => $i, 'j' => $j, 'score' => $score, 'teams' => $trial];
                    }
                }
            }
            if ($best === null) {
                break;
            }

            $before = self::spread($teams, $divids);
            $a = $teams[$best['i']];
            $b = $teams[$best['j']];
            $teams = $best['teams'];
            $teams[$best['i']]['divisionname'] = $names[$teams[$best['i']]['divisionid']];
            $teams[$best['j']]['divisionname'] = $names[$teams[$best['j']]['divisionid']];
            $current = $best['score'];

            $swaps[] = [
                'teamA' => $a['teamname'], 'divA' => $a['divisionname'], 'ratingA' => $a['rating'],
                'teamB' => $b['teamname'], 'divB' => $b['divisionname'], 'ratingB' => $b['rating'],
                'spreadBefore' => $before,
                'spreadAfter'  => self::spread($teams, $divids),
            ];
        }

        return $swaps;
    }
}
