<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\View\Teamsummary;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use FP4P\Component\JSports\Site\Model\TeamsummaryModel;
use FP4P\Component\JSports\Site\Services\SecurityService;
use FP4P\Component\JSports\Administrator\Table\TeamsTable;
use FP4P\Component\JSports\Administrator\Table\ProgramsTable;

/**
 * HTML Team Summary View - statistical summary and game list for a team within a given program.
 *
 * URL:  index.php?option=com_jsports&view=teamsummary&teamid={teamid}&programid={programid}
 */
class HtmlView extends BaseHtmlView
{
    /** @var TeamsTable|null */
    protected $team;

    /** @var ProgramsTable|null */
    protected $program;

    /** @var object|null */
    protected $division;

    /** @var string */
    protected $divisionname = '';

    /** @var array<int, object> */
    protected $games = [];

    /** @var array<string, mixed> */
    protected $summary = [];

    /** @var array<int, array<string, mixed>> */
    protected $standings = [];

    /** @var array<string, mixed>|null */
    protected $standingsrow;

    /** @var int|null */
    protected $position;

    /** @var int */
    protected $teamid = 0;

    /** @var int */
    protected $programid = 0;

    /** @var string */
    protected $teamlogo = '';

    /** @var string  Reason shown on the 'unavailable' layout */
    protected $message = '';

    /**
     * Execute and display a template script.
     *
     * @param   string  $tpl  The name of the template file to parse.
     * @return  void
     */
    public function display($tpl = null)
    {
        /** @var TeamsummaryModel $model */
        $model = $this->getModel();

        $this->teamid    = $model->getTeamid();
        $this->programid = $model->getProgramid();
        $this->team      = $model->getTeam();
        $this->program   = $model->getProgram();

        if ($this->team === null || $this->program === null) {
            throw new GenericDataException(Text::_('COM_JSPORTS_TEAMSUMMARY_NOTFOUND'), 404);
        }

        // Programs that are not yet set up (or registration only) have nothing to summarize.
        $notReady = !empty($this->program->registrationonly)
            || (empty($this->program->setupfinal) && !SecurityService::isAdmin());

        if ($notReady) {
            $this->message = Text::_('COM_JSPORTS_TEAMSUMMARY_PROGRAM_NOTREADY');
            $this->setLayout('unavailable');
        } elseif ($model->getDivisionid() === null) {
            $this->message = Text::sprintf('COM_JSPORTS_TEAMSUMMARY_NOT_IN_PROGRAM',
                $this->team->name, $this->program->name);
            $this->setLayout('unavailable');
        } else {
            $this->division     = $model->getDivision();
            $this->divisionname = $this->division->name ?? Text::_('COM_JSPORTS_TEAMSUMMARY_NA');
            $this->games        = $model->getGames();
            $this->summary      = $model->getSummary();
            $this->standings    = $model->getStandings();
            $this->standingsrow = $model->getStandingsrow();
            $this->position     = $model->getPosition();
        }

        $this->teamlogo = $this->resolveLogo();

        if (count($errors = $model->getErrors())) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->getDocument()->setTitle(Text::sprintf('COM_JSPORTS_TEAMSUMMARY_PAGE_TITLE',
            $this->team->name, $this->program->name));

        return parent::display($tpl);
    }

    /**
     * Resolve the team logo (same rules as the Team Profile view).
     */
    protected function resolveLogo() : string
    {
        //@TODO  This default logo needs to be configurable (same as Team view)
        $defaultlogo = '/media/com_jsports/images/swibl-square-logo.png';
        $logodir     = ComponentHelper::getParams('com_jsports')->get('logodir');

        if (!empty($this->team->logo)) {
            $logo = $logodir . '/Teamid-' . $this->team->id . '/' . $this->team->logo;
            if (file_exists(JPATH_SITE . $logo)) {
                return $logo;
            }
        }
        return $defaultlogo;
    }

    /**
     * Format a win percentage the baseball way (.667, 1.000).
     */
    public function formatPct(float $pct) : string
    {
        $s = number_format($pct, 3);
        return ($pct < 1) ? ltrim($s, '0') : $s;
    }

    /**
     * Format a W-L or W-L-T record string (ties only shown when present).
     *
     * @param array<string, mixed> $rec
     */
    public function formatRecord(array $rec) : string
    {
        return $rec['w'] . '-' . $rec['l'] . ($rec['t'] > 0 ? '-' . $rec['t'] : '');
    }

    /**
     * Returns an ordinal string (1st, 2nd, 3rd, 4th ...).
     */
    public function ordinal(int $n) : string
    {
        $suffix = 'th';
        if (!in_array($n % 100, [11, 12, 13], true)) {
            switch ($n % 10) {
                case 1: $suffix = 'st'; break;
                case 2: $suffix = 'nd'; break;
                case 3: $suffix = 'rd'; break;
            }
        }
        return $n . $suffix;
    }
}
