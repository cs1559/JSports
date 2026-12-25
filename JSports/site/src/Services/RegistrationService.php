<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\Services;

use FP4P\Component\JSports\Administrator\Table\RegistrationsTable;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Authentication\Authentication;
use Joomla\CMS\User\UserHelper;



class RegistrationService
{
    /**
     * Session key holding the id of the returning team the visitor has proven
     * (by logging in at step 1) they are authorized to register.  0 = none.
     */
    private const VERIFIED_TEAM = 'com_jsports.registration.verifiedteamid';

   
    public static function getRegistrationTable() {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        return new RegistrationsTable($db);
      
    }
    
    /**
     * This function will return an individual row based on the Registration ID.
     *
     * @param number $id
     * @return RegistrationsTable|NULL
     */
    public function getItem($id = 0) {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $registrations = new RegistrationsTable($db);
        $row = $registrations->load($id);
        
        if ($row) {
            return $registrations;
        }
               
        return null;
    }
    
    
    /**
     * This function returns a boolean whether or not anyone can register on the platform.  there
     * are two (2) primary tests to determine if registration is avaiable:
     *
     * 1.  Registration is completely turned off at the league/organization level.
     * 2.  Checks to see if there are ANY programs currently accepting registration(s).
     *
     * @return boolean
     */
    public function isRegistrationAvailable() {
    
        $params = ComponentHelper::getParams('com_jsports');
        $regenabled = $params->get('registrationenabled');

        // See if Registration is enabled at the component level.
        if (!$regenabled) {
            Factory::getApplication()->enqueueMessage("Platform does not have registration enabled", 'error');
            return false;
        }
        
        // Create a new query object.
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        /*
        $id = 1;
        
        // Select the required fields from the table.
        $query->select($db->quoteName('registrationenabled'));
        $query->from($db->quoteName('#__jsports_leagues'));
        $query->where($db->quoteName('id') . ' = :id' );
        $query->bind(':id', $id, ParameterType::INTEGER);
        
        $db->setQuery($query);
        
        // Load the results as a list of stdClass objects (see later for more options on retrieving data).
        $row = $db->loadAssoc();

        
        if (!$row['registrationenabled']) {
            Factory::getApplication()->enqueueMessage("Platform does not have registration enabled", 'error');
            return false;
        }
        */
        
        $query = $db->getQuery(true);
        // Query Programs table to see if there are any programs current open for registration
        $query->select($db->quoteName(array('name','registrationopen')));
        $query->from($db->quoteName('#__jsports_programs') . ' AS a');
        $query->where($db->quoteName('registrationopen') . ' = 1' );
        $db->setQuery($query);
        
        
        // Load the results as a list of stdClass objects (see later for more options on retrieving data).
        $row = $db->loadObjectList();
        
        
        if (!count($row)) {
            Factory::getApplication()->enqueueMessage("No programs are currently accepting registrations", 'error');
            return false;
        }
        
        return true;
    }
    
    
    public static function getRegistrationsByProgram($programid)
    {
        
        $program = ProgramsService::getItem($programid);
        
        $table = '#__jsports_registrations';

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true);
        
        $query->select('a.*');
        $query->from($db->quoteName($table) . ' AS a ' );
        $conditions = array(
            $db->quoteName('a.programid') . ' = ' . $db->quote($programid)
        );

        $query->where($conditions);
        
        $query->order('a.grouping, a.teamname');

        // $query->where($conditions);
        $db->setQuery($query);
        
        return $db->loadAssocList();
    }
    
    public static function canRegisterTeam(int $userid, int $teamid, int $programid) {
        
        // If the user is logged in
        if (SecurityService::isAdmin()) {
            return true;
        }
        
        // Check if admin and not logged in.
//         $user = Factory::getUser($userid);
        $user = UserService::getUserById($userid);
        if ($user->authorise('core.admin')) {
            return true;
        }
        
        if (UserService::isTeamAdmin($teamid, $programid, $userid)) {
            return true;
        }
        return false;        
    }
    
    /**
     * Verifies the login entered at step 1 AND that the user is authorized to
     * register the selected team, and that the team is not already registered.
     *
     * @param   array  $data  The submitted step 1 'jform' values.
     *
     * @return  string  An error message, or an empty string if authorized.
     */
    public static function authorizeReturningTeam(array $data) : string {
        
        $username      = trim((string) ($data['username'] ?? ''));
        $password      = (string) ($data['password'] ?? ''); // raw, don't filter
        $teamid        = (int) ($data['teamid'] ?? 0);
        $lastprogramid = (int) ($data['lastprogramplayed'] ?? 0);
        
        if ($username === '' || $password === '' || $teamid <= 0) {
            return 'Missing required fields.';
        }
        
        $response = Authentication::getInstance()->authenticate(
            ['username' => $username, 'password' => $password],
            ['action' => 'core.login.site']
        );
        
        if ($response->status !== Authentication::STATUS_SUCCESS) {
            return 'Invalid username or password.';
        }
        
        $userid = (int) UserHelper::getUserId($username);
        
        // authenticate() only checks the password, so blocked accounts must be rejected here.
        if (!$userid || UserService::getUserById($userid)->block) {
            return 'Invalid username or password.';
        }
        
        if (!self::canRegisterTeam($userid, $teamid, $lastprogramid)) {
            return 'You are not authorized to register this team.';
        }
        
        // Checked last, so only authorized users learn whether a team has registered.
        if (self::isTeamRegistered((int) ($data['programid'] ?? 0), $teamid)) {
            return Text::_('COM_JSPORTS_REGISTRATION_ALREADY_REGISTERED');
        }
        
        return '';
    }
    
    /**
     * Checks whether a team is already registered for a program.  That is the case
     * when it has a registration that isn't in the trash (approved or not), or when it
     * is already assigned to the program.
     */
    public static function isTeamRegistered(int $programid, int $teamid) : bool {
        
        // New teams don't have an id until their registration is approved.
        if ($programid <= 0 || $teamid <= 0) {
            return false;
        }
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        
        foreach (['#__jsports_registrations', '#__jsports_map'] as $table) {
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName($table))
                ->where($db->quoteName('programid') . ' = :programid')
                ->where($db->quoteName('teamid') . ' = :teamid')
                ->bind(':programid', $programid, ParameterType::INTEGER)
                ->bind(':teamid', $teamid, ParameterType::INTEGER);
            
            if ($table === '#__jsports_registrations') {
                $query->where($db->quoteName('published') . ' <> -2');
            }
            
            if ((int) $db->setQuery($query)->loadResult() > 0) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Remembers which returning team was verified.  Pass 0 to forget it.
     */
    public static function setVerifiedTeam(int $teamid) : void {
        Factory::getApplication()->setUserState(self::VERIFIED_TEAM, $teamid);
    }
    
    /**
     * New teams (id 0) need no login.  Any other team must be the one verified at step 1.
     */
    public static function isTeamVerified(int $teamid) : bool {
        return $teamid === 0
            || $teamid === (int) Factory::getApplication()->getUserState(self::VERIFIED_TEAM, 0);
    }
    
//     public static function canRegisterTeam($username, $password, $teamid) {
        
//         return true;
        
//     }
    
    
}

