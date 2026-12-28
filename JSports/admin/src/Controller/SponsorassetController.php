<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FP4P\Component\JSports\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use FP4P\Component\JSports\Administrator\Helpers\ReturnUrlTrait;
use FP4P\Component\JSports\Site\Services\SponsorService;


class SponsorassetController extends FormController
{
    use ReturnUrlTrait;

            
    protected $default_view = 'sponsorasset';
           
    public function save($key=null, $urlVar = null) {
        
        $app   = Factory::getApplication();
        $input = $app->getInput();
        
        // Get entire form array
        $data = $input->get('jform', [], 'array');
        
        // Get specific field
        $sponsorid = $data['sponsorid'] ?? null;
        
        parent::save($key, $urlVar);

        $this->setRedirect('index.php?option=com_jsports&view=sponsor&layout=edit&id=' . $sponsorid);
    }
    
    public function add() {
        
        
        $app = Factory::getApplication();
        
        $sponsorid = $app->getInput()->getInt('sponsorid', 0);
        $return = $app->getInput()->getString('return', 0);
        
        // Put it in user state so the new "add" form can default it
        $app->setUserState('com_jsports.edit.sponsorasset.sponsorid', $sponsorid);
        
        // Always use Joomla input filters
        
        $this->setRedirect('index.php?option=com_jsports&view=sponsorasset&layout=edit&sponsorid=' . $sponsorid . '&return=' . $return);
    }
    
    public function cancel($key = null) {
        $app    = \Joomla\CMS\Factory::getApplication();
        
        // Let Joomla handle check-in, etc.
        parent::cancel($key);
        
        $this->redirectToReturnUrl();
        
        return true;
    }

    /**
     * Method to DELETE one or more records from the database
     *
     * @param   array    &$pks   A list of the primary keys to change.
     * @param   integer  $value  The value of the published state.
     *
     * @return  boolean  True on success.
     *
     * @since   4.0.0
     */
    public function delete() {

                // The Delete button is a link, so the security token is in the URL.
                $this->checkToken('get');

                if (!$this->app->getIdentity()->authorise('core.delete', 'com_jsports')) {
                    $this->app->enqueueMessage(Text::_('JLIB_APPLICATION_ERROR_DELETE_NOT_PERMITTED'), 'error');
                    $this->setRedirect('index.php?option=com_jsports&view=sponsors');
                    $this->redirectToReturnUrl();

                    return false;
                }

                $app    = \Joomla\CMS\Factory::getApplication();
                $assetid = $app->getInput()->getInt('id');

                $rc = SponsorService::deleteAsset($assetid);
                
                $this->redirectToReturnUrl();
                
                return true;

    }
    
    public function publish() {
        $model = $this->getModel('Sponsorasset');
        
        parent::publish();
        
        $app = Factory::getApplication();
        $sponsorid = $app->getUserState('com_jsports.edit.sponsorasset.sponsorid');
        $this->setRedirect('index.php?option=com_jsports&view=sponsor&layout=edit&id=' . $sponsorid);
        
    }
    
}
