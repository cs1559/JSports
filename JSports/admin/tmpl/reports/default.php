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

// Age groups used by each program's published divisions (for the Team History report).
$db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
$agQuery = $db->getQuery(true)
    ->select('DISTINCT ' . $db->quoteName('programid') . ', ' . $db->quoteName('agegroup'))
    ->from($db->quoteName('#__jsports_divisions'))
    ->where($db->quoteName('published') . ' = 1')
    ->where($db->quoteName('agegroup') . ' IS NOT NULL')
    ->where($db->quoteName('agegroup') . ' > 0')
    ->order([$db->quoteName('programid'), $db->quoteName('agegroup')]);
$db->setQuery($agQuery);
$ageGroups = [];
foreach ($db->loadAssocList() as $r) {
    $ageGroups[(int) $r['programid']][] = (int) $r['agegroup'];
}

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
                <option value="duplicateplayersbyagegroup">Roster - Possible Duplicate Players by Age Group</option>
                <option value="rundifferential">Games - Margin of Victory by Division</option>
                <option value="divisionbalance">Divisions - Balance Check (uses prior season)</option>
                <option value="yearoveryear">Teams - Year Over Year by Age Group</option>
                <option value="teamhistory">Teams - Team History</option>
                <option value="headtohead">Teams - Head to Head</option>
                <option value="sponsorshipclick">Sponsorship Click Report</option>
                <option value="campaignsclick">Campaigns Click Report</option>
            </select>
        </div>
        
        <!-- Program -->
        <div class="col-auto">
            <label class="form-label">Program</label>
            <select id="programid" class="form-select">
                <?php 
                    foreach ($this->programs as $program) :
                    ?>
                    <option value="<?php echo (int) $program->id; ?>">
                        <?php echo htmlspecialchars($program->name, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <!-- Age group (used by the Team History report) -->
        <div class="col-auto" id="agegroup-wrap" style="display:none">
            <label class="form-label">Age Group</label>
            <select id="agegroup" class="form-select">
                <option value="">-- Select Age Group --</option>
            </select>
        </div>

        <!-- Division and team (used by the Head to Head report) -->
        <div class="col-auto" id="division-wrap" style="display:none">
            <label class="form-label" for="divisionid">Division</label>
            <select id="divisionid" class="form-select">
                <option value="">-- Select Division --</option>
            </select>
        </div>
        <div class="col-auto" id="team-wrap" style="display:none">
            <label class="form-label" for="teamid">Team</label>
            <select id="teamid" class="form-select">
                <option value="">-- Select Team --</option>
            </select>
        </div>

        <!-- Which games to count (used by the Head to Head report) -->
        <div class="col-auto" id="scope-wrap" style="display:none">
            <label class="form-label" for="scope">Games From</label>
            <select id="scope" class="form-select">
                <option value="all">All programs</option>
                <option value="program">Selected program only</option>
            </select>
        </div>

        <!-- Prior program (used by the Division Balance report) -->
        <div class="col-auto" id="priorprogram-wrap" style="display:none">
            <label class="form-label" id="priorprogram-label">Ratings From</label>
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
// Show the prior-program picker for reports that compare with an earlier program,
// the age group picker for reports that need an age group, and the division and team
// pickers for reports about a single team.
(function () {
    const vm  = document.getElementById('viewmode');
    const pgm = document.getElementById('programid');
    const ag  = document.getElementById('agegroup');
    const div  = document.getElementById('divisionid');
    const team = document.getElementById('teamid');
    const needsAgeGroup = ['teamhistory'];
    const needsTeam = ['headtohead'];
    const ageGroups = <?php echo json_encode($ageGroups); ?>;

    const loadAgeGroups = () => {
        const keep = ag.value;
        ag.innerHTML = '<option value="">-- Select Age Group --</option>';
        (ageGroups[pgm.value] || []).forEach((a) => {
            const o = document.createElement('option');
            o.value = a;
            o.textContent = a;
            ag.appendChild(o);
        });
        ag.value = keep;            // keeps the choice if the new program has it
        if (ag.value !== keep) {
            ag.value = '';
        }
    };

    const post = (task, params, onSuccess) => Joomla.request({
        url: 'index.php?option=com_jsports&task=' + task + '&format=raw',
        method: 'POST',
        data: new URLSearchParams({ '<?php echo $token; ?>': 1, ...params }).toString(),
        onSuccess: onSuccess,
        onError: () => alert('AJAX Error')
    });

    // Each response is ignored if the selection changed while it was loading.
    const loadTeams = () => {
        const programid  = pgm.value;
        const divisionid = div.value;
        team.innerHTML = '<option value="">-- Select Team --</option>';
        if (!divisionid) {
            return;
        }
        post('reports.divisionTeams', { programid, divisionid }, (html) => {
            if (pgm.value === programid && div.value === divisionid) {
                team.innerHTML = html;
            }
        });
    };

    const loadDivisions = () => {
        const programid = pgm.value;
        div.innerHTML = '<option value="">-- Select Division --</option>';
        loadTeams();
        post('ajax.buildDivisionList', { programid }, (html) => {
            if (pgm.value === programid) {
                div.innerHTML = html;
                loadTeams();
            }
        });
    };

    const toggle = () => {
        const showTeam = needsTeam.includes(vm.value);
        document.getElementById('division-wrap').style.display = showTeam ? '' : 'none';
        document.getElementById('team-wrap').style.display = showTeam ? '' : 'none';
        document.getElementById('scope-wrap').style.display = showTeam ? '' : 'none';
        if (showTeam) {
            loadDivisions();
        }
        const showAg = needsAgeGroup.includes(vm.value);
        document.getElementById('agegroup-wrap').style.display = showAg ? '' : 'none';
        if (showAg) {
            loadAgeGroups();
        }
        document.getElementById('priorprogram-wrap').style.display =
            ['divisionbalance', 'yearoveryear'].includes(vm.value) ? '' : 'none';
        document.getElementById('priorprogram-label').textContent =
            vm.value === 'yearoveryear' ? 'Compare With' : 'Ratings From';
    };
    vm.addEventListener('change', toggle);
    pgm.addEventListener('change', () => {
        loadAgeGroups();
        if (needsTeam.includes(vm.value)) {
            loadDivisions();
        }
    });
    div.addEventListener('change', loadTeams);
    toggle();
})();

document.getElementById('previewBtn').addEventListener('click', function(e) {
    e.preventDefault();

    const programid = document.getElementById('programid').value;
    const viewmode  = document.getElementById('viewmode').value;
    const rformat   = document.getElementById('rformat').value;
    const priorprogramid = document.getElementById('priorprogramid').value;
    const agegroup = document.getElementById('agegroup').value;
    const teamid = document.getElementById('teamid').value;
    const scope = document.getElementById('scope').value;

    if (['teamhistory'].includes(viewmode) && !agegroup) {
        alert('Please select an age group.');
        return;
    }

    if (['headtohead'].includes(viewmode) && !teamid) {
        alert('Please select a division and team.');
        return;
    }

    // CSV: do a normal navigation so Content-Disposition triggers download
    if (rformat === 'csv') {

        const params = new URLSearchParams({
            '<?php echo $token; ?>': 1,
            programid: programid,
            viewmode: viewmode,
            rformat: rformat,
            priorprogramid: priorprogramid,
            agegroup: agegroup,
            teamid: teamid,
            scope: scope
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
            priorprogramid: priorprogramid,
            agegroup: agegroup,
            teamid: teamid,
            scope: scope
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