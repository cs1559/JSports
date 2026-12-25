<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
// use Joomla\CMS\Component\ComponentHelper;
// use Joomla\CMS\Uri\Uri;
use FP4P\Component\JSports\Site\Services\ProgramsService;
use FP4P\Component\JSports\Site\Services\RegistrationService;
use FP4P\Component\JSports\Site\Services\SecurityService;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Default JSports SITE Component Controller. Resolves the requested view and,
 * for the 'bulletins' view specifically, gates access behind a permission
 * check before delegating to the base controller's display logic. The
 * 'registration' view (step 2) is only shown once step 1 has been completed.
 *
 * @since  1.5
 */
class DisplayController extends BaseController
{
    
    protected $default_view = 'dashboard';

    /**
     * Method to display a view.
     *
     * @param   boolean  $cachable   If true, the view output will be cached.
     * @param   array    $urlparams  An array of safe URL parameters and their variable
     *                               types, for valid values see {@link \JFilterInput::clean()}.
     *
     * @return  static|$this  This object to support chaining. Returns early
     *                        (without calling the parent) if the requested
     *                        view is 'bulletins' and the user lacks permission.
     *
     * @since   1.5
     */
    public function display($cachable = false, $urlparams = array())
    {
        
        $app = Factory::getApplication();
        //$user = $app->getIdentity();
        
//         $uri = Uri::getInstance();
//         $params = ComponentHelper::getParams('com_jsports');
//         $itemid = $params->get('itemid');
//         $uri->setVar('Itemid', $itemid);

        // What view is being requested?
        $view = $app->input->getCmd('view', $this->default_view);

        if ($view === 'bulletins') {
            if (! SecurityService::canManageBulletins()) {
                $this->setMessage(Text::sprintf('COM_JSPORTS_INSUFFICIENT_PERMISSION','Bulletins'),'error');
                $this->setRedirect(Route::_('index.php?option=com_jsports&view=standings', false));
                return $this;
            }
        }

        // Step 2 of registration needs the program chosen in step 1.
        if ($view === 'registration' && !$this->hasCompletedRegistrationStepOne()) {
            $this->setMessage(Text::_('COM_JSPORTS_REGISTRATION_START_AT_STEP1'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_jsports&view=register', false));
            return $this;
        }

	    return parent::display($cachable, $urlparams);
	}

    /**
     * Checks that step 1 of registration (the 'register' view) left a program in
     * the session, that the program is still open for registration, and that a
     * returning team was verified by logging in.
     *
     * @return  boolean
     *
     * @since   1.4.12
     */
    private function hasCompletedRegistrationStepOne() : bool
    {
        $data      = Factory::getApplication()->getUserState('com_jsports.registration.data');
        $programid = is_array($data) ? (int) ($data['programid'] ?? 0) : 0;

        if ($programid < 1 || !RegistrationService::isTeamVerified((int) ($data['teamid'] ?? 0))) {
            return false;
        }

        $program = ProgramsService::getItem($programid);

        return $program !== null && (int) $program->registrationopen === 1;
    }
}
