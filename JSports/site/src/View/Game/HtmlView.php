<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\View\Game;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use FP4P\Component\JSports\Site\Services\SecurityService;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\GenericDataException;
use FP4P\Component\JSports\Administrator\Table\TeamsTable;

/**
 * HTML GAME View
 *
 * - 01/15/2026 - Refactored to change $this->get to $model->getxxx to commply with future Joomla releases.
 *
 * @since  1.5
 */
class HtmlView extends BaseHtmlView
{
    public $form;
    protected $item;
    
    /** @var TeamsTable */
    protected $team;
    
    protected $canEdit = false;    
    protected $state;
    
    /** @var int $teamid  Maps to team id */
    protected $teamid;
    
    /** @var int $contextid  Maps to team id */
    protected $contextid;
    
    public function display($tpl = null)
    {
        $input = Factory::getApplication()->getInput();
        $itemid = $input->get('id',0);
        
        /** @var \FP4P\Component\JSports\Site\Model\GameModel $model */
        $model = $this->getModel();
        
        $this->item             = $model->getItem();
        
        // Check the stored game, or the team a new game is being added for.
        SecurityService::requireAccess((int) ($this->item->id ?? 0) > 0
            ? SecurityService::canManageGame($this->item)
            : SecurityService::canEditTeamSchedule($input->getInt('teamid', 0), $input->getInt('programid', 0)));
        
        $this->state            = $model->getState();
        $this->form             = $model->getForm($this->item,true);
        $this->form->bind($this->item);
              
        $this->team             = $model->team;
        $this->teamid           = $model->teamid;
        $this->programid        = $model->programid;
        $this->contextid        = $model->contextid;
        
        $this->form->setValue('contextid',null, $model->contextid);

        if ($itemid == 0) {
            $this->form->setValue('teamid',null,$model->teamid);
            $this->form->setValue('programid',null,$model->programid);
            $this->form->setValue('divisionid',null,$model->divisionid);
        }
        
        // Check for errors.
        $errors = $model->getErrors();
        if (!empty($errors))
        {
            throw new GenericDataException(implode("\n", $errors), 500);
        }
                
        return parent::display($tpl);
        
    }
    
       
}

