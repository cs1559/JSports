<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace FP4P\Component\JSports\Administrator\Fields;

defined('_JEXEC') or die;
    
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Form\Formhelper;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use FP4P\Component\JSports\Administrator\Helpers\Html;
use FP4P\Component\JSports\Site\Services\TeamService;
use FP4P\Component\JSports\Site\Services\DivisionService;


class TeamlistField extends ListField
{
    protected $type = 'Teamlist';
    protected $teamid = 0;
    protected $programid = 0;
    
    public function setup(\SimpleXMLElement $element, $value, $group = null)
    {
        $result = parent::setup($element, $value, $group);
        
        $form = $this->form;
        $this->teamid = $form->getValue('teamid');
        $this->programid = $form->getValue('programid');
        return $result;
        
    }
    
    protected function getOptions()
    {
        
        $options = array();
        
        if ($this->teamid == 0) {
            $options[] = HtmlHelper::_('select.option','','MISSING TEAM PARAMETER');
            return $options;
        }
        
        if ($this->programid == 0) {
            $options[] = HtmlHelper::_('select.option','','MISSING PROGRAM PARAMETER');
            return $options;
        }
        
        /* NOTE:  This list of teams will/should be filtered based on the division ID assocaited with the team id passed into this field */
        
        $teams = TeamService::getTeamList($this->teamid, $this->programid);
        
        $options[] = HtmlHelper::_('select.option',"0","-- Select Team --");
        
        /* Load the dropdown with teams from their assigned division */
        foreach ($teams as $item) {
            $text = $item['teamname'] . ' (' . $item['contactname'] . ')';
            $options[] = HtmlHelper::_('select.option',$item['teamid'],$text);
        }
        
        $divisionid = TeamService::getTeamDivisionId($this->teamid, $this->programid);
        $division = DivisionService::getItem($divisionid);
        
        if ($division->crossdivisional) {
        	$obj = new \stdClass();
        	$obj->value ="<OPTGROUP>";
        	$obj->text="Outside Divisions";
       		$options[] = $obj;

       		
       		// get divisions within age group.
       		$divisions = DivisionService::getDivisionList($this->programid, $division->agegroup, $divisionid);
       		
       		// Loop through divisions
       		foreach ($divisions as $div) {
       		   // Loop through teams within the division
       		    $obj = new \stdClass();
       		    $obj->value ="<OPTGROUP>";
       		    $obj->text=$div['name'] . " Division";
       		    $options[] = $obj;
       		    
              		    
       		    $teams = Teamservice::getTeamlist2($this->programid, $div['id']);
                foreach ($teams as $item) {
                    $text = $item['teamname'] . ' (' . $item['contactname'] . ')';
                    $options[] = HtmlHelper::_('select.option',$item['teamid'],$text);
                }
                
                // "Div optgroup"
                $optGroup              = new \stdClass();
                $optGroup->value       = '</OPTGROUP>';
                $optGroup->text        = "";
                $options[] = $optGroup;
                
       		}
       		
            // "Outside divisions optgroup"
            $optGroup              = new \stdClass();
            $optGroup->value       = '</OPTGROUP>';
            $optGroup->text        = "";
            $options[] = $optGroup;
        }
        
        $options = array_merge(parent::getOptions(), $options);
        
        
        return $options;
        
    }
        

}