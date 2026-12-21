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
 * Possible Duplicate Players by Age Group report.
 *
 * A second way to find possible duplicates, alongside the soundex-based
 * Duplicateplayers report. League rule: a player may not be on more than one
 * roster within the same age group in a program. Playing in another age group
 * is allowed, but is reported for information.
 *
 * Every pair of players (classification 'P') on DIFFERENT teams in the program
 * is scored on last name and first name separately. A pair is reported only
 * when BOTH names match at some level, which keeps siblings (same last name,
 * different first name) out of the report.
 *
 *   Last name:  2 = identical after normalizing
 *               1 = sounds the same (metaphone, same first letter) or shares
 *                   a part of a hyphenated/two-part name (Garcia / Garcia-Lopez)
 *   First name: 2 = identical, or a known nickname pair (Mike / Michael)
 *               1 = one is a prefix of the other (3+ letters), one typo apart
 *                   with the same first letter, or sounds the same
 *
 *   Score 4 = High, 3 = Medium, 2 = Low.  Pairs below MIN_SCORE are not shown.
 *
 * Normalizing removes case, accents, spaces, hyphens, apostrophes, periods and
 * suffixes (Jr, Sr, II, III, IV), so "O'Brien Jr." equals "OBrien".
 *
 * Metaphone is used instead of SOUNDEX because it separates names SOUNDEX lumps
 * together (Smith / Schmidt are both S530 in SOUNDEX).
 *
 * Teams come from PUBLISHED #__jsports_map rows for the program (teams that
 * actually participated); the age group comes from the mapped division.
 *
 * filters:
 *   programid   the program to check (required)
 */
class DuplicatePlayersByAgeGroup extends AbstractReport
{
    /** Lowest score reported: 3 = Medium and High.  Use 2 to include Low, 4 for High only. */
    public const MIN_SCORE = 3;

    public const TYPE_SAME    = 'same';      // breaks the one-roster-per-age-group rule
    public const TYPE_CROSS   = 'cross';     // allowed, reported for information
    public const TYPE_UNKNOWN = 'unknown';   // a division has no age group

    public const TYPE_LABELS = [
        self::TYPE_SAME    => 'Same age group',
        self::TYPE_CROSS   => 'Different age group',
        self::TYPE_UNKNOWN => 'Age group unknown',
    ];

    private const SUFFIXES = ['JR', 'SR', 'II', 'III', 'IV', 'V'];

    /** Each group lists names treated as the same first name. Extend as needed. */
    private const NICKNAMES = [
        ['MICHAEL', 'MIKE', 'MIKEY', 'MICKEY'],
        ['WILLIAM', 'WILL', 'WILLIE', 'BILL', 'BILLY', 'LIAM'],
        ['ROBERT', 'ROB', 'ROBBIE', 'BOB', 'BOBBY', 'BERT'],
        ['JAMES', 'JIM', 'JIMMY', 'JAMIE'],
        ['JOSEPH', 'JOE', 'JOEY'],
        ['THOMAS', 'TOM', 'TOMMY'],
        ['ANTHONY', 'TONY'],
        ['ALEXANDER', 'ALEX', 'XANDER', 'ZANDER'],
        ['NICHOLAS', 'NICOLAS', 'NICK', 'NICKY', 'NICO'],
        ['MATTHEW', 'MATT', 'MATTY'],
        ['CHRISTOPHER', 'CHRIS', 'TOPHER'],
        ['DANIEL', 'DAN', 'DANNY'],
        ['DAVID', 'DAVE', 'DAVEY'],
        ['BENJAMIN', 'BEN', 'BENNY', 'BENJI'],
        ['SAMUEL', 'SAM', 'SAMMY'],
        ['JACOB', 'JAKE'],
        ['JOSHUA', 'JOSH'],
        ['ZACHARY', 'ZACHERY', 'ZACKARY', 'ZACH', 'ZACK', 'ZAC'],
        ['ANDREW', 'ANDY', 'DREW'],
        ['EDWARD', 'ED', 'EDDIE', 'TED', 'TEDDY'],
        ['CHARLES', 'CHARLIE', 'CHUCK'],
        ['JONATHAN', 'JONATHON', 'JON', 'JOHNNY'],
        ['JOHN', 'JOHNNY', 'JACK'],
        ['STEVEN', 'STEPHEN', 'STEVE', 'STEVIE'],
        ['TIMOTHY', 'TIM', 'TIMMY'],
        ['GREGORY', 'GREG'],
        ['NATHAN', 'NATHANIEL', 'NATE'],
        ['RICHARD', 'RICK', 'RICKY', 'RICH', 'DICK'],
        ['PATRICK', 'PAT'],
        ['MAXWELL', 'MAXIMILIAN', 'MAX'],
        ['CAMERON', 'CAM'],
        ['DOMINIC', 'DOMINICK', 'DOM'],
        ['GABRIEL', 'GABE'],
        ['ISAAC', 'IKE'],
        ['ELIJAH', 'ELI'],
        ['JEFFREY', 'GEOFFREY', 'JEFF', 'GEOFF'],
        ['KENNETH', 'KEN', 'KENNY'],
        ['LAWRENCE', 'LARRY'],
        ['RONALD', 'RON', 'RONNIE'],
        ['DONALD', 'DON', 'DONNIE'],
        ['RAYMOND', 'RAY'],
        ['PETER', 'PETE'],
        ['PHILIP', 'PHILLIP', 'PHIL'],
        ['FREDERICK', 'FRED', 'FREDDIE', 'FREDDY'],
        ['ELIZABETH', 'LIZ', 'BETH', 'ELIZA', 'LIZZIE'],
        ['KATHERINE', 'CATHERINE', 'KATHRYN', 'KATE', 'KATIE', 'CATE', 'KAT'],
        ['ABIGAIL', 'ABBY', 'ABBIE'],
        ['MADISON', 'MADDIE', 'MADDY'],
        ['ALEXANDRA', 'ALEXIS', 'LEXI', 'ALLIE', 'ALEX'],
        ['SAMANTHA', 'SAM', 'SAMMY'],
    ];

    private int $programid = 0;

    /** Cached result of analyze(). */
    private ?array $analysis = null;

    /** @var array<string, int[]>|null name => nickname group indexes */
    private static ?array $nickIndex = null;

    public function __construct()
    {
        $this->setName("Possible Duplicate Players by Age Group");
        $this->setLayout("reports.duplicateplayersbyagegroup");
    }

    public function setContext(array $context): void
    {
        $this->filters   = $context['filters'] ?? [];
        $this->programid = (int) ($this->filters['programid'] ?? 0);
        $this->format    = $context['format'] ?? 'html';
        $this->analysis  = null;
    }

    /**
     * One row per suspected pair (used by the CSV export).
     */
    public function getData(): array
    {
        $rows = [];

        foreach ($this->analyze()['pairs'] as $p) {
            $rows[] = (object) [
                'match_type'      => self::TYPE_LABELS[$p['type']],
                'confidence'      => $p['confidence'],
                'score'           => $p['score'],
                'p1_lastname'     => $p['player1']['lastname'],
                'p1_firstname'    => $p['player1']['firstname'],
                'p1_team'         => $p['player1']['teamname'],
                'p1_division'     => $p['player1']['divisionname'],
                'p1_agegroup'     => $p['player1']['agegrouplabel'],
                'p1_substitute'   => $p['player1']['substitute'] ? 'Y' : 'N',
                'p2_lastname'     => $p['player2']['lastname'],
                'p2_firstname'    => $p['player2']['firstname'],
                'p2_team'         => $p['player2']['teamname'],
                'p2_division'     => $p['player2']['divisionname'],
                'p2_agegroup'     => $p['player2']['agegrouplabel'],
                'p2_substitute'   => $p['player2']['substitute'] ? 'Y' : 'N',
            ];
        }

        return $rows;
    }

    public function toHtml(): string
    {
        $analysis = $this->analyze();
        $this->totalrows = count($analysis['pairs']);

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
     * Players on teams that participated in the program (published map rows).
     */
    public static function loadPlayers(int $programid): array
    {
        $db = self::db();
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('r.id'),
                $db->quoteName('r.teamid'),
                $db->quoteName('r.firstname'),
                $db->quoteName('r.lastname'),
                $db->quoteName('r.substitute'),
                $db->quoteName('t.name', 'teamname'),
                $db->quoteName('d.name', 'divisionname'),
                $db->quoteName('d.agegroup'),
            ])
            ->from($db->quoteName('#__jsports_rosters', 'r'))
            ->innerJoin($db->quoteName('#__jsports_teams', 't') . ' ON ' . $db->quoteName('t.id') . ' = ' . $db->quoteName('r.teamid'))
            ->innerJoin($db->quoteName('#__jsports_map', 'm') . ' ON ' . $db->quoteName('m.teamid') . ' = ' . $db->quoteName('r.teamid')
                . ' AND ' . $db->quoteName('m.programid') . ' = ' . $db->quoteName('r.programid'))
            ->innerJoin($db->quoteName('#__jsports_divisions', 'd') . ' ON ' . $db->quoteName('d.id') . ' = ' . $db->quoteName('m.divisionid'))
            ->where($db->quoteName('r.programid') . ' = :pid')
            ->where($db->quoteName('r.classification') . ' = ' . $db->quote('P'))
            ->where($db->quoteName('m.published') . ' = 1')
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

        $this->analysis = self::buildAnalysis(self::loadPlayers($this->programid)) + [
            'programid'   => $this->programid,
            'programname' => $this->loadProgramName($this->programid),
        ];

        return $this->analysis;
    }

    /**
     * Pure calculation (no database access) so it can be unit tested.
     *
     * @param array $players  rows: id, teamid, firstname, lastname, substitute,
     *                        teamname, divisionname, agegroup
     */
    public static function buildAnalysis(array $players, int $minScore = self::MIN_SCORE): array
    {
        $rows = [];
        foreach ($players as $p) {
            $ag    = ($p['agegroup'] === null || $p['agegroup'] === '') ? 0 : (int) $p['agegroup'];
            $ln    = self::tokens($p['lastname']);
            $fn    = self::tokens($p['firstname']);
            $rows[] = [
                'id'            => (int) $p['id'],
                'teamid'        => (int) $p['teamid'],
                'firstname'     => (string) $p['firstname'],
                'lastname'      => (string) $p['lastname'],
                'substitute'    => (int) $p['substitute'],
                'teamname'      => (string) $p['teamname'],
                'divisionname'  => (string) $p['divisionname'],
                'agegroup'      => $ag,
                'agegrouplabel' => $ag ? (string) $ag : 'No age group',
                'lnTokens'      => $ln,
                'ln'            => implode('', $ln),
                'fn'            => implode('', $fn),
            ];
        }

        $pairs  = [];
        $counts = [self::TYPE_SAME => 0, self::TYPE_CROSS => 0, self::TYPE_UNKNOWN => 0];
        $count  = count($rows);

        for ($i = 0; $i < $count; $i++) {
            $a = $rows[$i];

            for ($j = $i + 1; $j < $count; $j++) {
                $b = $rows[$j];

                if ($a['teamid'] === $b['teamid']) {
                    continue;   // same team is not a cross-roster duplicate
                }

                $last = self::lastNameScore($a, $b);
                if ($last === 0) {
                    continue;
                }

                $first = self::firstNameScore($a['fn'], $b['fn']);
                if ($first === 0) {
                    continue;
                }

                $score = $last + $first;
                if ($score < $minScore) {
                    continue;
                }

                if (!$a['agegroup'] || !$b['agegroup']) {
                    $type = self::TYPE_UNKNOWN;
                } elseif ($a['agegroup'] === $b['agegroup']) {
                    $type = self::TYPE_SAME;
                } else {
                    $type = self::TYPE_CROSS;
                }

                // Lower age group first so cross-age pairs read naturally.
                [$p1, $p2] = $a['agegroup'] <= $b['agegroup'] ? [$a, $b] : [$b, $a];

                $counts[$type]++;
                $pairs[] = [
                    'type'       => $type,
                    'score'      => $score,
                    'confidence' => $score >= 4 ? 'High' : ($score === 3 ? 'Medium' : 'Low'),
                    'player1'    => self::publicRow($p1),
                    'player2'    => self::publicRow($p2),
                ];
            }
        }

        $order = [self::TYPE_SAME => 0, self::TYPE_UNKNOWN => 1, self::TYPE_CROSS => 2];
        usort($pairs, static function ($x, $y) use ($order) {
            return [$order[$x['type']], $x['player1']['agegroup'], -$x['score'], $x['player1']['lastname'], $x['player1']['firstname']]
               <=> [$order[$y['type']], $y['player1']['agegroup'], -$y['score'], $y['player1']['lastname'], $y['player1']['firstname']];
        });

        return [
            'pairs'          => $pairs,
            'counts'         => $counts,
            'playerschecked' => $count,
            'minscore'       => $minScore,
        ];
    }

    private static function lastNameScore(array $a, array $b): int
    {
        if ($a['ln'] === '' || $b['ln'] === '') {
            return 0;
        }

        if ($a['ln'] === $b['ln']) {
            return 2;
        }

        // Hyphenated / two-part last names: Garcia vs Garcia-Lopez.
        if ((count($a['lnTokens']) > 1 || count($b['lnTokens']) > 1)
            && array_intersect($a['lnTokens'], $b['lnTokens'])) {
            return 1;
        }

        if ($a['ln'][0] === $b['ln'][0] && metaphone($a['ln']) === metaphone($b['ln'])) {
            return 1;
        }

        return 0;
    }

    private static function firstNameScore(string $a, string $b): int
    {
        if ($a === '' || $b === '') {
            return 0;
        }

        if ($a === $b) {
            return 2;
        }

        $nick = self::nickIndex();
        if (isset($nick[$a], $nick[$b]) && array_intersect($nick[$a], $nick[$b])) {
            return 2;
        }

        [$short, $long] = strlen($a) <= strlen($b) ? [$a, $b] : [$b, $a];

        // Chris / Christopher, Nat / Natalie
        if (strlen($short) >= 3 && str_starts_with($long, $short)) {
            return 1;
        }

        if ($a[0] !== $b[0]) {
            return 0;   // Mason / Jason are treated as different kids
        }

        // One typo apart: Aiden / Aidan, Jaxon / Jaxen
        if (strlen($short) >= 4 && levenshtein($a, $b) <= 1) {
            return 1;
        }

        if (metaphone($a) === metaphone($b)) {
            return 1;
        }

        return 0;
    }

    private static function nickIndex(): array
    {
        if (self::$nickIndex === null) {
            self::$nickIndex = [];
            foreach (self::NICKNAMES as $i => $group) {
                foreach ($group as $name) {
                    self::$nickIndex[$name][] = $i;
                }
            }
        }

        return self::$nickIndex;
    }

    /**
     * Upper-case, strip accents and punctuation, drop suffixes.
     *
     * @return string[] Name parts, e.g. "Garcia-Lopez Jr." => ['GARCIA', 'LOPEZ']
     */
    private static function tokens(?string $name): array
    {
        $name = trim((string) $name);

        if (class_exists(\Transliterator::class)) {
            $name = \Transliterator::create('Any-Latin; Latin-ASCII')->transliterate($name);
        } else {
            $name = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        }

        $name  = strtoupper($name);
        $name  = str_replace(["'", '.', '`'], '', $name);           // O'Brien => OBRIEN
        $name  = preg_replace('/[^A-Z]+/', ' ', $name);              // hyphens, spaces => separator
        $parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_diff($parts, self::SUFFIXES));
    }

    private static function publicRow(array $r): array
    {
        unset($r['lnTokens'], $r['ln'], $r['fn']);

        return $r;
    }
}
