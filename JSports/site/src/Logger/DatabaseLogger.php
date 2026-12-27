<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Logger;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Services\UserService;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

class DatabaseLogger extends Logger 
{
    
    private function __construct() {  }
    
    static function getInstance() {
        static $instance;
        if (!is_object( $instance )) {
            $instance = new self();
         }
        return $instance;
    }
    
    public function warning($msg)
    {
        $this->write("[WARNING] " . $msg);
    }

    public function critical($msg)
    {
        $this->write($msg);
    }

    public function error($msg)
    {
        $this->write("[ERROR] " . $msg);
    }

    public function write($msg)
    {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $user = UserService::getUser();
        
        $query = $db->getQuery(true);
                
        if (!$this->isEnabled()) {
            return;
        }

        $datetime = date_create()->format('Y-m-d H:i:s');
        
        $query = $db->getQuery(true);
        $columns = array(
            'id',
            'logdate',
            'userid',
            'username',
            'msg',
        );

        /**
         * if for whatever reason the user is unknown, go ahead and populate a user name.  The assumption is that the component
         * still allows a "save" if a timeout occurs while the user is on an edit screen.  
         * 
         * NOTE:  the save functions need to be "tightened" up to check for an authenticate session before allowing a save to 
         * be performed.
         */
        if (!$user->id) {
            $userid = 0;
            $username = "No User";
        } else {
            $userid = $user->id;
            $username = $user->username;
        }
        
        $values = array(
            0,
            'CURRENT_TIMESTAMP', // teamname
            $db->quote($userid), // alias
            $db->quote($username), // city
            $db->quote($msg), // state
        );
        
        $query->insert($db->quoteName('#__jsports_action_logs'))
        ->columns($db->quoteName($columns))
        ->values(implode(',', $values));
        
        $db->setQuery($query);
        $db->execute();
        
        
    }
    
    public function debug($msg) {
        if ($this->getLevel() > 2) {
            $this->write("[DEBUG] " . $msg);
        }
        return;
    }

    
    public function writeObject($obj) {
        
    }
    
    public function info($msg)
    {
        $this->write("[INFO] " . $msg);
    }

    public function custom($tag, $msg)
    {
        $this->write("[" . strtoupper($tag) . "] " . $msg);
    }
    
    
    public function data($msg)
    {
        $this->write("[DATA] " . $msg);
    }
    
    public function system($msg)
    {
        $this->write("[SYSTEM] " . $msg);
    }

}
