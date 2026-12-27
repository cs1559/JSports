<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Events;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Site\Objects\BaseObserver;
use FP4P\Component\JSports\Site\Services\TeamService;
use FP4P\Component\JSports\Site\Services\MailService;
use FP4P\Component\JSports\Site\Services\BulletinService;
use Joomla\CMS\Component\ComponentHelper;

class BulletinObserver extends BaseObserver
{
    
    public static function onAfterBulletinSave($args) {
        
        $params =       ComponentHelper::getParams('com_jsports');
        $data           = (object) $args['data'];
        $adminemails    = (string) $params->get('adminemail');
        $orgemail       = $params->get('orgemail');
        
        $sendemails     = $params->get('bulletinapprovalemail');
        
        if (!$sendemails) {
            return true;
        }
        
        $body = "
<p>A bulletin has been created/updated and needs to be approved by the league. </p>
<p>
<strong>NOTE:  All bulletins that have been updated will no longer be visibile on the website UNTIL it has been approved.</strong>
</p>
<p>
<strong>Title: </strong> " . htmlspecialchars(BulletinService::cleanText($data->title)) . "<br/>
<strong>Content: </strong><br/>" . BulletinService::cleanContent($data->content) . "
<br/>
<strong>Updated by:</strong>: " . htmlspecialchars((string) $data->updatedby) . "<br/>
</p>
<p>
SWIBL<br/>
Email: " . $orgemail . "<br/>
</p> ";
        
        $subject = "SWIBL - Bulletin Approval Required";
 
        // One address, or several separated by commas.
        $adminrecipients = array_values(array_filter(array_map('trim', explode(',', $adminemails))));
        if (!$adminrecipients) {
            return true;
        }
        
        $svc = new MailService();
        // to, subject, body, html mode, cc
        return $svc->sendMail($adminrecipients, $subject, $body, true );

    }
    
}

