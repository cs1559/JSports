<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\Services;


use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use FP4P\Component\JSports\Site\Services\TeamService;
use FP4P\Component\JSports\Site\Services\UserService;
use FP4P\Component\JSports\Site\Services\ProgramsService;
use FP4P\Component\JSports\Site\Services\DivisionService;
use Joomla\CMS\User\User;
use FP4P\Component\JSports\Administrator\Table\GamesTable;
use Joomla\CMS\Authentication\Authentication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

class SecurityService
{
    
    /**
     * This function returns a Joomla User Object
     * 
     * @return User
     */
    public static function getUser() : User {
        $user = UserService::getUser();
        return $user;
    }
    
    /**
     * Function that determines if a sepcific user can EDIT a team.  the context MUST contain a teamid.
     *
     * @param array
     * @return boolean
     */
    public static function canEditTeam(array $context) : bool {
        
        if (isset($context['teamid'])) {
            $teamid = (int) ($context['teamid'] ?? 0);
            if ($teamid <= 0) {
                return false;
            }
        } else {
            return false;
        }
        $ownerid = isset($context['ownerid']) ? (int) $context['ownerid'] : null;
        $programid = isset($context['programid']) ? (int) $context['programid'] : (int) TeamService::getMostRecentProgramId($teamid);
        
        // Check to see if FRONT END ADMINISTRATIN is enabled.  Prevent all
        // users from editing items on the front end if disabled. League
        // Administrators can still log into the backend and make necessary changes.
        $params = ComponentHelper::getParams('com_jsports');
        $frontendenabled = $params->get('frontend_admin');
   
        
        // If front-end adminstration is turned off, return FASLE;
        if (!$frontendenabled) {
            return false;
        }
        
        // Get current user
        $user = SecurityService::getUser();
        
        // If the user is a GUEST, return FALSE
        if ($user->guest) {
            return false;
        }
        // If the user is a "super user" or "administrator" immediately grant them access
        if (SecurityService::isAdmin()) {
            return true;
        }
        
        if (is_null($ownerid)) {
            $svc = new TeamService();
            $team = $svc->getItem($teamid);
            if (!$team) {
                return false;
            }
            if ($team->id == 0) {
                return false;
            }
            
            $ownerid = (int) $team->ownerid;
        }
        
        if ((int) $ownerid === (int) $user->id) {
            return true;
        }
        
        // Check to see if user is listed on the Staff Rosters of a team.

        if (UserService::isTeamAdmin($teamid, $programid, $user->id)){
            return true;
        }
        return false;
        
    }
    
    /**
     * This function verifies that a specific user can EDIT a team's roster.  Additional
     * business rules can be added here. Current business rules prohibit a team roster
     * from being edited if the rosters are "locked" (set at the program level) and
     * if the program/season is currently CLOSED.  
     * 
     * These rules should prohibit a coach who had been previously tied to a team from editing
     * that same team's roster in another season in case they were removed from thier staff
     * roster.
     *
     * @param number $teamid
     * @param number $programid
     * @return boolean
     */
    public static function canEditTeamRoster(int $teamid, int $programid) : bool {
        
        // If the user is a "super user" or "administrator" immediately grant them access
        if (SecurityService::isAdmin()) {
            return true;
        }

        $pgm = ProgramsService::getItem($programid);
        
        if (empty($pgm->id) || $pgm->rosterslocked) {
            return false;
        }
        
        // Rosters for closed programs cannot be edited - Front End business rule.
        // No closed programs can have rosters edited.  Admins are required to change from the backend.
        if ($pgm->status == 'C') {
            return false;
        }
        
        // canEditTeam looks up the team's owner and its staff admins for this program.
        return SecurityService::canEditTeam(array('teamid' => $teamid, 'programid' => $programid));
    }
    
    /**
     * This function verifies that a specific user can EDIT a team's schedule.
     * Additional business rules can be added here.
     *

     * @param number $teamid
     * @param number $programid
     * @return boolean
     */
    public static function canEditTeamSchedule(int $teamid, int $programid) : bool {

        // If the user is a "super user" or "administrator" immediately grant them access
        if (SecurityService::isAdmin()) {
            return true;
        }
            
        $divisionid = TeamService::getTeamDivisionId($teamid, $programid);
        $division = $divisionid ? DivisionService::getItem($divisionid) : null;
        if (!$division) {
            return false;
        }
        
        // If the league manages the schedule for a divsion, then return false
        // regardless if the user owns the team profile.
        if ($division->leaguemanaged) {
            return false;
        }
        
        $pgm = ProgramsService::getItem($programid);
        if (empty($pgm->id) || $pgm->status == "C") {
            return false;
        }
        
        // canEditTeam looks up the team's owner and its staff admins for this program.
        return SecurityService::canEditTeam(array('teamid' => $teamid, 'programid' => $programid));
        
    }
    
    /**
     *
     * @param number $teamid
     * @param GamesTable $item         
     */
    public static function canEditGame(int $teamid, object $item) : bool {
        
        // Get current user
        $user = SecurityService::getUser();
        
        // If the user is a GUEST, return FALSE
        if ($user->guest) {
            return false;
        }
        
        // If the user is a "super user" or "administrator" immediately grant them access
        if (SecurityService::isAdmin()) {
            return true;
        }
        
        $teamAdmin = UserService::isTeamAdmin($teamid, $item->programid, $user->id);
        if (!$teamAdmin) {
            return false;
        }
        
            if ($teamid != $item->hometeamid) {
                return false;
            }
            
        if ($item->gamestatus === 'C') {
            return false;
        }
        
        return true;
    }
    
    
    /**
     * This function will return a boolean if the frontend administration is
     * Enabled or Disable.  If disabled, an authorized user will not be
     * presented a menu of functions for managing a team profile.
     *
     * @return boolean
     */
    public static function frontEndAdminEnabled() : bool {
        $params = ComponentHelper::getParams('com_jsports');
        return (bool) $params->get('frontend_admin');
    }

    
    /**
     * This function returns a boolean if the user has been granted ADMIN permissions
     * within the component.  This is beyond any type of admin role that was granted
     * to an individual via the Team Profile owner id attribute or via the staff roster.
     *
     * @return boolean
     */
    public static function isAdmin() : bool {
        // Get current user
        $user = SecurityService::getUser();
        
        // Chekcs to  see if the user is in an ADMINISTRATOR ROLE.
        if ($user->authorise('core.jsports.admin','com_jsports')) {
            return true;
        }

        if ($user->authorise('core.admin','com_jsports')) {
            return true;
        }
        
        return false;
    }
    
    
    /**
     * This function returns a boolean if the specific user is a "coach".  Coach, in this context, is 
     * any user who is assigned as owner of a team or part of their staff.
     * @return boolean
     */
    public static function isCoach() : bool {
        
        $user = SecurityService::getUser();
        
        // If the current user a guest, return false
        if ($user->guest) {
            return false;
        }
        
        // If the user is assigned with ADMINISTRATOR permissions, then yes.
        if (SecurityService::isAdmin()) {
            return true;
        }
        // If the user is assigned "ownership" of a profile, then YES.
        $teams = UserService::getUserteams($user->id);
        if (count($teams)>0) {
            return true;
        }
        
        return false;
    }
    
    
    /**
     * This function will check to see if a specific user can view another teams roster.  the general
     * rule is that they CANNOT unless they are an admin or within the same age group.
     * 
     * @param number $teamid
     * @param number $divisionid
     * @return boolean
     */
    public static function canViewTeamRoster(int $teamid, int $divisionid = 0) : bool {
        
        $retval= false;
        
        $user = SecurityService::getUser();
        
        if ($user->guest) {
            return false;
        }
        
        // 2024-03-11 - added to allow all league admins to view roster.
        if (SecurityService::isAdmin()) {
            return true;
        }
        
        $division = DivisionService::getItem($divisionid);
        if (!$division) {
            return false;
        }
        $allowed_agegroups = UserService::getAssignedAgeGroups();
        
        foreach ($allowed_agegroups as $item) {
            if ($item->agegroup == $division->agegroup) {
                $retval = true;
            }
        }
        
        return $retval;
    }
    
    
    /**
     * This function determines if a user can edit a specific team bulletin.
     * 
     * @param int $teamid
     * @return boolean
     */
    public static function canEditTeamBulletins(int $teamid) : bool {
        $retval = false;
        $user = SecurityService::getUser();
        
        // If the current user a guest, return false
        if ($user->guest) {
            return false;
        }
        
        // If the user is assigned with ADMINISTRATOR permissions, then yes.
        if (SecurityService::isAdmin()) {
            return true;
        }
        $teamids = UserService::getUserTeamIds($user->id);
        if (in_array($teamid, $teamids, true)) {
            return true;
        }
        
        return $retval;
    }
    
    public static function canManageBulletins() : bool {

        $user = SecurityService::getUser();
        
        // If the current user a guest, return false
        if ($user->guest) {
            return false;
        }
        
        // If the user is assigned with ADMINISTRATOR permissions, then yes.
        if (SecurityService::isAdmin()) {
            return true;
        }
        
        $teams = UserService::getUserActiveTeams();
        if ($teams) {
            return true;
        }
        
        if ($user->authorise('core.jsports.bulletins.manage', 'com_jsports'))
        {
            return true;
        }
        
        return false;
    }


    
    public static function canPostGameScore(int $teamid, int $programid) : bool {
        
        // If the user is a "super user" or "administrator" immediately grant them access
        if (SecurityService::isAdmin()) {
            return true;
        }
        
        // If program/season is closed, no game scores can be posted.
        $pgm = ProgramsService::getItem($programid);
        if (empty($pgm->id) || $pgm->status == 'C') {
            return false;
        }
        
        // Either the owner of the team or one of its staff admins for the program.
        $user = SecurityService::getUser();
        return !$user->guest && UserService::isTeamAdmin($teamid, $programid, $user->id);
    }
    
    /**
     * Either team in a game can post its score.  Once the score is posted, the game is
     * completed and an administrator must reset it before it can be posted again.
     *
     * @param object $game  Game record from the DATABASE, never from submitted values.
     * @return boolean
     */
    public static function canPostScoreForGame(object $game) : bool {
        
        if (SecurityService::isAdmin()) {
            return true;
        }
        
        if ($game->gamestatus === 'C') {
            return false;
        }
        
        $teamids = array_unique(array_map('intval',
            array($game->teamid, $game->opponentid, $game->hometeamid, $game->awayteamid)));
        
        foreach ($teamids as $teamid) {
            if ($teamid > 0 && SecurityService::canPostGameScore($teamid, (int) $game->programid)) {
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * Can the user change or delete an existing game?  These are the same two checks the
     * schedule page uses to show the Edit and Delete buttons.
     *
     * @param object $game  Game record from the DATABASE, never from submitted values.
     * @return boolean
     */
    public static function canManageGame(object $game) : bool {
        
        $hometeamid = (int) $game->hometeamid;
        
        return SecurityService::canEditGame($hometeamid, $game)
            && SecurityService::canEditTeamSchedule($hometeamid, (int) $game->programid);
    }
    
    /**
     * Only the team's current owner or a league administrator can change the owner.  Staff
     * admins can do everything else the owner can.
     *
     * @param int $teamid
     * @return boolean
     */
    public static function canChangeTeamOwner(int $teamid) : bool {
        
        if (SecurityService::isAdmin()) {
            return true;
        }
        
        $user = SecurityService::getUser();
        $team = $teamid > 0 ? TeamService::getItem($teamid) : null;
        
        return !$user->guest && $team && (int) $team->ownerid === (int) $user->id;
    }
    
    /**
     * Any registered (logged in) user can post a bulletin.  Bulletins aren't tied to a team,
     * but if one names a team, the user has to be associated with that team.
     *
     * @param int $teamid  0 when the bulletin isn't tied to a team.
     * @return boolean
     */
    public static function canCreateBulletin(int $teamid = 0) : bool {
        return !SecurityService::getUser()->guest
            && ($teamid === 0 || SecurityService::canEditTeamBulletins($teamid));
    }
    
    /**
     * Only the person who posted a bulletin or a league administrator can change or delete it.
     * The "manage bulletins" permission is deliberately not enough, because it can be given to
     * all registered users so they can post.
     *
     * @param object $bulletin  Bulletin record from the DATABASE, never from submitted values.
     * @return boolean
     */
    public static function canEditBulletin(object $bulletin) : bool {
        
        $user = SecurityService::getUser();
        
        if ($user->guest) {
            return false;
        }
        
        return SecurityService::isAdmin() || (int) $bulletin->ownerid === (int) $user->id;
    }
    
    /**
     * Stops an edit screen from being displayed when the user isn't authorized.  Guests are sent
     * to the login page (and back again once they log in).  Everyone else is sent to
     * the current program's summary page with a message.
     *
     * @param bool $allowed
     */
    public static function requireAccess(bool $allowed) : void {
        
        if ($allowed) {
            return;
        }
        
        $app = Factory::getApplication();
        
        if (SecurityService::getUser()->guest) {
            $app->enqueueMessage(Text::_('COM_JSPORTS_LOGIN_REQUIRED'), 'warning');
            $url = 'index.php?option=com_users&view=login&return=' . urlencode(base64_encode(Uri::getInstance()->toString()));
        } else {
            $app->enqueueMessage(Text::_('COM_JSPORTS_NOT_AUTHORIZED_PAGE'), 'error');
            // With no programid, the program summary shows the current (most recent) program.
            $url = 'index.php?option=com_jsports&view=programsummary';
        }
        
        // redirect() ends the request, so nothing after this call runs.
        $app->redirect(Route::_($url, false));
    }    
    
    public static function authenticate(string $username, string $password): array
    {
        $app = Factory::getApplication();
        $authenticate = Authentication::getInstance();
        
        $credentials = [
            'username' => $username,
            'password' => $password,
        ];
        
        $options = [
            'action' => 'core.login.site',
        ];
        
        $response = $authenticate->authenticate($credentials, $options);
        
        if ($response->status === Authentication::STATUS_SUCCESS) {
            return [
                'success' => true,
                'message' => Text::_('JLIB_LOGIN_AUTHENTICATE'),
                'user_id' => (int) $response->username, // note: see caveat below
            ];
        }
        
        return [
            'success' => false,
            'message' => $response->error_message ?: Text::_('JGLOBAL_AUTH_FAIL'),
        ];
    }
    
    
}


