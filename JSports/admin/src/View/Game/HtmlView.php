<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Administrator\View\Game;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;
use FP4P\Component\JSports\Site\Services\ProgramsService;
use Joomla\CMS\Form\Form;

/**
 * View to edit an article.
 *
 * @since  1.6
 */
class HtmlView extends BaseHtmlView
{
    /**
     * The \JForm object
     *
     * @var  Form
     */
    protected $form;
    
    /**
     * The active item
     *
     * @var  object
     */
    protected $item;
    
    /**
     * The model state
     *
     * @var  object
     */
    protected $state;
    
    /**
     * The actions the user is authorised to perform
     *
     * @var  object
     */
    protected $canDo;
    
    protected $program;
    
    /**
     * Execute and display a template script.
     *
     * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
     *
     * @return  mixed  A string if successful, otherwise an Error object.
     *
     * @throws \Exception
     * @since   1.6
     */
    public function display($tpl = null)
    {
        $model = $this->getModel();
        $this->form  = $model->getForm();
        $this->item  = $model->getItem();
        $this->state = $model->getState();
        
        if (count($errors = $model->getErrors()))
        {
            throw new GenericDataException(implode("\n", $errors), 500);
        }
        
        //@TODO This needs to be moved inside the model
        // A new game has no program yet, so programid is null.
        $this->program = ProgramsService::getItem((int) $this->item->programid);
        
        $this->addToolbar();
        
        return parent::display($tpl);
    }
    
    /**
     * Add the page title and toolbar.
     *
     * @return  void
     *
     * @throws \Exception
     * @since   1.6
     */
    protected function addToolbar()
    {
        Factory::getApplication()->input->set('hidemainmenu', true);
        $isNew      = ($this->item->id == 0);
        
        $pgmstat = $this->program->status;
        
        //         $toolbar = Toolbar::getInstance();
        $toolbar = $this->getDocument()->getToolbar();
        
        ToolbarHelper::title(
            Text::_('COM_JSPORTS_GAME_PAGE_TITLE_' . ($isNew ? 'ADD' : 'EDIT'))
            );
        
        $canDo = ContentHelper::getActions('com_jsports');
        
        if ($pgmstat != 'C') {
            if ($canDo->get('core.create'))
            {
                $toolbar->apply('game.apply');
                $toolbar->save('game.save');
                $toolbar->save2new('game.save2new');
    //             ToolbarHelper::custom('game.savenew', 'save', 'save', 'Save / New', false, 'game-form');
            }
            if ($canDo->get('core.delete')) {
                $toolbar->delete('game.delete');
            }
        }
        if ($isNew)
        {
            $toolbar->cancel('game.cancel', 'JTOOLBAR_CANCEL');
        }
        else
        {
            $toolbar->cancel('game.cancel', 'JTOOLBAR_CLOSE');
        }
        
        ToolbarHelper::help('help.html', true);
    }
}