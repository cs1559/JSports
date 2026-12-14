<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Objects\stats;

defined('_JEXEC') or die;

/**
 * TeamSummaryStatistics computes a team's statistical summary for a single program from the
 * list of games returned by GameService::getTeamSchedule().
 *
 * This class is intentionally free of database/Joomla calls so that it can be unit tested with
 * plain stdClass game rows.  Only games with a status of 'C' (Complete) are counted toward the
 * record/run totals.
 *
 * Each game row is "decorated" with a few team-perspective properties that the template can use:
 *   ->ishome        bool    true if the team was the home team
 *   ->opponentname  string  the opponent's name
 *   ->teamscore     int     the team's score
 *   ->oppscore      int     the opponent's score
 *   ->result        string  W, L, T or '-' (not complete)
 */
class TeamSummaryStatistics
{
    /** @var int */
    protected $teamid;

    /** @var array<int, object> */
    protected $games;

    /**
     * @param int                $teamid
     * @param array<int, object> $games   Rows from #__jsports_games ordered by gamedate, gametime
     */
    public function __construct(int $teamid, array $games)
    {
        $this->teamid = $teamid;
        $this->games  = $games;
    }

    /**
     * Returns the game list decorated with team-perspective properties.
     *
     * @return array<int, object>
     */
    public function getGames() : array
    {
        foreach ($this->games as $game) {
            $this->decorate($game);
        }
        return $this->games;
    }

    /**
     * Builds the statistical summary.
     *
     * @param string|null $today  Y-m-d date used to determine the next game (defaults to today).
     * @return array<string, mixed>
     */
    public function getSummary(?string $today = null) : array
    {
        $today = $today ?? date('Y-m-d');

        $stats = [
            'overall'      => $this->emptyRecord(),
            'league'       => $this->emptyRecord(),
            'nonleague'    => $this->emptyRecord(),
            'home'         => $this->emptyRecord(),
            'away'         => $this->emptyRecord(),
            'onerun'       => $this->emptyRecord(),
            'shutoutsfor'      => 0,
            'shutoutsagainst'  => 0,
            'biggestwin'   => null,
            'biggestloss'  => null,
            'streak'       => '-',
            'lastfive'     => [],
            'scheduled'    => 0,
            'rainedout'    => 0,
            'cancelled'    => 0,
            'totalgames'   => count($this->games),
            'nextgame'     => null,
        ];

        $results = [];   // chronological list of W/L/T for completed games

        foreach ($this->getGames() as $game) {

            switch ($game->gamestatus) {
                case 'S':
                    $stats['scheduled']++;
                    if ($stats['nextgame'] === null && !empty($game->gamedate) && $game->gamedate >= $today) {
                        $stats['nextgame'] = $game;
                    }
                    continue 2;
                case 'R':
                    $stats['rainedout']++;
                    continue 2;
                case 'X':
                    $stats['cancelled']++;
                    continue 2;
                case 'C':
                    break;
                default:
                    continue 2;
            }

            $result = $game->result;
            $results[] = $result;
            $margin = $game->teamscore - $game->oppscore;

            $this->addToRecord($stats['overall'], $game);
            $this->addToRecord($stats[$game->leaguegame ? 'league' : 'nonleague'], $game);
            $this->addToRecord($stats[$game->ishome ? 'home' : 'away'], $game);
            if (abs($margin) === 1) {
                $this->addToRecord($stats['onerun'], $game);
            }

            if ($game->oppscore === 0) {
                $stats['shutoutsfor']++;
            }
            if ($game->teamscore === 0) {
                $stats['shutoutsagainst']++;
            }

            if ($margin > 0 && ($stats['biggestwin'] === null || $margin > $stats['biggestwin']['margin'])) {
                $stats['biggestwin'] = ['margin' => $margin, 'game' => $game];
            }
            if ($margin < 0 && ($stats['biggestloss'] === null || -$margin > $stats['biggestloss']['margin'])) {
                $stats['biggestloss'] = ['margin' => -$margin, 'game' => $game];
            }
        }

        // Derived values
        foreach (['overall', 'league', 'nonleague', 'home', 'away', 'onerun'] as $key) {
            $this->finalizeRecord($stats[$key]);
        }

        $stats['lastfive'] = array_slice($results, -5);
        $stats['streak']   = $this->computeStreak($results);

        return $stats;
    }

    /**
     * Adds team-perspective properties to a game row.
     */
    protected function decorate(object $game) : void
    {
        if (isset($game->ishome)) {
            return;   // already decorated
        }

        $home = (int) ($game->hometeamid ?? 0);
        $away = (int) ($game->awayteamid ?? 0);

        if ($home === $this->teamid) {
            $ishome = true;
        } elseif ($away === $this->teamid) {
            $ishome = false;
        } else {
            // Fallback for games where the home/away ids were not populated (e.g. non-league games).
            $ishome = ((int) $game->teamid === $this->teamid)
                ? (bool) $game->homeindicator
                : !((bool) $game->homeindicator);
        }

        $game->ishome       = $ishome;
        $game->opponentname = $ishome ? (string) $game->awayteamname : (string) $game->hometeamname;
        $game->teamscore    = (int) ($ishome ? $game->hometeamscore : $game->awayteamscore);
        $game->oppscore     = (int) ($ishome ? $game->awayteamscore : $game->hometeamscore);

        if ($game->gamestatus === 'C') {
            if ($game->teamscore > $game->oppscore) {
                $game->result = 'W';
            } elseif ($game->teamscore < $game->oppscore) {
                $game->result = 'L';
            } else {
                $game->result = 'T';
            }
        } else {
            $game->result = '-';
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function emptyRecord() : array
    {
        return ['gp' => 0, 'w' => 0, 'l' => 0, 't' => 0, 'rs' => 0, 'ra' => 0];
    }

    /**
     * @param array<string, mixed> $record
     */
    protected function addToRecord(array &$record, object $game) : void
    {
        $record['gp']++;
        $record['rs'] += $game->teamscore;
        $record['ra'] += $game->oppscore;
        switch ($game->result) {
            case 'W': $record['w']++; break;
            case 'L': $record['l']++; break;
            case 'T': $record['t']++; break;
        }
    }

    /**
     * Adds win percentage, run differential and per-game averages.  Ties count as half a win.
     *
     * @param array<string, mixed> $record
     */
    protected function finalizeRecord(array &$record) : void
    {
        $gp = $record['gp'];
        $record['diff']   = $record['rs'] - $record['ra'];
        $record['winpct'] = $gp > 0 ? ($record['w'] + 0.5 * $record['t']) / $gp : 0.0;
        $record['rspg']   = $gp > 0 ? $record['rs'] / $gp : 0.0;
        $record['rapg']   = $gp > 0 ? $record['ra'] / $gp : 0.0;
    }

    /**
     * Returns the current streak, e.g. "W3", "L1" or "-" if no games have been completed.
     *
     * @param array<int, string> $results
     */
    protected function computeStreak(array $results) : string
    {
        if (empty($results)) {
            return '-';
        }
        $last  = end($results);
        $count = 0;
        for ($i = count($results) - 1; $i >= 0 && $results[$i] === $last; $i--) {
            $count++;
        }
        return $last . $count;
    }
}
