<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use FP4P\Component\JSports\Site\Services\ProgramsService;
use FP4P\Component\JSports\Site\Services\StandingsService;
use FP4P\Component\JSports\Site\Services\TeamService;
use FP4P\Component\JSports\Site\Objects\stats\ProgramSummaryStatistics;
use FP4P\Component\JSports\Site\Helpers\MarginSettings;
use FP4P\Component\JSports\Administrator\Table\ProgramsTable;

/**
 * ProgramsummaryModel - read-only model that provides league-level statistics for a program.
 *
 * Request variables:
 *   programid  (int) optional; 0 = most recent program
 *
 * Example:  index.php?option=com_jsports&view=programsummary&programid=35
 */
class ProgramsummaryModel extends BaseDatabaseModel
{
    /** @var ProgramsTable|null */
    protected $program;

    /** @var array<string, mixed> */
    protected $schedule = [];

    /** @var object|null */
    protected $margins;

    /** @var array<int, object> */
    protected $divisionmargins = [];

    /** @var array<string, mixed> */
    protected $highlights = [];

    /** @var array<int, array<string, mixed>> divisionid => first standings row */
    protected $leaders = [];

    /** @var int  Players (classification 'P') on participating teams' rosters */
    protected $players = 0;

    /** @var bool */
    protected $loaded = false;

    protected function populateState()
    {
        $input = Factory::getApplication()->getInput();
        $this->setState('programsummary.programid', $input->getInt('programid', 0));
    }

    public function getProgramid() : int
    {
        $id = (int) $this->getState('programsummary.programid');
        if ($id < 1) {
            $recent = ProgramsService::getMostRecentProgram();
            $id = (int) ($recent['id'] ?? 0);
            $this->setState('programsummary.programid', $id);
        }
        return $id;
    }

    /**
     * Loads all data for the view.  Safe to call more than once.
     */
    public function load() : void
    {
        if ($this->loaded) {
            return;
        }
        $this->loaded = true;

        $programid = $this->getProgramid();
        if ($programid < 1) {
            return;
        }

        $this->program = ProgramsService::getItem($programid);
        if ($this->program === null) {
            return;
        }

        // Participating teams: published map rows only.
        $teams = [];
        foreach (TeamService::getTeamsByProgram($programid, true) as $row) {
            $teams[(int) $row['teamid']] ??= ['teamname' => $row['teamname'], 'divisionid' => (int) $row['divisionid']];
        }

        $stats = new ProgramSummaryStatistics(
            $this->loadLeagueGames($programid),
            $this->loadDivisions($programid),
            $teams,
            // Today in the site's time zone (Factory::getDate() alone is UTC, which rolls over at
            // 6 PM Central and would count that evening's games as having no score).
            Factory::getDate('now', Factory::getApplication()->get('offset'))->format('Y-m-d', true),
            // Blowout and margin bands from the component options (Options > Reporting)
            MarginSettings::blowout(),
            MarginSettings::bandHigh()
        );

        $this->schedule        = $stats->getSchedule();
        $this->margins         = $stats->getOverallMargins();
        $this->divisionmargins = $stats->getDivisionMargins();
        $this->highlights      = $stats->getHighlights();
        $this->players         = $this->loadPlayerCount($programid, array_keys($teams));

        // Division leaders, only when the program's standings are published.
        if (!empty($this->program->publishstandings)) {
            $past = ($this->program->status === 'C');
            foreach (StandingsService::getProgramStandings($programid, $past) as $row) {
                $this->leaders[(int) $row['divisionid']] ??= $row;
            }
        }
    }

    protected function loadLeagueGames(int $programid) : array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName([
                'g.id', 'g.divisionid', 'g.gamedate', 'g.gamestatus',
                'g.hometeamid', 'g.awayteamid', 'g.hometeamscore', 'g.awayteamscore',
                'g.hometeamname', 'g.awayteamname',
            ]))
            ->from($db->quoteName('#__jsports_games', 'g'))
            ->where($db->quoteName('g.programid') . ' = :pid')
            ->where($db->quoteName('g.leaguegame') . ' = 1')
            ->bind(':pid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);

        return $db->loadAssocList();
    }

    /**
     * Number of players (classification 'P') rostered on the program's participating teams.
     *
     * @param int[] $teamids  published map rows only, so it matches the Teams figure
     */
    protected function loadPlayerCount(int $programid, array $teamids) : int
    {
        if (count($teamids) === 0) {
            return 0;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__jsports_rosters', 'r'))
            ->where($db->quoteName('r.programid') . ' = :pid')
            ->where($db->quoteName('r.classification') . ' = ' . $db->quote('P'))
            ->whereIn($db->quoteName('r.teamid'), array_map('intval', $teamids))
            ->bind(':pid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);

        return (int) $db->loadResult();
    }

    protected function loadDivisions(int $programid) : array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'agegroup', 'ordering']))
            ->from($db->quoteName('#__jsports_divisions'))
            ->where($db->quoteName('programid') . ' = :pid')
            ->bind(':pid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);

        $out = [];
        foreach ($db->loadAssocList() as $d) {
            $out[(int) $d['id']] = $d;
        }
        return $out;
    }

    public function getProgram() : ?ProgramsTable
    {
        $this->load();
        return $this->program;
    }

    public function getSchedule() : array
    {
        $this->load();
        return $this->schedule;
    }

    public function getMargins() : ?object
    {
        $this->load();
        return $this->margins;
    }

    public function getDivisionmargins() : array
    {
        $this->load();
        return $this->divisionmargins;
    }

    public function getHighlights() : array
    {
        $this->load();
        return $this->highlights;
    }

    public function getPlayers() : int
    {
        $this->load();
        return $this->players;
    }

    public function getLeaders() : array
    {
        $this->load();
        return $this->leaders;
    }

    /** Programs for the picker: published, not registration-only, newest first. */
    public function getProgramlist() : array
    {
        return ProgramsService::getPrograms();
    }
}