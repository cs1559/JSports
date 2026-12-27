<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Input\Input;
use Joomla\CMS\Factory;

use FP4P\Component\JSports\Site\Services\ProgramsService;
use FP4P\Component\JSports\Site\Services\RosterService;
use Joomla\CMS\Component\ComponentHelper;
use Exception;
use FP4P\Component\JSports\Site\Services\UserService;
use FP4P\Component\JSports\Site\Services\SecurityService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Controller object for an individiaul ROSTER entry
 *
 * @since  1.6
 */
class RosterController extends FormController
{
  
    /**
     * Displays the requested view; delegates to the parent FormController.
     *
     * NOTE: like other controllers in this component, the parameters
     * received here are ignored — the call below always passes
     * ($cachable = false, $urlparams = []) rather than forwarding the
     * caller's actual arguments.
     *
     * @param   boolean  $cachable   If true, the view output will be cached
     *                               (currently not actually honored — see NOTE).
     * @param   array    $urlparams  Safe URL parameters (currently not
     *                               actually honored — see NOTE).
     *
     * @return  static  This object to support chaining.
     *
     * @since   1.0
     */
    public function display($cachable = false, $urlparams = [])
    {
        
        $app            = $this->app;
        $user = UserService::getUser();
        
        $params = ComponentHelper::getParams('com_jsports');
        $itemid = $params->get('itemid');

        parent::display($cachable = false, $urlparams = []);
    }
    
    /**
     * Deletes a roster entry after verifying the user session and id.
     *
     * NOTE: on the guest-check failure path this references $teamid when
     * building the redirect route, but that variable is never assigned in
     * this method — it will trigger an "undefined variable" warning and
     * produce a redirect URL with a blank teamid. Consider setting
     * `$teamid = $input->getInt('teamid');` alongside $id, above.
     *
     * @return  void
     *
     * @since   1.0
     */
    public function delete() {
        
        $this->checkToken($this->app->getInput()->getMethod() == 'GET' ? 'get' : 'post');
        
        $app = Factory::getApplication();
        
        $redirecturl = "";
        $input = Factory::getApplication()->getInput();
        $id     = $input->getInt("id");
        
        /* Code to prevent further action if user is NOT logged in */
        $user = UserService::getUser();
        // Check if the user is logged in
        if ($user->guest) {
            $app->enqueueMessage(Text::sprintf('COM_JSPORTS_INVALID_USERSESSION'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_jsports&view=dashboard', false));
            return false;
        }
       
        if ($id == 0) {
            $this->setMessage("Invalid ID value provied - Roster DELETE failed",'error');
            $this->setRedirect(Route::_('index.php?option=com_jsports&view=dashboard', false));
            return false;
        }
        
        $svc = new RosterService();
        $item = $svc->getItem($id);
        
        if (!$item || !SecurityService::canEditTeamRoster((int) $item->teamid, (int) $item->programid)) {
            $this->setMessage(Text::_('COM_JSPORTS_NOT_AUTHORIZED'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_jsports&view=dashboard', false));
            return false;
        }
        
        // Default redirect URL
        $redirectURL = 'index.php?option=com_jsports&view=dashboard';
        
        try {
            $result = RosterService::delete($id);
            if ($result) {
                $this->setMessage("Roster ITEM was successfully deleted",'success');
            } else {
                $this->setMessage("Roster ITEM was NOT deleted",'error');
            }
            $redirectURL = 'index.php?option=com_jsports&view=rosters&teamid=' . $item->teamid;
            
        } catch (\Exception $e) {
            $this->setMessage("Roster ITEM was NOT deleted",'error');
            $redirectURL = 'index.php?option=com_jsports&view=rosters&teamid=' . $item->teamid;
        }
        
        $this->setRedirect(Route::_($redirectURL));
        
    }
    
    /**
     * Validates and saves a roster entry (create or update) from posted
     * 'jform' data.
     *
     * @param   mixed  $key     Unused; present only for signature compatibility.
     * @param   mixed  $urlVar  Unused; present only for signature compatibility.
     *
     * @return  boolean|void  False if the user session is invalid, validation
     *                        fails, or the save fails. No explicit return
     *                        value on the success path (redirects and clears
     *                        session state instead).
     *
     * @throws  \Exception  If the model's form cannot be loaded.
     * @since   1.6
     */
    public function save($key = null, $urlVar = null)
    {
                
        // Check for request forgeries.
        $this->checkToken($this->app->getInput()->getMethod() == 'GET' ? 'get' : 'post');

        
        $app    = $this->app;
        
        $model  = $this->getModel('Roster', 'Site');
        $user = UserService::getUser();
        
        // Get the user data.
        $requestData = $app->getInput()->post->get('jform', [], 'array');

        $teamid = $requestData['teamid'];

        /* Code to prevent further action if user is NOT logged in */
        $user = UserService::getUser();
        // Check if the user is logged in
        if ($user->guest) {
            $app->enqueueMessage(Text::sprintf('COM_JSPORTS_INVALID_USERSESSION'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_jsports&view=team&id=' . $requestData['teamid'], false));
            return false;
        }
        
        // An existing record keeps its team and program, no matter what was submitted.
        $rosterid = (int) ($requestData['id'] ?? 0);
        if ($rosterid > 0) {
            $item = (new RosterService())->getItem($rosterid);
            $requestData['teamid']    = $item ? (int) $item->teamid : 0;
            $requestData['programid'] = $item ? (int) $item->programid : 0;
        }
        $requestData['id'] = $rosterid;
        $teamid    = (int) ($requestData['teamid'] ?? 0);
        $programid = (int) ($requestData['programid'] ?? 0);
        
        if ($teamid <= 0 || !SecurityService::canEditTeamRoster($teamid, $programid)) {
            $this->setMessage(Text::_('COM_JSPORTS_NOT_AUTHORIZED'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_jsports&view=dashboard', false));
            return false;
        }
        
        // Validate the posted data.
        $form = $model->getForm();
        
        if (!$form) {
            throw new \Exception($model->getError(), 500);
        }
        
        // Validate the posted data.
        $data = $model->validate($form, $requestData);
        
        // Check for errors.
        if ($data === false) {
            // Get the validation messages.
            $errors = $model->getErrors();
            
            // Push up to three validation messages out to the user.
            for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++) {
                if ($errors[$i] instanceof \Exception) {
                    $app->enqueueMessage($errors[$i]->getMessage(), 'warning');
                } else {
                    $app->enqueueMessage($errors[$i], 'warning');
                }
            }
                      
            // Save the data in the session.
            $app->setUserState('com_jsports.edit.roster.data', $requestData);
            
            // Redirect back to the edit screen.
            $this->setRedirect(Route::_('index.php?option=com_jsports&view=roster&layout=edit&id=' .$teamid, false));
            
            return false;
        }
        
        // Attempt to save the data.
        $return = $model->save($data);
        
        // Check for errors.
        if ($return === false) {
            // Save the data in the session.
            $app->setUserState('com_jsports.edit.roster.data', $data);
            
            // Redirect back to the edit screen.
            $this->setMessage(Text::sprintf('COM_JSPORTS_ROSTER_SAVE_FAILED', $model->getError()), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_jsports&view=roster&layout=edit&id=' . $data['id'], false));
            
            return false;
        }
        
        // Redirect the user and adjust session state based on the chosen task.
        switch ($this->getTask()) {
                
            default:
                // Clear the profile id from the session.
                $app->setUserState('com_jsports.edit.roster.data', null);
                
                $redirect = $app->getUserState('com_jsports.edit.roster.redirect', '');
                
                // Don't redirect to an external URL.
                if (!Uri::isInternal($redirect)) {
                    $redirect = null;
                }
                
                if (!$redirect) {
                    $redirect = 'index.php?option=com_jsports&view=rosters&teamid=' .  $data['teamid'];
                }
                
                // Redirect to the Team Profile screen.
                $this->setMessage(Text::_('COM_JSPORTS_ROSTER_SAVE_SUCCESS'));
                $this->setRedirect(Route::_($redirect, false));
                break;
        }
        
        // Flush the data from the session.
        $app->setUserState('com_jsports.edit.team.data', null);
    }
    

    /**
     * Cancels a roster entry edit, clearing the session edit state and
     * redirecting back to the team's roster list.
     *
     * @param   mixed  $key  Unused; present only for signature compatibility.
     *
     * @return  void
     *
     * @since   4.0.0
     */
    public function cancel($key = null)
    {
        // Check for request forgeries.
        $this->checkToken($this->app->getInput()->getMethod() == 'GET' ? 'get' : 'post');
        
        $app    = $this->app;
        // Get the user data.
        $requestData = $app->getInput()->post->get('jform', [], 'array'); 
        $teamid = $requestData['teamid'];
        
        // Flush the data from the session.
        $this->app->setUserState('com_jsports.edit.team.data', null);
        
        // Redirect to user profile.
        $this->setMessage(Text::sprintf('COM_JSPORTS_OPERATION_CANCELLED'), 'success');
        $this->setRedirect(Route::_('index.php?option=com_jsports&view=rosters&teamid=' . $teamid, false));
    }
}
