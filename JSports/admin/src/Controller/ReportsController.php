<?php   
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace FP4P\Component\JSports\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Factory;
use FP4P\Component\JSports\Site\Reports\HeadToHead;
use FP4P\Component\JSports\Site\Reports\NoRosterReport;
use FP4P\Component\JSports\Site\Reports\ReportFactory;
use FP4P\Component\JSports\Site\Reports\TeamHistory;

class ReportsController extends BaseController
{
    
    /**
     * This function generates the output for the AJAX request.
     */
    public function ajaxPreview()
    {
        $app = Factory::getApplication();
        
        // CSRF check (POST)
        $this->checkToken('post');
        
        $model = $this->getModel('Reports', 'Administrator', ['ignore_request' => false]);      
        
        $viewmode   = $app->getInput()->getCmd('viewmode', 'summary');
        $programid  = $app->getInput()->getCmd('programid', 0);
        $format     = $app->getInput()->getCmd('rformat', 'html');
        
        $context = [];
        $context['reportname'] = $viewmode;
        $context['format'] = $format;
        $context['filters']['programid'] = $programid;
        $context['filters']['priorprogramid'] = $app->getInput()->getInt('priorprogramid', 0);
        $context['filters']['agegroup'] = $app->getInput()->getInt('agegroup', 0);
        $context['filters']['teamid'] = $app->getInput()->getInt('teamid', 0);
        $context['filters']['scope'] = $app->getInput()->getCmd('scope', 'all');
               
        $report = ReportFactory::create($viewmode);
        $report->setContext($context);
        echo $report->render();
        
        $app->close();
    }

    /**
     * AJAX: returns <option> tags for the age groups used by the selected program's divisions.
     * Used by the "Team History by Age Group" report filter.
     */
    public function ageGroups()
    {
        $app = Factory::getApplication();

        $this->checkToken('get');

        $programid = $app->getInput()->getInt('programid', 0);

        $options = '<option value="0">(All age groups)</option>';
        foreach (TeamHistory::getAgeGroups($programid) as $ag) {
            $options .= '<option value="' . $ag . '">' . $ag . '</option>';
        }

        $app->setHeader('Content-Type', 'text/html; charset=utf-8', true);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0', true);
        echo $options;

        $app->close();
    }

    /**
     * AJAX: returns <option> tags for the teams in the selected program and division.
     * Used by the "Head to Head" report filter.
     */
    public function divisionTeams()
    {
        $app = Factory::getApplication();

        $this->checkToken('post');

        $programid  = $app->getInput()->getInt('programid', 0);
        $divisionid = $app->getInput()->getInt('divisionid', 0);

        $options = '<option value="">-- Select Team --</option>';
        foreach (HeadToHead::getTeams($programid, $divisionid) as $team) {
            $options .= '<option value="' . (int) $team->id . '">'
                . htmlspecialchars($team->name, ENT_QUOTES, 'UTF-8') . '</option>';
        }

        echo $options;

        $app->close();
    }

    /**
     * This function is NOT needed due to refactoring a each report object will handle the rendering of the output.
     * 
     * @deprecated
     * @param mixed $context
     * @return string 
     */
    protected function renderReport($context)
    {
        
        $filters = $context['filters'];
        
        $report = new NoRosterReport($filters);
        
        if ($context['format'] === "csv") {
            return $report->toCSV();
        } else {
            return $report->toHtml();
        }
    }
    
    /**
     * This function will handle the export capability of of the report to a CSV format.
     */
    public function export() {
        $app = Factory::getApplication();

        $viewmode   = $app->getInput()->getCmd('viewmode', 'summary');
        $programid  = $app->getInput()->getCmd('programid', 0);
        $format     = $app->getInput()->getCmd('rformat', 'html');
        
        $context = [];
        $context['reportname'] = $viewmode;
        $context['format'] = $format;
        $context['filters']['programid'] = $programid;
        $context['filters']['priorprogramid'] = $app->getInput()->getInt('priorprogramid', 0);
        $context['filters']['agegroup'] = $app->getInput()->getInt('agegroup', 0);
        $context['filters']['teamid'] = $app->getInput()->getInt('teamid', 0);
        $context['filters']['scope'] = $app->getInput()->getCmd('scope', 'all');

        $filters = $context['filters'];
        
        $report = ReportFactory::create($viewmode);
        $report->setContext($context);
        
        $outputfn = preg_replace('/\s+/', '', $report->getName());
        $rows = $report->getData(); // or $db->loadObjectList()
        
        if (empty($rows)) {
            throw new \Exception('No data to export');
        }
        
        // Force download
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="'. $outputfn . '.csv"');
        header('Pragma: no-cache');
        header('Expires: 0');
        $output = fopen('php://output', 'w');
        
        // Write CSV header from first object
        fputcsv($output, array_keys(get_object_vars($rows[0])));
        
        // Write rows
        foreach ($rows as $row) {
            fputcsv($output, get_object_vars($row));
        }
        
        fclose($output);
        
        $app->close();
    }
}
