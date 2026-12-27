<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Reports;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class CampaignsclickReport extends AbstractReport
{
    private $programid;

    public function __construct() {
        $this->setName("Campaigns Click Report");
        $this->setLayout("reports.campaignsclick");
    }
    
    
    public function getData() : array {
         
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        
        $query = $db->getQuery(true);

        $query
        ->select([
            $db->quoteName('c') . '.*',
            $db->quoteName('s.name', 'sponsorname')
        ])
        ->from($db->quoteName('#__jsports_campaigns', 'c'))
        ->join(
            'INNER',
            $db->quoteName('#__jsports_sponsors', 's')
            . ' ON ' . $db->quoteName('c.sponsorid') . ' = ' . $db->quoteName('s.id')
            );
        
        $query->order($db->quoteName('s.name'));
        
        $db->setQuery($query);
                
        return $db->loadObjectList();
    }
    
    public function setContext(array $context) : void
    {

        $this->filters      = $context['filters'];
        $this->format       = isset($context['format']) ? $context['format'] : 0;
        
    }


    
}

