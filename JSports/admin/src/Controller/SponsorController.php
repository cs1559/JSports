<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FP4P\Component\JSports\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Factory;
use FP4P\Component\JSports\Site\Helpers\SponsorHelper;
use FP4P\Component\JSports\Site\Services\SponsorService;
use FP4P\Component\JSports\Site\Services\LogService;

/**
 * Controller for a BULLETIN
 *
 */
class SponsorController extends FormController
{
    

    public function deleteLogo() {
        
        // The Delete button is a link, so the security token is in the URL.
        $this->checkToken('get');

        $jinput = Factory::getApplication()->getInput();
        $files  = $jinput->files->get('jform', [], 'array');
        $sponsorid = $jinput->getInt('id');

        // Removing a logo is a change to the sponsor, so it needs the edit permission.
        if (!$this->app->getIdentity()->authorise('core.edit', 'com_jsports')) {
            $this->app->enqueueMessage(Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), 'error');
            $this->setRedirect('index.php?option=com_jsports&view=sponsors');

            return false;
        }
        
        $filepath = SponsorHelper::getLogoFolder($sponsorid);
 
        if (SponsorService::deleteLogo($sponsorid)) {
            Factory::getApplication()->enqueueMessage("Sponsor Logo has been deleted", 'message');
            $this->setRedirect('index.php?option=com_jsports&view=sponsor&layout=edit&id=' . $sponsorid);
        } else {
            Factory::getApplication()->enqueueMessage("Attempt to delete Sponsor Logo has failed", 'message');
            $this->setRedirect('index.php?option=com_jsports&view=sponsor&layout=edit&id=' . $sponsorid);
        }
        
    }
    
    
}