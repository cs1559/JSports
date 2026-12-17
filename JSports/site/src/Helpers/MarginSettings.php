<?php
/**
 * @package     JSports.Site
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Site\Helpers;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use FP4P\Component\JSports\Site\Reports\RunDifferential;
use FP4P\Component\JSports\Site\Objects\stats\ProgramSummaryStatistics;

/**
 * Run-margin settings from the component configuration (Options > Reporting), used by the
 * Margin of Victory report and the Program Summary view:
 *
 *   blowout           a win by at least this many runs is a blowout
 *   margin_band_high  high end of the middle margin band; wins by more are the top band
 *
 * The middle band always starts at ProgramSummaryStatistics::MARGIN_BAND_LOW (2 runs), right
 * after one-run games, so the groups 1 run / 2 to high / more than high cover every decided game.
 *
 * A blank or invalid value falls back to the class constant default:
 * RunDifferential::BLOWOUT_MARGIN or ProgramSummaryStatistics::MARGIN_BAND_HIGH. The high end is
 * never below the low end of the band.
 */
class MarginSettings
{
    /** @var array<string, int>|null */
    private static ?array $values = null;

    public static function blowout() : int
    {
        return self::load()['blowout'];
    }

    public static function bandHigh() : int
    {
        return self::load()['high'];
    }

    /**
     * Validates raw configuration values. Public and free of Joomla calls so it can be tested.
     *
     * @param mixed $blowout
     * @param mixed $high
     * @return array{blowout: int, high: int}
     */
    public static function resolve($blowout, $high) : array
    {
        $blowout = self::positiveInt($blowout) ?? RunDifferential::BLOWOUT_MARGIN;
        $high    = self::positiveInt($high)    ?? ProgramSummaryStatistics::MARGIN_BAND_HIGH;

        if ($high < ProgramSummaryStatistics::MARGIN_BAND_LOW) {
            $high = ProgramSummaryStatistics::MARGIN_BAND_HIGH;
        }

        return ['blowout' => $blowout, 'high' => $high];
    }

    /** Forget the cached values (for tests). */
    public static function reset() : void
    {
        self::$values = null;
    }

    private static function load() : array
    {
        if (self::$values === null) {
            $params = ComponentHelper::getParams('com_jsports');
            self::$values = self::resolve(
                $params->get('blowout', ''),
                $params->get('margin_band_high', '')
            );
        }
        return self::$values;
    }

    /** A whole number of at least 1, or null for blank / non-numeric / zero / negative. */
    private static function positiveInt($value) : ?int
    {
        $value = trim((string) $value);
        if ($value === '' || !ctype_digit($value)) {
            return null;
        }
        $n = (int) $value;
        return $n >= 1 ? $n : null;
    }
}
