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

/**
 * This model supports methods required to enable users to register for a program from the front-end side of the JSports component.
 *
 */
class RegistrationModel extends FormModel
{
    
    /**
     * @var     RegistrationsTable  
     */
    protected $data;
    
    /**
     * @var string
     */
    protected $agreementurl = null;
    protected $registrationtemplate = 'default';
 
    
    protected function populateState()
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();
        
        $context = 'com_jsports.registration.data';
        
        
        parent::populateState();
    }
    
    
    /**
     * This function will retrieve a registration record from the database.
     * @deprecated
     * @return RegistrationsTable
     */ 
    public function getData() : RegistrationsTable {
        
    }

    /**
     * This function will retrieve a registration record from the database.
     *
     * @return RegistrationsTable
     */
   
    public function getItem(?int $id = null) : ?RegistrationsTable {
        
        $id = Factory::getApplication()->getInput()->getInt('id', 0);
        
        $svc = new RegistrationService();
        return $svc->getItem($id);
        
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
        
        $form = $this->loadForm(
            'com_jsports_form.registration.data',   // just a unique name to identify the form
            'registration',				            // the filename of the XML form definition
            // Joomla will look in the models/forms folder for this file
            array(
                'control' => 'jform',	      // the name of the array for the POST parameters
                'load_data' => $loadData	  // will be TRUE
            )
         );
                
        if (empty($form))
        {
            $errors = $this->getErrors();
            throw new \Exception(implode("\n", $errors), 500);
        }
        
        return $form;
    }
    
    /**
     * This function will load data into the form associated with the model.
     * @return array<string, mixed>
     */
    protected function loadFormData()
    {
        
        
        $app  = Factory::getApplication();
        $data = $app->getUserState('com_jsports.registration.data', []);
        
        $teamid = (int) ($data['teamid'] ?? 0);
        $team   = ($teamid > 0) ? TeamService::getItem($teamid) : null;
        
        if ($team) {
            // Returning team: prefill from the team record
            $data['teamid']       = $team->id;
            $data['teamname']     = $team->name;
            $data['name']         = $team->contactname;
            $data['email']        = $team->contactemail;
            $data['phone']        = $team->contactphone;
            $data['city']         = $team->city;
            $data['state']        = $team->state;
            $data['existingteam'] = $data['returningteam'] ?? '1';
        } else {
            // No teamid, or the team wasn't found: new team, blank values
            $data['teamid']       = 0;
            $data['teamname']     = '';
            $data['name']         = '';
            $data['email']        = '';
            $data['phone']        = '';
            $data['city']         = '';
            $data['state']        = '';
            $data['existingteam'] = 0;
        }

        
        if (empty($data)) {
            $data = $this->getItem();
        }
        
        return $data;
        
        return $data;
    }
    
    
    /**
     * This function will save/store the data captured on the Registration EDIT form and save it to the database.
     *
     * @param array<string, mixed> $data
     * @return boolean
     */
    public function save($data) {
        
        $app = Application::getInstance();
        
        
        // New (non-returning) teams get assigned to placeholder team id 0
        if (empty($data['returningteam'])) {
            $data['teamid'] = 0;
        }
        
        $table = RegistrationService::getRegistrationTable();
        
        // Set default values for certain fields
        $table->ipaddr = $_SERVER['REMOTE_ADDR'];
        $table->regdate = date("Y-m-d H:i:s");

        //@TODO Need to add code to catch any error that may exist.
        if ($table->save($data)) {
            
            return $table->id;
            
        } else {
            $errors = $table->getErrors();
            $this->setError($errors[0]);
            $app = Factory::getApplication();
            $app->enqueueMessage($errors[0],'error');
            return false;
        }
        
    }
}