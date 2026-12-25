<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\View\Bulletin;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use FP4P\Component\JSports\Site\Services\BulletinService;
use FP4P\Component\JSports\Site\Services\SecurityService;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;

/**
 * HTML Bulletin View
 * 
 * - 01/15/2026 - Refactored to change $this->get to $model->getxxx to commply with future Joomla releases.
 *
 * @since  1.5
 */
class HtmlView extends BaseHtmlView
{
    protected $program;
    protected $item;
    protected $form;
    protected $team;
    protected $state;
    protected $attachmentsenabled = false;
    protected $options = null;
    
    /**
     * Execute and display a template script.
     *
     * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
     *
     * @return  mixed  A string if successful, otherwise an Error object.
     */
    public function display($tpl = null)
    {
        $params = ComponentHelper::getParams('com_jsports');
        $this->attachmentsenabled = (bool) $params->get('bulletinattachments');
        
        /** @var \FP4P\Component\JSports\Site\Model\BulletinModel $model */
        $model = $this->getModel('Bulletin');

        $this->state = $model->getState();
        $this->item  = $model->getItem();
        
        // Check the stored bulletin, because the model fills in a missing team from the URL.
        $id       = (int) ($this->item->id ?? 0);
        $bulletin = $id > 0 ? BulletinService::getItem($id) : null;
        SecurityService::requireAccess($bulletin
            ? SecurityService::canEditBulletin($bulletin)
            : SecurityService::canCreateBulletin((int) ($this->item->teamid ?? 0)));
        
        $this->form  = $model->getForm($this->item,true);      
        $this->team  = $model->getTeam(); 

         // Check for errors.
        $errors = $model->getErrors();
        if (!empty($errors)) 
        {
            throw new GenericDataException(implode("\n", $errors), 500);
        }
        
        return parent::display($tpl);
    }
}
