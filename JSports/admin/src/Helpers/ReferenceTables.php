<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Administrator\Helpers;

defined('_JEXEC') or die;

/**
 * Describes every table that is maintained through the "Reference Tables" section.
 *
 * To add another table:
 *   1. Add an entry to definitions() below.
 *   2. Add the edit form as admin/forms/reftable_<name>.xml.  Field names must match the column names.
 *   3. Add the language strings.
 *
 * Entry options:
 *   title, description  Language keys
 *   icon                Font Awesome class shown in the menu
 *   link                Send the user to an existing screen.  No other options are needed.
 *   table               Database table
 *   key                 Primary key column
 *   autokey             True when the key is an AUTO_INCREMENT column, false when the user enters it
 *   columns             Columns of the list: name => [label, type].  The type is "text", "yesno" or "items"
 *   select              Calculated columns for the list: name => SQL expression.  The table alias is "a"
 *   order               Default sort column
 *   search              Columns the search box looks at
 *   published           True when the table has a published column
 *   parent              Column that can be filtered on (must also be a field in filter_reftables.xml)
 *   locked              Columns that cannot be changed once the record exists, because other tables store the value
 *   unique              Columns that together must be unique
 *   json                Form fields that are stored together in one JSON column: column => [field => type]
 *   usage               Queries that count the records using a row: label => SQL.  Placeholders are column names.
 *                       A row that is in use cannot be deleted.
 */
class ReferenceTables
{
    /** The table that is shown first */
    public const DEFAULT_TABLE = 'groups';

    /**
     * Get all definitions, in menu order.
     *
     * @return  array
     */
    public static function getAll(): array
    {
        return self::definitions();
    }

    /**
     * Get the definition of one table.  Only names listed in definitions() are accepted, so a table name
     * from the request never reaches a query.
     *
     * @param   string  $name  Name of the reference table
     *
     * @return  array
     * @throws  \InvalidArgumentException
     */
    public static function get(string $name): array
    {
        $definition = self::definitions()[$name] ?? null;

        if ($definition === null || isset($definition['link'])) {
            throw new \InvalidArgumentException('Unknown reference table', 404);
        }

        return $definition + ['name' => $name, 'select' => [], 'parent' => null, 'json' => [], 'usage' => []];
    }

    private static function definitions(): array
    {
        return [
            'groups' => [
                'title'       => 'COM_JSPORTS_REFTABLE_GROUPS',
                'description' => 'COM_JSPORTS_REFTABLE_GROUPS_DESC',
                'icon'        => 'fas fa-layer-group',
                'table'       => '#__jsports_groups',
                'key'         => 'code',
                'autokey'     => false,
                'columns'     => [
                    'name'      => ['COM_JSPORTS_NAME', 'text'],
                    'code'      => ['COM_JSPORTS_REFTABLE_CODE', 'text'],
                    'itemcount' => ['COM_JSPORTS_REFTABLE_GROUPITEMS', 'items'],
                ],
                'select'      => [
                    'itemcount' => '(SELECT COUNT(*) FROM `#__jsports_groups_items` AS i WHERE i.`groupcode` = a.`code`)',
                ],
                'order'       => 'name',
                'search'      => ['name', 'code'],
                'published'   => true,
                'locked'      => ['code'],
                'unique'      => ['code'],
                'usage'       => [
                    'COM_JSPORTS_REFTABLE_USEDBY_GROUPITEMS' =>
                        'SELECT COUNT(*) FROM `#__jsports_groups_items` WHERE `groupcode` = :code',
                    'COM_JSPORTS_REFTABLE_USEDBY_PROGRAMS'   =>
                        'SELECT COUNT(*) FROM `#__jsports_programs` WHERE `groupingscode` = :code',
                ],
            ],

            'groupitems' => [
                'title'       => 'COM_JSPORTS_REFTABLE_GROUPITEMS',
                'description' => 'COM_JSPORTS_REFTABLE_GROUPITEMS_DESC',
                'icon'        => 'fas fa-list',
                'table'       => '#__jsports_groups_items',
                'key'         => 'groupid',
                'autokey'     => true,
                'columns'     => [
                    'name'      => ['COM_JSPORTS_NAME', 'text'],
                    'code'      => ['COM_JSPORTS_REFTABLE_CODE', 'text'],
                    'groupname' => ['COM_JSPORTS_GROUP', 'text'],
                    'groupid'   => ['JGRID_HEADING_ID', 'text'],
                ],
                'select'      => [
                    'groupname' => 'COALESCE((SELECT g.`name` FROM `#__jsports_groups` AS g WHERE g.`code` = a.`groupcode`), a.`groupcode`)',
                ],
                'order'       => 'groupid',
                'search'      => ['name', 'code'],
                'published'   => false,
                'parent'      => 'groupcode',
                'locked'      => ['groupcode', 'code'],
                'unique'      => ['groupcode', 'code'],
                'usage'       => [
                    'COM_JSPORTS_REFTABLE_USEDBY_REGISTRATIONS' =>
                        'SELECT COUNT(*) FROM `#__jsports_registrations` AS r'
                        . ' INNER JOIN `#__jsports_programs` AS p ON p.`id` = r.`programid`'
                        . ' WHERE r.`grouping` = :code AND p.`groupingscode` = :groupcode',
                ],
            ],

            'bulletincategories' => [
                'title'       => 'COM_JSPORTS_REFTABLE_BULLETINCATEGORIES',
                'description' => 'COM_JSPORTS_REFTABLE_BULLETINCATEGORIES_DESC',
                'icon'        => 'fas fa-bullhorn',
                'table'       => '#__jsports_bulletin_categories',
                'key'         => 'category',
                'autokey'     => false,
                'columns'     => [
                    'catdesc'      => ['COM_JSPORTS_NAME', 'text'],
                    'category'     => ['COM_JSPORTS_REFTABLE_CODE', 'text'],
                    'publicaccess' => ['COM_JSPORTS_REFTABLE_PUBLICACCESS', 'yesno'],
                ],
                'order'       => 'catdesc',
                'search'      => ['catdesc', 'category'],
                'published'   => false,
                'locked'      => ['category'],
                'unique'      => ['category'],
                'usage'       => [
                    'COM_JSPORTS_REFTABLE_USEDBY_BULLETINS' =>
                        'SELECT COUNT(*) FROM `#__jsports_bulletins` WHERE `category` = :category',
                ],
            ],

            'badgetypes' => [
                'title'       => 'COM_JSPORTS_REFTABLE_BADGETYPES',
                'description' => 'COM_JSPORTS_REFTABLE_BADGETYPES_DESC',
                'icon'        => 'fas fa-award',
                'table'       => '#__jsports_badge_types',
                'key'         => 'id',
                'autokey'     => true,
                'columns'     => [
                    'name'       => ['COM_JSPORTS_NAME', 'text'],
                    'code'       => ['COM_JSPORTS_REFTABLE_CODE', 'text'],
                    'sort_order' => ['COM_JSPORTS_REFTABLE_ORDER', 'text'],
                    'id'         => ['JGRID_HEADING_ID', 'text'],
                ],
                'order'       => 'sort_order',
                'search'      => ['name', 'code'],
                'published'   => true,
                'locked'      => ['code'],
                'unique'      => ['code'],
                'usage'       => [
                    'COM_JSPORTS_REFTABLE_USEDBY_BADGES' =>
                        'SELECT COUNT(*) FROM `#__jsports_team_badges` WHERE `badgetypeid` = :id',
                ],
            ],

            'sponsorshipplans' => [
                'title'       => 'COM_JSPORTS_REFTABLE_SPONSORSHIPPLANS',
                'description' => 'COM_JSPORTS_REFTABLE_SPONSORSHIPPLANS_DESC',
                'icon'        => 'fas fa-handshake',
                'table'       => '#__jsports_sponsorship_plans',
                'key'         => 'id',
                'autokey'     => true,
                'columns'     => [
                    'name'     => ['COM_JSPORTS_NAME', 'text'],
                    'plancode' => ['COM_JSPORTS_REFTABLE_CODE', 'text'],
                    'bolton'   => ['COM_JSPORTS_REFTABLE_BOLTON', 'yesno'],
                    'ordering' => ['COM_JSPORTS_REFTABLE_ORDER', 'text'],
                    'id'       => ['JGRID_HEADING_ID', 'text'],
                ],
                'order'       => 'ordering',
                'search'      => ['name', 'plancode'],
                'published'   => false,
                'locked'      => ['plancode'],
                'unique'      => ['plancode'],
                'json'        => [
                    'entitlements' => ['max_campaigns' => 'int', 'positions' => 'array', 'bulletins' => 'bool'],
                ],
                'usage'       => [
                    'COM_JSPORTS_REFTABLE_USEDBY_SPONSORSHIPS' =>
                        'SELECT COUNT(*) FROM `#__jsports_sponsorships` WHERE `plancode` = :plancode',
                ],
            ],

            'leagues' => [
                'title' => 'COM_JSPORTS_REFTABLE_LEAGUES',
                'icon'  => 'fas fa-university',
                'link'  => 'index.php?option=com_jsports&view=leagues',
            ],
        ];
    }
}
