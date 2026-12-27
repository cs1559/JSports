<?php   
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */


namespace FP4P\Component\JSports\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\FormModel;
use FP4P\Component\JSports\Site\Objects\Application;
use Joomla\CMS\Factory;
use FP4P\Component\JSports\Site\Services\RegistrationService;
use FP4P\Component\JSports\Administrator\Table\RegistrationsTable;
use Joomla\CMS\Form\Form;
use FP4P\Component\JSports\Site\Services\TeamService;
use FP4P\Component\JSports\Site\Services\ProgramsService;

/**
 * This model supports methods required to enable users to register for a program from the front-end side of the JSports component.
 *
 */
class RegistrationcompleteModel extends FormModel
{
    
    /**
     * @var     RegistrationsTable  
     */
    protected $data;
    protected $programname;
    
    public function getProgramName() {
        return $this->programname;
    }
        
    /**
     * This function will retrieve a registration record from the database.
     *
     * @return RegistrationsTable
     */
   
    public function getItem(?int $id = null) : ?RegistrationsTable {
        
        $id = Factory::getApplication()->getInput()->getInt('id', 0);
        
        $svc = new RegistrationService();
        $item = $svc->getItem($id);
        
        if (!$item) {
            return null;
        }
        
        $program = ProgramsService::getItem($item->programid);
        $this->programname = $program->name ?? '';
        
        return $item;
        
    }
    
    
    /**
     * This function will return an instance of the form associated with the Registration Model.
     *
     * @param array $data
     * @param boolean $loadData
     * @throws \Exception
     * @return Form
     */
    public function getForm($data = array(), $loadData = true)
    {
        
        return null;
    }
    
}