<?php
/**
 * @package     JSports.Administrator
 * @subpackage  com_jsports
 * @copyright   Copyright (C) 2023-2026 Chris Strieter
 * @license     GNU/GPLv2 or later, see http://www.gnu.org/licenses/gpl-2.0.html
 */
namespace FP4P\Component\JSports\Administrator\Model;

defined('_JEXEC') or die;

use FP4P\Component\JSports\Administrator\Helpers\ReferenceTables;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

/**
 * Lists the records of the reference table named in the "table" request value.
 */
class ReftablesModel extends ListModel
{
    /**
     * Definition of the current table
     *
     * @var  array
     */
    protected $definition;

    public function __construct($config = [])
    {
        $name = Factory::getApplication()->getInput()->getCmd('table', ReferenceTables::DEFAULT_TABLE);

        $this->definition = ReferenceTables::get($name);

        // Search, sort and page position are remembered separately for each table
        $this->context = 'com_jsports.reftables.' . $name;

        $config['filter_fields'] = array_merge(array_keys($this->definition['columns']), ['published', 'groupcode']);

        parent::__construct($config);
    }

    public function getDefinition(): array
    {
        return $this->definition;
    }

    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering ?? $this->definition['order'], $direction ?? 'ASC');
    }

    protected function getStoreId($id = '')
    {
        $id .= ':' . $this->definition['name'];
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.published');
        $id .= ':' . $this->getState('filter.groupcode');

        return parent::getStoreId($id);
    }

    /**
     * Remove the filters that do not apply to this table and fill in its sort options.
     */
    public function getFilterForm($data = [], $loadData = true)
    {
        $form = parent::getFilterForm($data, $loadData);

        if (!$form) {
            return $form;
        }

        if (!$this->definition['published']) {
            $form->removeField('published', 'filter');
        }

        if ($this->definition['parent'] !== 'groupcode') {
            $form->removeField('groupcode', 'filter');
        }

        $sort = $form->getField('fullordering', 'list');

        foreach ($this->definition['columns'] as $column => [$label]) {
            foreach (['ASC' => 'JGLOBAL_ORDER_ASCENDING', 'DESC' => 'JGLOBAL_ORDER_DESCENDING'] as $dir => $text) {
                $sort->addOption(Text::_($label) . ' - ' . Text::_($text), ['value' => $column . ' ' . $dir]);
            }
        }

        return $form;
    }

    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->from($db->quoteName($this->definition['table'], 'a'));

        foreach ($this->definition['select'] as $alias => $expression) {
            $query->select($expression . ' AS ' . $db->quoteName($alias));
        }

        $published = (string) $this->getState('filter.published');

        if ($this->definition['published'] && is_numeric($published)) {
            $published = (int) $published;
            $query->where('COALESCE(' . $db->quoteName('a.published') . ', 0) = :published')
                ->bind(':published', $published, ParameterType::INTEGER);
        }

        $parent = $this->definition['parent'];

        if ($parent !== null) {
            $value = (string) $this->getState('filter.' . $parent);

            if ($value !== '') {
                $query->where($db->quoteName('a.' . $parent) . ' = :parent')
                    ->bind(':parent', $value);
            }
        }

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $search = '%' . $search . '%';
            $where  = [];
            $names  = [];

            foreach ($this->definition['search'] as $i => $column) {
                $names[] = ':search' . $i;
                $where[] = $db->quoteName('a.' . $column) . ' LIKE :search' . $i;
            }

            $query->where('(' . implode(' OR ', $where) . ')')
                ->bind($names, $search);
        }

        // populateState() only lets through columns in filter_fields
        $column    = $this->getState('list.ordering');
        $column    = isset($this->definition['columns'][$column]) ? $column : $this->definition['order'];
        $direction = strtoupper((string) $this->getState('list.direction')) === 'DESC' ? 'DESC' : 'ASC';

        $query->order($db->quoteName($column) . ' ' . $direction);

        return $query;
    }
}
