<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 * @todo        check to see if this is used
 */
namespace FP4P\Component\JSports\Site\Sponsors;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\Folder;
use FP4P\Component\JSports\Site\Ads\Ad;
use FP4P\Component\JSports\Site\Helpers\SponsorHelper;
use FP4P\Component\JSports\Site\Services\CampaignService;
use Joomla\CMS\Router\Route;


class Sponsor extends Ad
{
    /** var int $id */
    public $name = '';
    public $address1 = '';
    public $address2 = '';
    public $city = '';
    public $state = '';
    public $zipcode = '';
    public $alias = '';
    public $email = '';
    public $contactname = '';
    public $contactemail = '';
    public $contactphone = '';
    public $website = '';
    public $slogan = '';
    public $logo = '';
    public $description = '';
    public $sponsorshipid = 0;
    public $startdate = '';
    public $enddate = '';
    public $plancode = '';
    
    public function __construct() {
        $this->type="Sponsor";
    }
    
    public function getLayout() {
        return 'sponsor';
    }
    
}

