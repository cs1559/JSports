<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Reports;

defined('_JEXEC') or die;

use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class Registrationlist extends AbstractReport
{
    private $programid;
        
    public function __construct() {
        $this->setName("Registration List Report");
        $this->setLayout("reports.registrationlist");
    }

    
    public function getData() : array {
        
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        

        
        $query = $db->getQuery(true)
        ->select([
            $db->quoteName('teamname'),
            $db->quoteName('grouping'),
            $db->quoteName('name') . ' AS ' . $db->quoteName('coach_name'),
            $db->quoteName('address'),
            $db->quoteName('city'),
            $db->quoteName('email'),
            $db->quoteName('phone'),
            $db->quoteName('cellphone'),
            $db->quoteName('registeredby'),
            $db->quoteName('skilllevel'),
            "IF(" . $db->quoteName('playoffs') . " = 1, 'Yes', 'No') AS " . $db->quoteName('playoffs')
        ])
        ->from($db->quoteName('#__jsports_registrations'))
        ->where($db->quoteName('programid') . ' = :programid')
        ->order([
            $db->quoteName('grouping'),
            $db->quoteName('name')
        ]);
        
        $query->bind(':programid', $this->programid, ParameterType::INTEGER);
        
        $db->setQuery($query);
        return $db->loadObjectList();
        
    }
    

    
    public function setContext(array $context) : void
    {

        $this->filters      = $context['filters'];
        $this->programid    = isset($this->filters['programid']) ? $this->filters['programid'] : 0;

        $this->format       = isset($context['format']) ? $context['format'] : 0;
        
    }


    
}

