<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\View\Postscore;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use FP4P\Component\JSports\Site\Services\SecurityService;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\GenericDataException;
use FP4P\Component\JSports\Administrator\Table\GamesTable;

/**
 * PostScore HTML View - used by clients to post game scores
 * 
 * @author Chris Strieter
 *
 */
class HtmlView extends BaseHtmlView
{
    public $form;
    
    /**
     * Game Record
     * @var GamesTable $item
     */
    protected $item;    
    protected $team;
    protected $canEdit = false;
    protected $redirectteam = 0;
    protected $state;
    
    public function display($tpl = null)
    {
        $input = Factory::getApplication()->getInput();
        $itemid = $input->get('id',0);
        
        /** @var \FP4P\Component\JSports\Site\Model\PostscoreModel $model */
        $model = $this->getModel();
        
        $this->item         = $model->getItem();
        
        SecurityService::requireAccess(!empty($this->item->id) && SecurityService::canPostScoreForGame($this->item));
        
        $this->state        = $model->getState();
        $this->form         = $model->getForm($this->item,true);
        
        $redirectteam = $input->get('teamid');
        
       
        $this->form->bind($this->item);
        $this->form->setValue('redirectteamid',null,$redirectteam);
        
              
        $this->team = $model->team;
        $this->program = $model->program;
        $this->teamid = $model->teamid;
        $this->programid = $model->programid;
        $this->redirectteamid = $redirectteam;


        if ($itemid == 0) {
            $this->form->setValue('teamid',null,$mod->teamid);
            $this->form->setValue('programid',null,$mod->programid);
            $this->form->setValue('divisionid',null,$mod->divisionid);
        }
        // Check for errors.
        if (count($errors = $this->get('Errors')))
        {
            throw new GenericDataException(implode("\n", $errors), 500);
        }
                
        return parent::display($tpl);
        
    }
       
}

