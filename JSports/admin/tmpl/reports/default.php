<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.core');
HTMLHelper::_('behavior.keepalive');

$app   = Factory::getApplication();
$token = $app->getFormToken();

?>

<form action="<?php echo Route::_('index.php?option=com_jsports&view=reports'); ?>" method="post" name="adminForm" id="adminForm">

<div class="container-fluid">

    <h3>League Reports</h3>

    <div class="row g-3 align-items-end mb-3">

        <!-- Report -->
        <div class="col-auto">
            <label class="form-label">Select Report</label>
            <select id="viewmode" class="form-select">
                <option value="gamescores">Games - List of Game Scores</option>
                <option value="registrationlist">Registration - List Registrations</option>
                <option value="noroster">Roster - Teams with NO Roster</option>
                <option value="duplicateplayers">Roster - Possible Duplicate Players</option>
                <option value="rundifferential">Run Differential By Division</option>
                <option value="divisionbalance">Divisions - Balance Check (uses prior season)</option>
                <option value="sponsorshipclick">Sponsorship Click Report</option>
                <option value="campaignsclick">Campaigns Click Report</option>
            </select>
        </div>
        
        <!-- Program -->
        <div class="col-auto">
            <label class="form-label">Program</label>
            <select id="programid" class="form-select">
                <?php 
                    //foreach ($programs as $id => $name) :
                    foreach ($this->programs as $program) :
                    ?>
                    <option value="<?php echo (int) $program->id; ?>">
                        <?php echo htmlspecialchars($program->name, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Prior program (used by the Division Balance report) -->
        <div class="col-auto" id="priorprogram-wrap" style="display:none">
            <label class="form-label">Ratings From</label>
            <select id="priorprogramid" class="form-select">
                <option value="0">(Auto - most recent prior program)</option>
                <?php foreach ($this->programs as $program) : ?>
                    <option value="<?php echo (int) $program->id; ?>">
                        <?php echo htmlspecialchars($program->name, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Form -->
        <div class="col-auto">
            <label class="form-label">Format</label>
            <select id="rformat" class="form-select">
                <option value="html">Html</option>
                <option value="csv">CSV</option>
            </select>
        </div>
        
        <!-- Refresh -->
        <div class="col-auto">
            <button id="previewBtn" class="btn btn-primary">
                Run
            </button>
        </div>

    </div>

    <div id="ajax-output" class="border rounded p-3 bg-light"></div>

</div>

<script>
// Show the "Ratings From" picker only for the Division Balance report.
(function () {
    const vm = document.getElementById('viewmode');
    const toggle = () => {
        document.getElementById('priorprogram-wrap').style.display =
            vm.value === 'divisionbalance' ? '' : 'none';
    };
    vm.addEventListener('change', toggle);
    toggle();
})();

document.getElementById('previewBtn').addEventListener('click', function(e) {
    e.preventDefault();

    const programid = document.getElementById('programid').value;
    const viewmode  = document.getElementById('viewmode').value;
    const rformat   = document.getElementById('rformat').value;
    const priorprogramid = document.getElementById('priorprogramid').value;

    // CSV: do a normal navigation so Content-Disposition triggers download
    if (rformat === 'csv') {

        const params = new URLSearchParams({
            '<?php echo $token; ?>': 1,
            programid: programid,
            viewmode: viewmode,
            rformat: rformat,
            priorprogramid: priorprogramid
        });

        window.location.href =
            'index.php?option=com_jsports&task=reports.export&format=raw&' + params.toString();

        return;
    }

    // HTML preview: AJAX
    Joomla.request({
        url: 'index.php?option=com_jsports&task=reports.ajaxPreview&format=raw',
        method: 'POST',
        data: new URLSearchParams({
            '<?php echo $token; ?>': 1,
            programid: programid,
            rformat: rformat,
            viewmode: viewmode,
            priorprogramid: priorprogramid
        }).toString(),

        onSuccess: function(response) {
            document.getElementById('ajax-output').innerHTML = response;
        },

        onError: function(xhr) {
            console.log(xhr.responseText);
            alert('AJAX Error');
        }
    });
});
</script>

	<input type="hidden" name="task" value="">
	<input type="hidden" name="boxchecked" value="0">
	<?php echo HTMLHelper::_('form.token'); ?>
</form>