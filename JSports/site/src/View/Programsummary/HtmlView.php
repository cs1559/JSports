<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\View\Programsummary;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Language\Text;
use FP4P\Component\JSports\Site\Model\ProgramsummaryModel;
use FP4P\Component\JSports\Administrator\Table\ProgramsTable;

/**
 * HTML Program Summary View - league-level statistics for a program: schedule health and
 * competitiveness by division, and season highlights.
 *
 * URL:  index.php?option=com_jsports&view=programsummary&programid={programid}
 */
class HtmlView extends BaseHtmlView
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

    /** @var array<int, array<string, mixed>> */
    protected $leaders = [];

    /** @var array<int, object> */
    protected $programlist = [];

    /** @var int  Players (classification 'P') on participating teams' rosters */
    protected $players = 0;

    /** @var string  Notice shown above the figures while the program is still being set up */
    protected $message = '';

    public function display($tpl = null)
    {
        /** @var ProgramsummaryModel $model */
        $model = $this->getModel();

        $this->program     = $model->getProgram();
        $this->programlist = $model->getProgramlist();

        if ($this->program === null) {
            throw new GenericDataException(Text::_('COM_JSPORTS_PROGRAMSUMMARY_NOTFOUND'), 404);
        }

        // Always show what the system has (teams, divisions, players, games so far); empty
        // figures show as 0 or '-'.  While setup isn't final, say the numbers may still change.
        if (!empty($this->program->registrationonly) || empty($this->program->setupfinal)) {
            $this->message = Text::_('COM_JSPORTS_PROGRAMSUMMARY_NOTREADY');
        }

        $this->schedule        = $model->getSchedule();
        $this->margins         = $model->getMargins();
        $this->divisionmargins = $model->getDivisionmargins();
        $this->highlights      = $model->getHighlights();
        $this->leaders         = $model->getLeaders();
        $this->players         = $model->getPlayers();

        if (count($errors = $model->getErrors())) {
            throw new GenericDataException(implode("\n", $errors), 500);
        }

        $this->getDocument()->setTitle(Text::sprintf('COM_JSPORTS_PROGRAMSUMMARY_PAGE_TITLE', $this->program->name));

        return parent::display($tpl);
    }

    /** 93% or '-' */
    public function pct(?float $v, int $dec = 0) : string
    {
        return $v === null ? '-' : number_format($v, $dec) . '%';
    }

    /** 5.42 or '-' */
    public function num(?float $v, int $dec = 1) : string
    {
        return $v === null ? '-' : number_format($v, $dec);
    }

    /** Short date (Jun 7) from Y-m-d. */
    public function shortDate(?string $date) : string
    {
        $ts = $date ? strtotime($date) : false;
        return $ts ? date('M j', $ts) : '';
    }
}
