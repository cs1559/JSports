<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\Events;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Objects\Observable;
use FP4P\Component\JSports\Site\Events\GameObserver;
use FP4P\Component\JSports\Site\Events\TeamObserver;
use FP4P\Component\JSports\Site\Events\RegistrationObserver;

class EventDispatcher extends Observable
{
    protected function __construct() {
        parent::__construct();
    }
    
    public static function getInstance() {
        static $instance;
        if (!is_object( $instance )) {
            $instance = new EventDispatcher();
            $obs = new GameObserver();
            $instance->attach($obs);
            
            $obs1 = new RegistrationObserver();
            $instance->attach($obs1);
            
            $obs2 = new TeamObserver();
            $instance->attach($obs2);
            
            $obs3 = new BulletinObserver();
            $instance->attach($obs3);
        }
        return $instance;
    }
    
}

