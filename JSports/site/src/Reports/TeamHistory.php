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
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Team History by Age Group report.
 *
 * Lists every team assigned to a division in the selected program, along with each team's
 * record from every program in #__jsports_recordhistory.  The report is scoped to an AGE GROUP
 * (all divisions in that age group) rather than a single division, so an admin can compare
 * the historical strength of the divisions side by side when validating balance.
 *
 * filters:
 *   programid  the program whose division assignments are used (required)
 *   agegroup   age group to report on (optional; 0 = all age groups)
 *
 * Teams with no history still appear (LEFT JOIN); their stat columns are NULL.
 */
class TeamHistory extends AbstractReport
{
    private int $programid = 0;
    private int $agegroup  = 0;
    
    public function __construct()
    {
        $this->setName("Team History by Age Group");
        $this->setLayout("reports.teamhistory");
    }
    
    public function setContext(array $context): void
    {
        $this->filters   = $context['filters'] ?? [];
        $this->programid = (int) ($this->filters['programid'] ?? 0);
        $this->agegroup  = (int) ($this->filters['agegroup'] ?? 0);
        $this->format    = $context['format'] ?? 'html';
    }
    
    public function getData(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        
        $q  = fn(string $col) => $db->quoteName($col);
        $gp = '(' . $q('h.wins') . ' + ' . $q('h.losses') . ' + ' . $q('h.ties') . ')';
        $perGame = fn(string $expr, int $dec, string $alias)
        => 'ROUND(' . $expr . ' / NULLIF(' . $gp . ', 0), ' . $dec . ') AS ' . $q($alias);
        
        $query = $db->getQuery(true)
        ->select([
            $q('c.agegroup'),
            $q('c.name') . ' AS ' . $q('current_division'),
            $q('a.id') . ' AS ' . $q('team_id'),
            $q('a.name') . ' AS ' . $q('team_name'),
            $q('h.programid') . ' AS ' . $q('hist_programid'),
            $q('h.programname') . ' AS ' . $q('hist_program'),
            $q('h.divisionname') . ' AS ' . $q('hist_division'),
            $gp . ' AS ' . $q('gp'),
            $q('h.wins'),
            $q('h.losses'),
            $q('h.ties'),
            $perGame($q('h.wins'), 3, 'win_pct'),
            $q('h.points'),
            $q('h.runsscored'),
            $q('h.runsallowed'),
            '(' . $q('h.runsscored') . ' - ' . $q('h.runsallowed') . ') AS ' . $q('run_diff'),
            $perGame($q('h.runsscored'), 2, 'avg_runs_scored_per_game'),
            $perGame($q('h.runsallowed'), 2, 'avg_runs_allowed_per_game'),
            $perGame('(' . $q('h.runsscored') . ' - ' . $q('h.runsallowed') . ')', 2, 'avg_run_diff_per_game'),
        ])
        ->from($db->quoteName('#__jsports_teams', 'a'))
        ->innerJoin($db->quoteName('#__jsports_map', 'b') . ' ON ' . $q('b.teamid') . ' = ' . $q('a.id'))
        ->innerJoin($db->quoteName('#__jsports_divisions', 'c') . ' ON ' . $q('c.id') . ' = ' . $q('b.divisionid'))
        ->leftJoin($db->quoteName('#__jsports_recordhistory', 'h') . ' ON ' . $q('h.teamid') . ' = ' . $q('a.id'))
        ->where($q('a.published') . ' IN (0, 1)')
        ->where($q('b.published') . ' = 1')
        ->where($q('b.programid') . ' = :programid')
        ->bind(':programid', $this->programid, ParameterType::INTEGER);
        
        if ($this->agegroup > 0) {
            $query->where($q('c.agegroup') . ' = :agegroup')
            ->bind(':agegroup', $this->agegroup, ParameterType::INTEGER);
        }
        
        $query->order([
            $q('c.agegroup') . ' ASC',
            $q('c.ordering') . ' ASC',
            $q('c.name') . ' ASC',
            $q('a.name') . ' ASC',
            $q('h.programid') . ' DESC',
        ]);
        
        $db->setQuery($query);
        
        return $db->loadObjectList();
    }
    
    /**
     * Distinct age groups used by the published divisions of a program (for the filter list).
     *
     * @return int[]
     */
    public static function getAgeGroups(int $programid): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        
        $query = $db->getQuery(true)
        ->select('DISTINCT ' . $db->quoteName('agegroup'))
        ->from($db->quoteName('#__jsports_divisions'))
        ->where($db->quoteName('programid') . ' = :programid')
        ->where($db->quoteName('published') . ' = 1')
        ->where($db->quoteName('agegroup') . ' IS NOT NULL')
        ->where($db->quoteName('agegroup') . ' > 0')
        ->order($db->quoteName('agegroup') . ' ASC')
        ->bind(':programid', $programid, ParameterType::INTEGER);
        
        $db->setQuery($query);
        
        return array_map('intval', $db->loadColumn());
    }
}
