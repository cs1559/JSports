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
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;

/**
 * Reads and writes one record of the reference table named in the "table" request value.
 *
 * This does not extend AdminModel because AdminModel converts every key to an integer, and some of
 * these tables have a text code as the primary key.
 */
class ReftableModel extends FormModel
{
    /**
     * Definition of the current table
     *
     * @var  array
     */
    protected $definition;

    public function __construct($config = [], $factory = null, $formFactory = null)
    {
        parent::__construct($config, $factory, $formFactory);

        $name = Factory::getApplication()->getInput()->getCmd('table', ReferenceTables::DEFAULT_TABLE);

        $this->definition = ReferenceTables::get($name);
    }

    public function getDefinition(): array
    {
        return $this->definition;
    }

    /**
     * User state that keeps the entered values when a save fails.
     */
    public function getDataContext(): string
    {
        return 'com_jsports.edit.reftable.' . $this->definition['name'] . '.data';
    }

    /**
     * Get one record, or null when it does not exist.
     *
     * @param   string|null  $key  Primary key.  Defaults to the "key" request value.
     *
     * @return  object|null
     */
    public function getItem(?string $key = null): ?object
    {
        $key ??= Factory::getApplication()->getInput()->getString('key', '');

        if ($key === '') {
            return null;
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName($this->definition['table']))
            ->where($db->quoteName($this->definition['key']) . ' = :key')
            ->bind(':key', $key);

        return $db->setQuery($query)->loadObject() ?: null;
    }

    public function getForm($data = [], $loadData = true)
    {
        $name = $this->definition['name'];
        $form = $this->loadForm(
            'com_jsports.reftable.' . $name,
            'reftable_' . $name,
            ['control' => 'jform', 'load_data' => $loadData]
        );

        if (!$form) {
            return false;
        }

        $item = $this->getItem();

        if ($item) {
            foreach ($this->definition['locked'] as $field) {
                $form->setFieldAttribute($field, 'readonly', 'true');
                $form->setFieldAttribute($field, 'description', 'COM_JSPORTS_REFTABLE_LOCKED_DESC');
            }
        }

        $this->keepUnlistedOptions($form, $item);

        return $form;
    }

    protected function loadFormData()
    {
        $app  = Factory::getApplication();
        $data = $app->getUserState($this->getDataContext(), []);

        if (empty($data)) {
            $item = $this->getItem();

            if ($item) {
                $data = (array) $item;

                foreach ($this->definition['json'] as $column => $fields) {
                    $data = $this->decode($data[$column] ?? null) + $data;
                }
            } elseif ($this->definition['parent'] !== null) {
                // Adding from a filtered list, so start with the same parent
                $parent  = $this->definition['parent'];
                $filters = (array) $app->getUserState('com_jsports.reftables.' . $this->definition['name'] . '.filter');
                $data    = array_filter([$parent => $filters[$parent] ?? '']);
            }
        }

        $this->preprocessData('com_jsports.reftable', $data);

        return $data;
    }

    /**
     * Save a record.
     *
     * @param   array   $data  Validated form data
     * @param   string  $key   Primary key of the record, or an empty string for a new record
     *
     * @return  string  Primary key of the saved record
     * @throws  \RuntimeException  With a message for the user
     */
    public function save(array $data, string $key): string
    {
        $def  = $this->definition;
        $item = null;

        if ($key !== '') {
            $item = $this->getItem($key);

            if (!$item) {
                throw new \RuntimeException(Text::_('COM_JSPORTS_REFTABLE_ERR_NOTFOUND'));
            }
        }

        $data = array_map(static fn ($value) => \is_string($value) ? trim($value) : $value, $data);

        $this->checkFields($data);

        // The form fields of a JSON column are stored in that column
        foreach ($def['json'] as $column => $fields) {
            $json = $this->decode($item->$column ?? null);

            foreach ($fields as $field => $type) {
                $value        = $data[$field] ?? null;
                $json[$field] = match ($type) {
                    'int'   => (int) $value,
                    'bool'  => (bool) $value,
                    'array' => array_values(array_filter((array) $value, 'strlen')),
                };
                unset($data[$field]);
            }

            $data[$column] = json_encode($json, JSON_UNESCAPED_SLASHES);
        }

        // An AUTO_INCREMENT key is never taken from the form
        if ($def['autokey']) {
            unset($data[$def['key']]);
        }

        if ($item) {
            foreach ($def['locked'] as $field) {
                unset($data[$field]);
            }

            $data[$def['key']] = $item->{$def['key']};
        } else {
            $this->checkUnique($data);
        }

        $db     = $this->getDatabase();
        $record = (object) $data;

        if ($item) {
            $db->updateObject($def['table'], $record, $def['key'], true);
        } else {
            $db->insertObject($def['table'], $record, $def['key']);
        }

        return (string) $record->{$def['key']};
    }

    /**
     * Delete a record, unless other records use it.
     *
     * @param   string  $key  Primary key
     *
     * @return  void
     * @throws  \RuntimeException  With a message for the user
     */
    public function delete(string $key): void
    {
        $item = $this->getItem($key);

        if (!$item) {
            throw new \RuntimeException(Text::_('COM_JSPORTS_REFTABLE_ERR_NOTFOUND'));
        }

        $usage = $this->getUsage($item);

        if ($usage) {
            throw new \RuntimeException(
                Text::sprintf('COM_JSPORTS_REFTABLE_ERR_INUSE', $this->getLabel($item), implode(', ', $usage))
            );
        }

        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->delete($db->quoteName($this->definition['table']))
            ->where($db->quoteName($this->definition['key']) . ' = :key')
            ->bind(':key', $key);

        $db->setQuery($query)->execute();
    }

    /**
     * Set the published state of a record.
     *
     * @param   string  $key    Primary key
     * @param   int     $state  1 or 0
     *
     * @return  void
     * @throws  \RuntimeException  With a message for the user
     */
    public function publish(string $key, int $state): void
    {
        if (!$this->definition['published'] || !$this->getItem($key)) {
            throw new \RuntimeException(Text::_('COM_JSPORTS_REFTABLE_ERR_NOTFOUND'));
        }

        $record = (object) [$this->definition['key'] => $key, 'published' => $state];

        $this->getDatabase()->updateObject($this->definition['table'], $record, $this->definition['key']);
    }

    /**
     * Describe the records that use a row, for example "3 program(s)".
     *
     * @param   object  $item  The row
     *
     * @return  string[]  Empty when the row is not in use
     */
    public function getUsage(object $item): array
    {
        $db     = $this->getDatabase();
        $result = [];

        foreach ($this->definition['usage'] as $label => $sql) {
            $query = $db->getQuery(true)->setQuery($sql);

            preg_match_all('/:(\w+)/', $sql, $matches);

            foreach (array_unique($matches[1]) as $column) {
                $query->bind(':' . $column, $item->$column);
            }

            $count = (int) $db->setQuery($query)->loadResult();

            if ($count > 0) {
                $result[] = Text::sprintf($label, $count);
            }
        }

        return $result;
    }

    /**
     * Warn about an unpublished row that is still in use.  Other forms only list published rows, so saving
     * a record that uses this one would clear the value.
     *
     * @param   string  $key  Primary key
     *
     * @return  string  Empty when there is nothing to warn about
     */
    public function getUnpublishedWarning(string $key): string
    {
        $item  = $this->getItem($key);
        $usage = $item && $this->definition['published'] && !$item->published ? $this->getUsage($item) : [];

        return $usage
            ? Text::sprintf('COM_JSPORTS_REFTABLE_WARN_UNPUBLISHED', $this->getLabel($item), implode(', ', $usage))
            : '';
    }

    /**
     * Name of a row for use in messages.
     */
    public function getLabel(object $item): string
    {
        return (string) $item->{array_key_first($this->definition['columns'])};
    }

    /**
     * Joomla only applies maxlength in the browser, and values that contain only spaces pass "required".
     */
    private function checkFields(array $data): void
    {
        foreach ($this->getForm([], false)->getFieldset() as $field) {
            $value = $data[$field->fieldname] ?? '';

            if (!\is_string($value)) {
                continue;
            }

            $max   = (int) $field->getAttribute('maxlength');
            $label = Text::_($field->getAttribute('label'));

            if ($max > 0 && mb_strlen($value) > $max) {
                throw new \RuntimeException(Text::sprintf('COM_JSPORTS_REFTABLE_ERR_TOOLONG', $label, $max));
            }

            if ($field->required && $value === '' && \array_key_exists($field->fieldname, $data)) {
                throw new \RuntimeException(Text::sprintf('COM_JSPORTS_REFTABLE_ERR_REQUIRED', $label));
            }
        }
    }

    private function checkUnique(array $data): void
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName($this->definition['table']));

        foreach ($this->definition['unique'] as $column) {
            $query->where($db->quoteName($column) . ' = :' . $column)
                ->bind(':' . $column, $data[$column]);
        }

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            $code = $data[$this->definition['unique'][array_key_last($this->definition['unique'])]];

            throw new \RuntimeException(Text::sprintf('COM_JSPORTS_REFTABLE_ERR_DUPLICATE', $code));
        }
    }

    private function decode(?string $json): array
    {
        $data = json_decode((string) $json, true);

        return \is_array($data) ? $data : [];
    }

    /**
     * A stored list value that is not an option of the form would silently disappear on save, so add it.
     */
    private function keepUnlistedOptions(Form $form, ?object $item): void
    {
        foreach ($this->definition['json'] as $column => $fields) {
            $stored = $this->decode($item->$column ?? null);

            foreach (array_keys($fields, 'array', true) as $name) {
                $field = $form->getField($name);
                $known = array_map(static fn ($option) => (string) $option['value'], $form->getFieldXml($name)->xpath('option'));

                foreach (array_diff((array) ($stored[$name] ?? []), $known) as $value) {
                    $field->addOption($value, ['value' => $value]);
                }
            }
        }
    }
}
