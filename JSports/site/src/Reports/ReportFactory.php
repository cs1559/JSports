<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */

namespace FP4P\Component\JSports\Site\Reports;

defined('_JEXEC') or die;

use InvalidArgumentException;

class ReportFactory {
    
    public static function create(string $type): Report {
        return match ($type) {
            'noroster' => new NoRosterReport(),
            'registrationlist' => new Registrationlist(),
            'duplicateplayers' => new Duplicateplayers(),
            'rundifferential' => new RunDifferential(),
            'duplicateplayersbyagegroup' => new DuplicatePlayersByAgeGroup(), 
            'sponsorshipclick' => new SponsorshipclickReport(),
            'campaignsclick' => new CampaignsclickReport(),
            'gamescores' => new Gamescores(),
            'divisionbalance' => new DivisionBalance(),
            'yearoveryear' => new YearOverYear(),
            'teamhistory' => new TeamHistory(),
            'headtohead' => new HeadToHead(),
            default => throw new InvalidArgumentException("Unknown type."),
        };
    }
}

    