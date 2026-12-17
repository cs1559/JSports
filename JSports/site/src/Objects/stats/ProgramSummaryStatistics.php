<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Objects\stats;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Reports\RunDifferential;

/**
 * ProgramSummaryStatistics computes the program-level figures shown on the Program Summary view
 * (schedule health and competitiveness by division, season highlights) from the program's
 * LEAGUE games.
 *
 * Like TeamSummaryStatistics, this class makes no database or Joomla calls so it can be unit
 * tested with plain arrays.  Margin figures come from RunDifferential::summarize() so they always
 * match the "Margin of Victory by Division" report.
 *
 * Game statuses: S = Scheduled, C = Complete, R = Rained Out, X = Cancelled.
 */
class ProgramSummaryStatistics
{
    /** A team needs at least this many completed games to be listed as unbeaten. */
    public const UNBEATEN_MIN_GAMES = 3;

    /** Margin bands: games are grouped as won by 1 run, by MARGIN_BAND_LOW to the high end, and by
     *  more than the high end. The low end is fixed; the high end comes from the
     *  "margin_band_high" component option, with MARGIN_BAND_HIGH as the default (see MarginSettings). */
    public const MARGIN_BAND_LOW  = 2;
    public const MARGIN_BAND_HIGH = 6;

    protected int $blowout;
    protected int $bandHigh;

    /** @var array<int, array<string, mixed>> */
    protected array $games;

    /** @var array<int, array<string, mixed>> divisionid => name, agegroup, ordering */
    protected array $divisions;

    /** @var array<int, array<string, mixed>> teamid => teamname, divisionid */
    protected array $teams;

    protected string $today;

    /**
     * @param array  $games      league game rows: id, divisionid, gamedate, gamestatus, hometeamid,
     *                           awayteamid, hometeamscore, awayteamscore, hometeamname, awayteamname
     * @param array  $divisions  divisionid => ['name' => , 'agegroup' => , 'ordering' => ]
     * @param array  $teams      teamid => ['teamname' => , 'divisionid' => ] (published map rows)
     * @param string $today      Y-m-d; games before this date are "due"
     * @param int    $blowout    blowout margin (RunDifferential::summarize)
     * @param int    $bandHigh   high end of the middle margin band (the low end is MARGIN_BAND_LOW)
     *
     * The margin values are passed in (the model reads them through MarginSettings) so this class
     * stays free of Joomla calls.
     */
    public function __construct(array $games, array $divisions, array $teams, string $today,
        int $blowout = RunDifferential::BLOWOUT_MARGIN,
        int $bandHigh = self::MARGIN_BAND_HIGH)
    {
        $this->games     = $games;
        $this->divisions = $divisions;
        $this->teams     = $teams;
        $this->today     = $today;
        $this->blowout   = $blowout;
        $this->bandHigh  = $bandHigh;
    }

    /** Completed games with a home and away team, in date order. */
    protected function completed() : array
    {
        $out = array_values(array_filter($this->games, static fn($g) =>
            $g['gamestatus'] === 'C' && (int) $g['hometeamid'] > 0 && (int) $g['awayteamid'] > 0));

        usort($out, static fn($a, $b) =>
            [(string) $a['gamedate'], (int) $a['id']] <=> [(string) $b['gamedate'], (int) $b['id']]);

        return $out;
    }

    protected function teamName(int $teamid, array $game, string $side) : string
    {
        return $this->teams[$teamid]['teamname'] ?? (string) ($game[$side . 'teamname'] ?? '');
    }

    protected function divisionName(int $teamid) : string
    {
        $div = $this->teams[$teamid]['divisionid'] ?? null;
        return $div !== null ? (string) ($this->divisions[$div]['name'] ?? '') : '';
    }

    // -----------------------------------------------------------------------------------
    // Schedule health
    // -----------------------------------------------------------------------------------

    /**
     * Counts by status for the program and for each division. "Due" games are those dated
     * before today (or already completed); completion % = completed / due, so an in-progress
     * season isn't penalized for games that haven't been played yet.
     */
    public function getSchedule() : array
    {
        $grouped = [];
        foreach ($this->games as $g) {
            $grouped[(int) $g['divisionid']][] = $g;
        }

        $teamsPerDiv = $this->teamsPerDivision();

        // Every division that has teams or league games, in division order.
        $divids = array_unique(array_merge(array_keys($grouped), array_keys($teamsPerDiv)));
        $order  = $this->divisionOrder();
        usort($divids, static fn($a, $b) => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));

        $byDiv = [];
        foreach ($divids as $d) {
            $byDiv[] = [
                'divisionid' => $d,
                'name'       => (string) ($this->divisions[$d]['name'] ?? ''),
                'teams'      => $teamsPerDiv[$d] ?? 0,
            ] + $this->tally($grouped[$d] ?? []);
        }

        return $this->tally($this->games) + [
            'teams'      => count($this->teams),
            'divisions'  => count($teamsPerDiv),
            'bydivision' => $byDiv,
        ];
    }

    /** divisionid => number of participating teams. */
    protected function teamsPerDivision() : array
    {
        $out = [];
        foreach ($this->teams as $t) {
            $d = (int) $t['divisionid'];
            $out[$d] = ($out[$d] ?? 0) + 1;
        }
        return $out;
    }

    protected function tally(array $games) : array
    {
        $t = ['total' => 0, 'completed' => 0, 'rainedout' => 0, 'cancelled' => 0,
              'unreported' => 0, 'upcoming' => 0];

        foreach ($games as $g) {
            $t['total']++;
            switch ($g['gamestatus']) {
                case 'C':
                    $t['completed']++;
                    break;
                case 'R':
                    $t['rainedout']++;
                    break;
                case 'X':
                    $t['cancelled']++;
                    break;
                default:   // 'S' or anything else not yet final
                    if (!empty($g['gamedate']) && (string) $g['gamedate'] < $this->today) {
                        $t['unreported']++;
                    } else {
                        $t['upcoming']++;
                    }
            }
        }

        $due = $t['completed'] + $t['rainedout'] + $t['cancelled'] + $t['unreported'];
        $t['due']        = $due;
        $t['completion'] = $due > 0 ? 100 * $t['completed'] / $due : null;

        return $t;
    }

    // -----------------------------------------------------------------------------------
    // Competitiveness
    // -----------------------------------------------------------------------------------

    /** Margin figures for the whole program (one row, same rules as the report). */
    public function getOverallMargins() : ?object
    {
        $rows = RunDifferential::summarize(array_map(static fn($g) => [
            'divisionid'    => 0,
            'name'          => '',
            'hometeamscore' => $g['hometeamscore'],
            'awayteamscore' => $g['awayteamscore'],
        ], $this->completed()), $this->blowout);

        return $rows[0] ?? null;
    }

    /**
     * Margin figures per division, in division order, with the number of teams in each and the
     * share of decided games in each margin band (pct_band: MARGIN_BAND_LOW to bandHigh runs,
     * pct_over: more than bandHigh). One-run games are pct_one_run from the report.
     */
    public function getDivisionMargins() : array
    {
        $games = [];
        $bands = [];     // divisionid => decided, band, over
        foreach ($this->completed() as $g) {
            $d = (int) $g['divisionid'];

            $margin = abs((int) $g['hometeamscore'] - (int) $g['awayteamscore']);
            $bands[$d] ??= ['decided' => 0, 'band' => 0, 'over' => 0];
            if ($margin > 0) {
                $bands[$d]['decided']++;
                if ($margin > $this->bandHigh) {
                    $bands[$d]['over']++;
                } elseif ($margin >= self::MARGIN_BAND_LOW) {
                    $bands[$d]['band']++;
                }
            }

            $games[] = [
                'divisionid'    => $d,
                'name'          => $this->divisions[$d]['name'] ?? '',
                'hometeamscore' => $g['hometeamscore'],
                'awayteamscore' => $g['awayteamscore'],
            ];
        }

        $order = $this->divisionOrder();
        usort($games, static fn($a, $b) => ($order[$a['divisionid']] ?? PHP_INT_MAX) <=> ($order[$b['divisionid']] ?? PHP_INT_MAX));

        $teamsPerDiv = $this->teamsPerDivision();

        $rows = RunDifferential::summarize($games, $this->blowout);
        foreach ($rows as $r) {
            $r->teams = $teamsPerDiv[$r->divisionid] ?? 0;

            $b = $bands[$r->divisionid] ?? ['decided' => 0, 'band' => 0, 'over' => 0];
            $r->pct_band = $b['decided'] ? round(100 * $b['band'] / $b['decided'], 1) : null;
            $r->pct_over = $b['decided'] ? round(100 * $b['over'] / $b['decided'], 1) : null;
        }

        return $rows;
    }

    /** divisionid => position, by age group, ordering, name. */
    protected function divisionOrder() : array
    {
        $ids = array_keys($this->divisions);
        usort($ids, fn($a, $b) => [
            (int) ($this->divisions[$a]['agegroup'] ?? 0),
            (float) ($this->divisions[$a]['ordering'] ?? 0),
            (string) ($this->divisions[$a]['name'] ?? ''),
        ] <=> [
            (int) ($this->divisions[$b]['agegroup'] ?? 0),
            (float) ($this->divisions[$b]['ordering'] ?? 0),
            (string) ($this->divisions[$b]['name'] ?? ''),
        ]);

        return array_flip($ids);
    }

    // -----------------------------------------------------------------------------------
    // Highlights
    // -----------------------------------------------------------------------------------

    /**
     * highestscoring  game with the most total runs
     * biggestwin      game with the largest margin
     * longeststreak   longest run of consecutive wins (a tie or loss ends it)
     * mostonerun      team with the most one-run wins
     * unbeaten        teams with no losses and at least UNBEATEN_MIN_GAMES completed games
     * marginone       ['count', 'pct'] games won by exactly 1 run
     * marginband      ['count', 'pct'] games won by MARGIN_BAND_LOW to bandHigh runs
     * marginover      ['count', 'pct'] games won by more than bandHigh runs
     *                 (pct is of completed games with a winner; null when there are none)
     *
     * Each entry is null when there is nothing to show. Ties for a record keep the earliest.
     */
    public function getHighlights() : array
    {
        $games = $this->completed();
        $h = ['highestscoring' => null, 'biggestwin' => null, 'longeststreak' => null,
              'mostonerun' => null, 'unbeaten' => []];

        $decided = 0;
        $one     = 0;
        $band    = 0;
        $over    = 0;

        $rec = [];       // teamid => w, l, t, onerun, cur, best
        $bestTotal = -1;
        $bestMargin = 0;

        foreach ($games as $g) {
            $hs = (int) $g['hometeamscore'];
            $as = (int) $g['awayteamscore'];
            $hid = (int) $g['hometeamid'];
            $aid = (int) $g['awayteamid'];

            $desc = [
                'gamedate' => $g['gamedate'],
                'home'     => $this->teamName($hid, $g, 'home'),
                'away'     => $this->teamName($aid, $g, 'away'),
                'homescore' => $hs,
                'awayscore' => $as,
                'division' => $this->divisions[(int) $g['divisionid']]['name'] ?? '',
            ];

            if ($hs + $as > $bestTotal) {
                $bestTotal = $hs + $as;
                $h['highestscoring'] = $desc;
            }
            $margin = abs($hs - $as);
            if ($margin > $bestMargin) {
                $bestMargin = $margin;
                $h['biggestwin'] = $desc;
            }
            if ($margin > 0) {
                $decided++;
                if ($margin === 1) {
                    $one++;
                } elseif ($margin > $this->bandHigh) {
                    $over++;
                } elseif ($margin >= self::MARGIN_BAND_LOW) {
                    $band++;
                }
            }

            foreach ([[$hid, $hs - $as], [$aid, $as - $hs]] as [$tid, $m]) {
                $rec[$tid] ??= ['w' => 0, 'l' => 0, 't' => 0, 'onerun' => 0, 'cur' => 0, 'best' => 0,
                                'name' => $tid === $hid ? $desc['home'] : $desc['away']];
                $r = &$rec[$tid];
                if ($m > 0) {
                    $r['w']++;
                    $r['cur']++;
                    $r['best'] = max($r['best'], $r['cur']);
                    if ($m === 1) {
                        $r['onerun']++;
                    }
                } else {
                    $m < 0 ? $r['l']++ : $r['t']++;
                    $r['cur'] = 0;
                }
                unset($r);
            }
        }

        foreach ($rec as $tid => $r) {
            $who = ['teamid' => $tid, 'teamname' => $r['name'], 'division' => $this->divisionName($tid)];

            if ($r['best'] > 0 && ($h['longeststreak'] === null || $r['best'] > $h['longeststreak']['value'])) {
                $h['longeststreak'] = $who + ['value' => $r['best']];
            }
            if ($r['onerun'] > 0 && ($h['mostonerun'] === null || $r['onerun'] > $h['mostonerun']['value'])) {
                $h['mostonerun'] = $who + ['value' => $r['onerun']];
            }
            $gp = $r['w'] + $r['l'] + $r['t'];
            if ($r['l'] === 0 && $gp >= self::UNBEATEN_MIN_GAMES) {
                $h['unbeaten'][] = $who + ['record' => $r['w'] . '-0' . ($r['t'] ? '-' . $r['t'] : '')];
            }
        }

        $h['marginone']  = ['count' => $one, 'pct' => $decided ? 100 * $one / $decided : null];
        $h['marginband'] = ['count' => $band, 'pct' => $decided ? 100 * $band / $decided : null];
        $h['marginover'] = ['count' => $over, 'pct' => $decided ? 100 * $over / $decided : null];

        usort($h['unbeaten'], static fn($a, $b) => strcmp($a['teamname'], $b['teamname']));

        return $h;
    }
}
