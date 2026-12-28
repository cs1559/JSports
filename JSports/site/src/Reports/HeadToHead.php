<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Reports;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Services\GameService;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Head to Head report.
 *
 * Shows one team's record against every other team in its division, broken down by program.
 * The selected program decides who the division opponents are; the results come from completed
 * league games in all programs or only the selected one (see scope).  The data comes from GameService::getHeadToHead(), which is also
 * used by the team profile page, so with scope "all" both show the same numbers.
 *
 * filters:
 *   programid  the program whose division assignments are used (required)
 *   teamid     the team to report on (required)
 *   scope      "all" = games from every program (default); "program" = selected program only
 */
class HeadToHead extends AbstractReport
{
    private int $programid = 0;
    private int $teamid    = 0;
    private bool $programOnly = false;

    public function __construct()
    {
        $this->setName("Head to Head");
        $this->setLayout("reports.headtohead");
    }

    public function setContext(array $context): void
    {
        $this->filters   = $context['filters'] ?? [];
        $this->programid = (int) ($this->filters['programid'] ?? 0);
        $this->teamid    = (int) ($this->filters['teamid'] ?? 0);
        $this->programOnly = ($this->filters['scope'] ?? 'all') === 'program';
        $this->format    = $context['format'] ?? 'html';
    }

    public function getData(): array
    {
        return GameService::getHeadToHead($this->teamid, $this->programid, $this->programOnly);
    }

    /**
     * Adds a note above the report saying which games were counted.
     */
    public function toHtml(): string
    {
        $games = $this->programOnly ? 'the selected program only' : 'all programs';

        return '<p class="text-muted small mb-0">Opponents are the teams in this team\'s division for the '
            . 'selected program. Results are from completed league games in <strong>' . $games . '</strong>.</p>'
            . parent::toHtml();
    }

    /**
     * Teams assigned to a division in the given program, by name (for the filter list).
     *
     * @return object[]  rows with id and name
     */
    public static function getTeams(int $programid, int $divisionid): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        $query = $db->getQuery(true)
        ->select('DISTINCT ' . $db->quoteName('t.id') . ', ' . $db->quoteName('t.name'))
        ->from($db->quoteName('#__jsports_map', 'm'))
        ->innerJoin($db->quoteName('#__jsports_teams', 't') . ' ON ' . $db->quoteName('t.id') . ' = ' . $db->quoteName('m.teamid'))
        ->where($db->quoteName('m.programid') . ' = :programid')
        ->where($db->quoteName('m.divisionid') . ' = :divisionid')
        ->where($db->quoteName('m.published') . ' = 1')
        ->order($db->quoteName('t.name') . ' ASC')
        ->bind(':programid', $programid, ParameterType::INTEGER)
        ->bind(':divisionid', $divisionid, ParameterType::INTEGER);

        $db->setQuery($query);

        return $db->loadObjectList();
    }
}
