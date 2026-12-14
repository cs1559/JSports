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
use FP4P\Component\JSports\Site\Services\TeamService;
use FP4P\Component\JSports\Site\Services\ProgramsService;
use FP4P\Component\JSports\Site\Services\GameService;
use FP4P\Component\JSports\Site\Services\StandingsService;
use FP4P\Component\JSports\Site\Services\DivisionService;
use FP4P\Component\JSports\Site\Objects\stats\TeamSummaryStatistics;
use FP4P\Component\JSports\Administrator\Table\TeamsTable;
use FP4P\Component\JSports\Administrator\Table\ProgramsTable;

/**
 * TeamsummaryModel - read-only model that provides statistical data for a team within a given program.
 *
 * Request variables:
 *   teamid     (int) required
 *   programid  (int) required
 *
 * Example:  index.php?option=com_jsports&view=teamsummary&teamid=1011&programid=35
 */
class TeamsummaryModel extends BaseDatabaseModel
{
    /** @var TeamsTable|null */
    protected $team;

    /** @var ProgramsTable|null */
    protected $program;

    /** @var int|null */
    protected $divisionid;

    /** @var object|null */
    protected $division;

    /** @var array<int, object> */
    protected $games = [];

    /** @var array<string, mixed> */
    protected $summary = [];

    /** @var array<int, array<string, mixed>> */
    protected $standings = [];

    /** @var array<string, mixed>|null  The team's row from the standings */
    protected $standingsrow;

    /** @var int|null  1-based position within the division */
    protected $position;

    /** @var bool */
    protected $loaded = false;

    /**
     * Auto-populate the model state from the request.
     */
    protected function populateState()
    {
        $input = Factory::getApplication()->getInput();
        $this->setState('teamsummary.teamid', $input->getInt('teamid', 0));
        $this->setState('teamsummary.programid', $input->getInt('programid', 0));
    }

    public function getTeamid() : int
    {
        return (int) $this->getState('teamsummary.teamid');
    }

    public function getProgramid() : int
    {
        return (int) $this->getState('teamsummary.programid');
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

        $teamid    = $this->getTeamid();
        $programid = $this->getProgramid();

        if ($teamid < 1 || $programid < 1) {
            return;
        }

        $this->team    = TeamService::getItem($teamid);
        $this->program = ProgramsService::getItem($programid);

        // Both services return null when the row does not exist.
        if ($this->team === null || $this->program === null) {
            return;
        }

        // If the team was not mapped into the program there is nothing to summarize.
        $this->divisionid = TeamService::getTeamDivisionId($teamid, $programid);
        if ($this->divisionid === null) {
            return;
        }

        $this->division = DivisionService::getItem($this->divisionid);

        // Games + statistics
        $stats         = new TeamSummaryStatistics($teamid, GameService::getTeamSchedule($teamid, $programid));
        $this->games   = $stats->getGames();
        $this->summary = $stats->getSummary();

        // Division standings (completed programs are stored in the past standings table)
        $past = ($this->program->status === 'C');
        $this->standings = StandingsService::getProgramStandings($programid, $past, $this->divisionid);

        foreach ($this->standings as $idx => $row) {
            if ((int) $row['teamid'] === $teamid) {
                $this->standingsrow = $row;
                $this->position     = $idx + 1;
                break;
            }
        }
    }

    public function getTeam() : ?TeamsTable
    {
        $this->load();
        return $this->team;
    }

    public function getProgram() : ?ProgramsTable
    {
        $this->load();
        return $this->program;
    }

    public function getDivisionid() : ?int
    {
        $this->load();
        return $this->divisionid;
    }

    public function getDivision()
    {
        $this->load();
        return $this->division;
    }

    /**
     * @return array<int, object>
     */
    public function getGames() : array
    {
        $this->load();
        return $this->games;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummary() : array
    {
        $this->load();
        return $this->summary;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStandings() : array
    {
        $this->load();
        return $this->standings;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getStandingsrow() : ?array
    {
        $this->load();
        return $this->standingsrow;
    }

    public function getPosition() : ?int
    {
        $this->load();
        return $this->position;
    }
}
