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
 * Year-over-Year Change by Age Group report.
 *
 * Compares team participation in the selected program with an earlier program, by age group.
 * Participation comes from #__jsports_map: only PUBLISHED map rows count, because only those
 * represent a team that actually played in the program. The age group comes from the
 * division the team was mapped to.
 *
 * For each age group:
 *   prior / current teams, change and % change, number of divisions in each year,
 *   returning      - in this age group both years
 *   moved in       - in the prior program, but in a different age group
 *   new            - not in the prior program at all
 *   moved out      - in this age group last year, in a different age group this year
 *   lost           - in this age group last year, not in the current program at all
 *   retention %    - share of last year's teams in this age group that came back (any age group)
 *
 * filters:
 *   programid       the current program (required)
 *   priorprogramid  the program to compare with (optional; 0 = auto, which picks the most
 *                   recent earlier program in the same league that has published map rows)
 */
class YearOverYear extends AbstractReport
{
    private int $programid = 0;
    private int $priorprogramid = 0;

    /** Cached result of analyze(). */
    private ?array $analysis = null;

    public function __construct()
    {
        $this->setName("Year Over Year By Age Group");
        $this->setLayout("reports.yearoveryear");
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
     * One row per age group plus a total row (used by the CSV export).
     */
    public function getData(): array
    {
        $analysis = $this->analyze();
        $rows = [];

        foreach (array_merge($analysis['agegroups'], [$analysis['total']]) as $g) {
            $rows[] = (object) [
                'agegroup'          => $g['label'],
                'prior_teams'       => $g['prior'],
                'current_teams'     => $g['current'],
                'change'            => $g['change'],
                'pct_change'        => $g['pctchange'] === null ? '' : round($g['pctchange'], 1),
                'prior_divisions'   => $g['priordivs'],
                'current_divisions' => $g['currentdivs'],
                'returning'         => $g['returning'],
                'moved_in'          => $g['movedin'],
                'new_teams'         => $g['new'],
                'moved_out'         => $g['movedout'],
                'lost_teams'        => $g['lost'],
                'retention_pct'     => $g['retention'] === null ? '' : round($g['retention'], 1),
            ];
        }

        return $rows;
    }

    public function toHtml(): string
    {
        $analysis = $this->analyze();
        $this->totalrows = count($analysis['agegroups']);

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

    private static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    /**
     * Most recent earlier program in the same league that has published map rows.
     * Also used by the Program Summary view.
     */
    public static function findPriorProgram(int $programid): int
    {
        $db = self::db();

        $league = $db->getQuery(true)
            ->select($db->quoteName('leagueid'))
            ->from($db->quoteName('#__jsports_programs'))
            ->where($db->quoteName('id') . ' = :pid1');

        $mapped = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('m.programid'))
            ->from($db->quoteName('#__jsports_map', 'm'))
            ->where($db->quoteName('m.published') . ' = 1');

        $query = $db->getQuery(true)
            ->select($db->quoteName('p.id'))
            ->from($db->quoteName('#__jsports_programs', 'p'))
            ->where($db->quoteName('p.id') . ' < :pid2')
            ->where('COALESCE(' . $db->quoteName('p.registrationonly') . ', 0) = 0')
            ->where($db->quoteName('p.leagueid') . ' = (' . $league . ')')
            ->where($db->quoteName('p.id') . ' IN (' . $mapped . ')')
            ->order($db->quoteName('p.id') . ' DESC')
            ->setLimit(1)
            ->bind(':pid1', $programid, ParameterType::INTEGER)
            ->bind(':pid2', $programid, ParameterType::INTEGER);

        $db->setQuery($query);

        return (int) $db->loadResult();
    }

    private function loadProgramName(int $programid): string
    {
        $db = self::db();
        $query = $db->getQuery(true)
            ->select($db->quoteName('name'))
            ->from($db->quoteName('#__jsports_programs'))
            ->where($db->quoteName('id') . ' = :pid')
            ->bind(':pid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);

        return (string) $db->loadResult();
    }

    /**
     * Teams that participated in a program: published map rows only.
     * Also used by the Program Summary view.
     */
    public static function loadParticipants(int $programid): array
    {
        $db = self::db();
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('m.teamid'),
                $db->quoteName('t.name', 'teamname'),
                $db->quoteName('m.divisionid'),
                $db->quoteName('d.agegroup'),
            ])
            ->from($db->quoteName('#__jsports_map', 'm'))
            ->innerJoin($db->quoteName('#__jsports_teams', 't') . ' ON ' . $db->quoteName('t.id') . ' = ' . $db->quoteName('m.teamid'))
            ->innerJoin($db->quoteName('#__jsports_divisions', 'd') . ' ON ' . $db->quoteName('d.id') . ' = ' . $db->quoteName('m.divisionid'))
            ->where($db->quoteName('m.programid') . ' = :pid')
            ->where($db->quoteName('m.published') . ' = 1')
            ->order([$db->quoteName('d.agegroup'), $db->quoteName('t.name')])
            ->bind(':pid', $programid, ParameterType::INTEGER);
        $db->setQuery($query);

        return $db->loadAssocList();
    }

    // ---------------------------------------------------------------------------------
    // Analysis
    // ---------------------------------------------------------------------------------

    public function analyze(): array
    {
        if ($this->analysis !== null) {
            return $this->analysis;
        }

        $prior = $this->priorprogramid ?: self::findPriorProgram($this->programid);

        $current = self::loadParticipants($this->programid);
        $before  = $prior ? self::loadParticipants($prior) : [];

        $this->analysis = self::buildAnalysis($before, $current) + [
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
     * @param array $prior    rows: teamid, teamname, divisionid, agegroup (published map rows)
     * @param array $current  same shape, for the current program
     */
    public static function buildAnalysis(array $prior, array $current): array
    {
        $p = self::index($prior);
        $c = self::index($current);

        $ages = array_unique(array_merge(
            array_column($p, 'agegroup'),
            array_column($c, 'agegroup')
        ));
        sort($ages);

        $groups = [];
        foreach ($ages as $ag) {
            $g = self::emptyGroup($ag);

            foreach ($c as $tid => $t) {
                if ($t['agegroup'] !== $ag) {
                    continue;
                }
                $g['current']++;
                $g['currentdivids'][$t['divisionid']] = true;
                if (!isset($p[$tid])) {
                    $g['new']++;
                    $g['newteams'][] = $t['teamname'];
                } elseif ($p[$tid]['agegroup'] === $ag) {
                    $g['returning']++;
                } else {
                    $g['movedin']++;
                    $g['movedinteams'][] = $t['teamname'] . ' (from ' . self::label($p[$tid]['agegroup']) . ')';
                }
            }

            foreach ($p as $tid => $t) {
                if ($t['agegroup'] !== $ag) {
                    continue;
                }
                $g['prior']++;
                $g['priordivids'][$t['divisionid']] = true;
                if (!isset($c[$tid])) {
                    $g['lost']++;
                    $g['lostteams'][] = $t['teamname'];
                } elseif ($c[$tid]['agegroup'] !== $ag) {
                    $g['movedout']++;
                }
            }

            $groups[] = self::finish($g);
        }

        // Program-level total: moves between age groups are not gains or losses here.
        $t = self::emptyGroup(null);
        $t['label']   = 'All age groups';
        $t['prior']   = count($p);
        $t['current'] = count($c);
        foreach ($groups as $g) {
            $t['priordivs']   += $g['priordivs'];
            $t['currentdivs'] += $g['currentdivs'];
            $t['returning']   += $g['returning'] + $g['movedin'];
            $t['new']         += $g['new'];
            $t['lost']        += $g['lost'];
        }
        $total = self::finish($t, false);

        return ['agegroups' => $groups, 'total' => $total];
    }

    /** One entry per team (a team mapped twice in a program keeps its first row). */
    private static function index(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $tid = (int) $r['teamid'];
            if (isset($out[$tid])) {
                continue;
            }
            $ag = ($r['agegroup'] === null || $r['agegroup'] === '') ? 0 : (int) $r['agegroup'];
            $out[$tid] = [
                'teamname'   => (string) $r['teamname'],
                'divisionid' => (int) $r['divisionid'],
                'agegroup'   => $ag,
            ];
        }

        return $out;
    }

    private static function label(?int $ag): string
    {
        return $ag ? (string) $ag : 'No age group';
    }

    private static function emptyGroup(?int $ag): array
    {
        return [
            'agegroup' => $ag, 'label' => self::label($ag),
            'prior' => 0, 'current' => 0,
            'priordivs' => 0, 'currentdivs' => 0, 'priordivids' => [], 'currentdivids' => [],
            'returning' => 0, 'movedin' => 0, 'new' => 0, 'movedout' => 0, 'lost' => 0,
            'newteams' => [], 'movedinteams' => [], 'lostteams' => [],
        ];
    }

    private static function finish(array $g, bool $countDivs = true): array
    {
        if ($countDivs) {
            $g['priordivs']   = count($g['priordivids']);
            $g['currentdivs'] = count($g['currentdivids']);
        }
        unset($g['priordivids'], $g['currentdivids']);

        $g['change']    = $g['current'] - $g['prior'];
        $g['pctchange'] = $g['prior'] > 0 ? 100 * $g['change'] / $g['prior'] : null;
        // Retention: last year's teams in this age group that are back in any age group.
        $g['retention'] = $g['prior'] > 0 ? 100 * ($g['prior'] - $g['lost']) / $g['prior'] : null;

        return $g;
    }
}
