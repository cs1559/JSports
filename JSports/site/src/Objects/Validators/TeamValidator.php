<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Objects\Validators;

defined('_JEXEC') or die;
use FP4P\Component\JSports\Site\Services\TeamService;
use FP4P\Component\JSports\Site\Objects\Validators\EmailValidator;
use FP4P\Component\JSports\Site\Objects\Validators\ValidatorResponse;

use Joomla\CMS\Factory;

class TeamValidator
{
    
    public $msg = "";
    
    public function validate($id) {
        
        $team = TeamService::getItem($id);
        $emailValidator = new EmailValidator();
        
        $response = $emailValidator->validate($team->contactemail);
        $this->msg = $response->getMsg();
        return $response->isValid();
    }
    
}

