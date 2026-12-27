<?php
###############################################################################
##     Formulize - ad hoc form creation and reporting module for XOOPS       ##
##                    Copyright (c) Formulize Project												 ##
###############################################################################
##                    XOOPS - PHP Content Management System                  ##
##                       Copyright (c) 2000 XOOPS.org                        ##
##                          <http://www.xoops.org/>                          ##
###############################################################################
##  This program is free software; you can redistribute it and/or modify     ##
##  it under the terms of the GNU General Public License as published by     ##
##  the Free Software Foundation; either version 2 of the License, or        ##
##  (at your option) any later version.                                      ##
##                                                                           ##
##  You may not change or alter any portion of this comment or credits       ##
##  of supporting developers from this source code or any supporting         ##
##  source code which is considered copyrighted (c) material of the          ##
##  original comment or credit authors.                                      ##
##                                                                           ##
##  This program is distributed in the hope that it will be useful,          ##
##  but WITHOUT ANY WARRANTY; without even the implied warranty of           ##
##  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the            ##
##  GNU General Public License for more details.                             ##
##                                                                           ##
##  You should have received a copy of the GNU General Public License        ##
##  along with this program; if not, write to the Free Software              ##
##  Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307 USA ##
###############################################################################
##  Author of this file: Formulize Project  					     									 ##
##  Project: Formulize                                                       ##
###############################################################################

include_once XOOPS_ROOT_PATH . "/modules/formulize/include/formulizeConfigSyncElementValueProcessor.php";

class FormulizeConfigSync
{
	private $db;
	private $configPath;
	private $elementValueProcessor;
	private $formHandler;
	private $elementHandler;
	private $changes = [];
	private $diffLog = [];
	private $errorLog = [];
	private $deferredElementChanges = [];
	private $appliedElementChanges = [];
	private $queuedElementChanges = [];

	private $configFiles = [
		'forms' => 'forms.json'
	];

	/**
	 * Constructor
	 * @param string $configPath
	 */
	public function __construct(string $configPath)
	{
		$this->configPath = rtrim($configPath, '/');
		$this->formHandler = xoops_getmodulehandler('forms', 'formulize');
		$this->elementHandler = xoops_getmodulehandler('elements', 'formulize');
		$this->elementValueProcessor = new FormulizeConfigSyncElementValueProcessor();
		$this->initializeDatabase();
	}

	/**
	 * Initialize the database connection
	 * @return void
	 */
	private function initializeDatabase()
	{
		try {
			// @todo we should probably be usign the $xoopsDB object
			// But it's an older version of PDO which means that many
			// of the newer features we're using here will need to be
			// refactored. For now, we'll just use a new PDO object.
			$this->db = new \PDO(
				'mysql:host=' . XOOPS_DB_HOST . ';dbname=' . XOOPS_DB_NAME,
				XOOPS_DB_USER,
				XOOPS_DB_PASS,
				XOOPS_DB_OPTIONS,
			);
			$this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
			$this->db->query("SET NAMES utf8mb4");
		} catch (\PDOException $e) {
			throw new \Exception("Database connection failed: " . $e->getMessage());
		}
	}

	/**
	 * Load a configuration file
	 * @param string $filename
	 * @return array Array of configuration data
	 */
	private function loadConfigFile(string $filename): array
	{
		$filepath = XOOPS_ROOT_PATH . '/modules/formulize' . $this->configPath . '/' . $filename;
		if (!file_exists($filepath)) {
			return [];
		}

		$content = file_get_contents($filepath);
		$config = json_decode($content, true);

		if (json_last_error() !== JSON_ERROR_NONE) {
			throw new \Exception("Invalid JSON in {$filename}: " . json_last_error_msg());
		}

		return $config;
	}

	/**
	 * Load configuration data from a database table
	 * @param string $table
	 * @return array
	 */
	private function loadDatabaseConfig(string $table, string $where = ''): array
	{
		$table = $this->prefixTable($table);
		$sql = "SELECT * FROM {$table}";
		if ($where) {
			$sql .= " WHERE $where";
		}
		$stmt = $this->db->prepare($sql);
		$stmt->execute();
		$result = $stmt->fetchAll(\PDO::FETCH_ASSOC);

		// ele_delim will become the system default if it has no value, so sub that in for comparison purposes later
		// This is a stub of behaviour that could/should be expanded/generalized, and moved into the form and/or elements classes
		// knowledge and handling of the semantics of the configuration needs to exist somewhere
		if($table === $this->prefixTable('formulize')) {
			$config_handler = xoops_gethandler('config');
			$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
			foreach($result as $index => $row) {
				if(isset($row['ele_delim']) AND (is_null($row['ele_delim']) OR $row['ele_delim'] === '')) {
					$result[$index]['ele_delim'] = $formulizeConfig['delimeter'];
				}
			}
		}

		return $result;
	}

	/**
	 * Initiate the comparision between a config file and the database
	 * @return array Array of changes, log, and errors
	 */
	public function compareConfigurations(): array
	{
		$this->changes = [];
		$this->diffLog = [];
		$this->errorLog = [];

		foreach ($this->configFiles as $type => $filename) {
			$config = $this->loadConfigFile($filename);
			if (!$config) {
				continue;
			}

			// @todo additional cases for future expansion
			switch ($type) {
				case 'forms':
					$this->compareForms($config);
					break;
			}
		}

		return [
			'changes' => $this->changes,
			'log' => $this->diffLog,
			'errors' => $this->errorLog
		];
	}


	/**
	 * Compare configuration against the database for all forms
	 * @param array $config
	 * @return void
	 */
	private function compareForms(array $config): void
	{
		$formExcludedFields = ['defaultform', 'defaultlist'];
		// Load all forms from the database
		$dbForms = $this->loadDatabaseConfig('formulize_id');
		foreach ($config['forms'] as $configForm) {
			// Find the corresponding DB form and compare to the configuration
			list($dbForm, $dbOrdinal) = $this->findInArray($dbForms, 'form_handle', $configForm['form_handle']);

			// Remove elements so we can just compare the formConfig aginst the DB
			$strippedFormConfig = $this->stripArrayKey($configForm, 'elements');

			if (!$dbForm) {
				$this->addChange('forms', 'create', $strippedFormConfig['form_handle'], $strippedFormConfig);
			} else {
				$differences = $this->compareFormFields($strippedFormConfig, $dbForm, $formExcludedFields);
				if (!empty($differences)) {
					$this->addChange('forms', 'update', $strippedFormConfig['form_handle'], $strippedFormConfig, $differences);
				}
			}

			if (isset($configForm['elements'])) {
				if ($dbForm) {
					$dbElements = $this->loadDatabaseConfig('formulize', "id_form = {$dbForm['id_form']} ORDER BY ele_order ASC");
					$this->compareElements($configForm['elements'], $dbElements, $configForm['form_handle']);
				} else {
					$this->compareElements($configForm['elements'], [], $configForm['form_handle']);
				}
			}
		}

		// Check for forms in DB that are not in Config
		foreach ($dbForms as $dbForm) {
			$found = false;
			foreach ($config['forms'] as $formConfig) {
				if ($formConfig['form_handle'] === $dbForm['form_handle']) {
					$found = true;
					break;
				}
			}
			if (!$found) {
				$this->addChange('forms', 'delete', $dbForm['form_handle'], $dbForm);
				$dbElements = $this->loadDatabaseConfig('formulize', "id_form = {$dbForm['id_form']} ORDER BY ele_order ASC");
				$this->compareElements([], $dbElements, $dbForm['form_handle']);
			}
		}
	}

	/**
	 * Compare elements of a form
	 * @param array $configElements elements from the configuration
	 * @param array $dbElements elements from the database
	 * @param string $formHandle handle of the form
	 * @param bool $formExistsInDb
	 * @return void
	 */
	private function compareElements(array $configElements, array $dbElements, string $formHandle): void
	{
		$elementsAreInSameOrder = true;
		$eleOrder = 0;
		foreach ($configElements as $index => $element) {

			list($dbElement, $dbOrdinal) = $this->findInArray($dbElements, 'ele_handle', $element['ele_handle']);

			// if the element is in the same position, use the ele_order from the DB, so that this is not marked as a change
			if($elementsAreInSameOrder AND $dbElement AND $dbOrdinal === $index) {
				$eleOrder = $dbElement['ele_order'];

			// element in config is not in same position it currently has in the database (or does not exist in DB)
			// so we now increment element order from the last value it had
			} else {
				$elementsAreInSameOrder == false;
				$eleOrder = $eleOrder + 1;
			}
			$preparedElement = $this->prepareElementForDb($element, $eleOrder);
			$configMetadata = [
				'form_handle' => $formHandle,
				'data_type' => $element['metadata']['data_type']
			];

			if (!$dbElement) {
				$this->addChange('elements', 'create', $preparedElement['ele_handle'], $preparedElement, [], $configMetadata);
				continue;
			}

			$formulizeDbElement = $this->elementHandler->get($dbElement['ele_handle']);
			$formulizeDbElementDataType = $formulizeDbElement->getDataTypeInformation();

			$dbMetadata = [
				'form_handle' => $formHandle,
				'data_type' => $formulizeDbElementDataType['dataTypeCompleteString']
			];

			// Compare the element fields
			$differences = $this->compareElementFields($preparedElement, $dbElement, $configMetadata, $dbMetadata);
			if (!empty($differences)) {
				$this->addChange('elements', 'update', $preparedElement['ele_handle'], $preparedElement, $differences, $configMetadata);
			}
		}

		// Check for elements in DB that are not in JSON
		foreach ($dbElements as $dbElement) {
			$found = false;
			foreach ($configElements as $element) {
				if ($element['ele_handle'] === $dbElement['ele_handle']) {
					$found = true;
					break;
				}
			}
			if (!$found) {
				$this->addChange('elements', 'delete', $dbElement['ele_handle'], $dbElement, [], ['form_handle' => $formHandle]);
			}
		}
	}

	/**
	 * Find an item in an array by key and value
	 *
	 * @param array $array
	 * @param string $key
	 * @param mixed $value
	 * @return array An array containing the item, and the index of that item in the array
	 */
	private function findInArray(array $array, string $key, $value)
	{
		foreach ($array as $index =>$item) {
			if ($item[$key] === $value) {
				return array($item, $index);
			}
		}
		return array();
	}

	/**
	 * Generic field comparison
	 *
	 * @param array $configObject Config object
	 * @param array $dbObject Database object
	 * @param array $excludeFields
	 * @return array
	 */
	private function compareFormFields(array $configObject, array $dbObject, array $excludeFields = []): array
	{
		$differences = [];
		$dbObject = $this->prepareFormForExport($dbObject); // need to prep it same as the contents of the file would have been prepped
		foreach ($configObject as $field => $value) {
			if (in_array($field, $excludeFields)) {
				continue;
			}
			$normalizedJSONValue = $this->normalizeValue($value);
			$normalizedDBValue = $this->normalizeValue($dbObject[$field]);
			if ($normalizedJSONValue !== $normalizedDBValue AND $normalizedJSONValue != false AND $normalizedDBValue != false) {
				$differences[$field] = [
					'config_value' => json_encode($normalizedJSONValue),
					'db_value' => json_encode($normalizedDBValue)
				];
			}
		}
		return $differences;
	}

	/**
	 * Compare a Config and DB element and return the differences
	 *
	 * @param array $configElement Config element configuration
	 * @param array $dbElement Database element configuration
	 * @param array $configMetadata Metadata from the configuration
	 * @param array $dbMetadata Metadata from the database
	 * @return array
	 */
	private function compareElementFields(array $configElement, array $dbElement, array $configMetadata = [], array $dbMetadata = []): array
	{
		$differences = [];

		// Convert any dependencies in the DB element to handle references for comparison
		$dbElement = $this->elementHandler->convertDependenciesForExport($dbElement);

		foreach ($configElement as $field => $value) {
			// ele_value fields are processed differently because they are serialized
			if ($field === 'ele_value') {
				$eleValueDiff = [];
				$dbEleValue = (is_string($dbElement['ele_value']) AND $dbElement['ele_value'] !== "") ? unserialize($dbElement['ele_value']) : [];
				foreach ($value as $key => $val) {
					$normalizedJSONValue = $this->normalizeValue($val);
					$normalizedDBValue = array_key_exists($key, $dbEleValue) ? $this->normalizeValue($dbEleValue[$key]) : null;
					if (is_array($dbEleValue) AND (!array_key_exists($key, $dbEleValue) || $normalizedJSONValue !== $normalizedDBValue) AND $normalizedJSONValue != false AND $normalizedDBValue != false) {
						$db_value = array_key_exists($key, $dbEleValue) ? $dbEleValue[$key] : null;
						$readableKey = array_flip($this->elementValueProcessor->elementMapping[$configElement['ele_type']])[$key] ?? $key;
						$eleValueDiff[$readableKey] = [
							'config_value' => json_encode($val),
							'db_value' => json_encode($db_value) ?? null
						];
					}
				}
				if (!empty($eleValueDiff)) {
					$differences['ele_value'] = $eleValueDiff;
				}
			} else {
				$normalizedJSONValue = $this->normalizeValue($value);
				$normalizedDBValue = array_key_exists($field, $dbElement) ? $this->normalizeValue($dbElement[$field]) : null;
				if((!array_key_exists($field, $dbElement) || $normalizedJSONValue !== $normalizedDBValue) AND $normalizedJSONValue != false AND $normalizedDBValue != false) {
					$db_value = array_key_exists($field, $dbElement) ? $dbElement[$field] : null;
					if(is_string($dbElement[$field]) AND $dbElement[$field] !== "") {
						$unserialized = unserialize($dbElement[$field]);
						if($unserialized !== false AND is_array($unserialized)) {
							$db_value = $unserialized;
						}
					}
					$differences[$field] = [
						'config_value' => json_encode($value),
						'db_value' => json_encode($db_value) ?? null
					];
				}
			}
		}

		if ($dbMetadata['data_type'] !== $configMetadata['data_type']) {
			$differences['data_type'] = [
				'config_value' => $configMetadata['data_type'],
				'db_value' => $dbMetadata['data_type']
			];
		}

		return $differences;
	}

	/**
	 * Prepare an element for database storage
	 *
	 * @param array $element
	 * @param int $eleOrder The value to use for the ele_order field
	* @return array
	 */
	private function prepareElementForDb(array $element, int $eleOrder): array
	{
		$preparedElement = $element;
		foreach ($preparedElement as $key => $value) {
			if (is_object($value) || is_array($value)) {
				if ($key == 'ele_value') {
					$preparedElement[$key] = $this->elementValueProcessor->processElementValueForImport($element['ele_type'], $value);
				} else {
					$preparedElement[$key] = $value;
				}
			} elseif(is_string($value)) {

				// ele_delim will become the system default if it has no value, so sub that in
				if($key == 'ele_delim' AND (is_null($value) OR $value === '')) {
					$config_handler = xoops_gethandler('config');
					$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
					$preparedElement[$key] = $formulizeConfig['delimeter'];

				// if the string is a serialized array, use the unserialized array as the value
				} else {
					$unserialized = unserialize($value);
					if($unserialized !== false AND is_array($unserialized)) {
						ksort($unserialized);
						$preparedElement[$key] = $unserialized;
					}
				}

			} elseif(is_bool($value)) {
				$preparedElement[$key] = (int) $value;
			} elseif(!is_null($value)) {
				$preparedElement[$key] = (string) $value;
			}
		}
		// Remove metadata type fields
		unset($preparedElement['metadata']);
		// Add the ele_order field
		$preparedElement['ele_order'] = $eleOrder;
		return $preparedElement;
	}

	/**
	 * Add a change to the list of changes
	 *
	 * @param string $type
	 * @param string $operation
	 * @param array $data
	 * @param array $differences
	 * @return void
	 */
	private function addChange(
		string $type,
		string $operation,
		string $id,
		array $data,
		array $differences = [],
		array $metadata = []
	): void {
		switch($type) {
			case 'forms':
				$dataIdentifier = $data['form_handle'];
				break;
			case 'elements':
				$dataIdentifier = $data['ele_handle'];
				$metadata = $this->gatherElementDependencies($data, $metadata);
				break;
			default:
				throw new \Exception("Unknown change type: $type");
		}
		$this->changes[$dataIdentifier] = [
			'type' => $type,
			'operation' => $operation,
			'id' => $id,
			'data' => $data,
			'differences' => $differences,
			'metadata' => $metadata
		];

		// $identifierField = $type === 'forms' ? 'form_handle' : ($type === 'elements' ? 'ele_handle' : 'rel_handle');
		$this->diffLog[] = sprintf(
			"%s: %s %s '%s'",
			ucfirst($operation),
			$type,
			$data,
			$differences
		);
	}

	/**
	 * Gather dependencies for an element change
	 * @TODO GET COMPREHENSIVE DEPENDENCIES FROM ALL ELEMENTS, AND ALSO INCLUDE STUFF LIKE SUBFORM ELEMENTS IN SOURCE FORMS FOR LINKED ELEMENTS, ETC
	 */
	private function gatherElementDependencies(array $elementData, array $metadata): array
	{
		$dependencies = [];
		$elementType = $elementData['ele_type'] ?? '';
		if(file_exists(XOOPS_ROOT_PATH."/modules/formulize/class/".$elementType."Element.php")) {
	    $elementTypeHandler = xoops_getmodulehandler($elementType."Element", 'formulize');
			$dependencies = $elementTypeHandler->getElementDependencies($elementData);
		}
		$metadata['dependencies'] = $dependencies;
		return $metadata;
	}

	/**
	 * Apply changes to the database
	 *
	 * @return array
	 */
	public function applyChanges(array $changeIds): array
	{
		$results = ['success' => [], 'failure' => []];
		$changes = [];

		if (empty($changeIds)) {
			$changes = $this->changes;
		} else {
			foreach ($this->changes as $dataIdentifier => $change) {
				if (in_array($change['id'], $changeIds)) {
					$changes[$dataIdentifier] = $change;
				}
			}
		}
		// Apply all form changes
		$allFormChanges = [];
		foreach ($changes as $dataIdentifier => $change) {
			if ($change['type'] === 'forms') {
				try {
					$this->applyFormChange($change);
					$results['success'][] = $change;
					$allFormChanges[] = $change;
				} catch (\Exception $e) {
					$results['failure'][] = ['error' => $e->getMessage(), 'change' => $change];
				}
			}
		}

		// Apply all element changes
		$this->deferredElementChanges = [];
		$this->appliedElementChanges = [];
		$this->queuedElementChanges = array_filter($changes, function($item) {
			return $item['type'] === 'elements';
		});
		foreach ($this->queuedElementChanges as $dataIdentifier => $change) {
			try {
				if($this->applyElementChange($change)) {
					$results['success'][] = $change;
					$this->appliedElementChanges[] = $change['data']['ele_handle'];
				}
			} catch (\Exception $e) {
				$results['failure'][] = ['error' => $e->getMessage(), 'change' => $change];
			}
		}
		while(count($this->deferredElementChanges) > 0) {
			$beforeLoopDeferredCount = count($this->deferredElementChanges);
			foreach($this->deferredElementChanges as $elementHandle => $deferredChange) {
				try {
					if($this->applyElementChange($deferredChange)) {
						$results['success'][] = $deferredChange;
						$this->appliedElementChanges[] = $elementHandle;
					}
				} catch (\Exception $e) {
					$results['failure'][] = ['error' => $e->getMessage(), 'change' => $deferredChange];
				}
			}
			if(count($this->deferredElementChanges) == $beforeLoopDeferredCount) {
				// no progress made, likely due to unresolvable dependencies
				// we could/should give the user more information, or dig deeper to resolve these somehow
				// probably by writing the element and then rewriting the dependent element refs afterwards
				foreach($this->deferredElementChanges as $elementHandle => $deferredChange) {
					$results['failure'][] = ['error' => "Unresolvable dependencies for $elementHandle. Depends on " . implode(', ', $deferredChange['metadata']['dependencies']), 'change' => $deferredChange];
				}
				break;
			}
		}

		// adjust forms that were changed, to update any dependencies they contain (pi, defaultform, defaultlist)
		foreach($allFormChanges as $change) {
			$convertedChange = $this->formHandler->convertDependenciesForImport($change['data']);
			if($convertedChange !== $change['data']) {
				try {
					if(isset($convertedChange['id_form'])) {
						unset($convertedChange['id_form']);
					}
					if($existingForm = $this->formHandler->getByHandle($convertedChange['form_handle'])) {
						$convertedChange['fid'] = $existingForm->getVar('id_form');
						formulizeHandler::upsertFormSchemaAndResources($convertedChange, applicationIds: null);
					} else {
						$results['failure'][] = ['error' => "Form handle {$convertedChange['form_handle']} not found for dependency update", 'change' => $convertedChange];
					}
				} catch (\Exception $e) {
					$results['failure'][] = ['error' => $e->getMessage(), 'change' => $convertedChange];
				}
			}
		}
		return $results;
	}

	private function applyFormChange(array $change): void
	{

		switch ($change['operation']) {
			case 'create':
				// Ensure the form does not exist
				$existingForm = $this->formHandler->getByHandle($change['data']['form_handle']);
				if ($existingForm AND is_object($existingForm) AND $existingForm->getVar('form_handle') == $change['data']['form_handle']) {
					throw new \Exception("Form handle {$change['data']['form_handle']} already exists");
				}
				// Setup the form
				$applicationIds = array(0); // forms with no application
				$groupsThatCanEditForm = array(XOOPS_GROUP_ADMIN); // only webmasters can edit forms initially
				$change['data']['fid'] = 0; // ensure it's treated as a new form
				formulizeHandler::upsertFormSchemaAndResources($change['data'], $groupsThatCanEditForm, $applicationIds);
				break;

			case 'update':
				// Ensure the fom exists
				$existingForm = $this->formHandler->getByHandle($change['data']['form_handle']);
				if (!$existingForm OR !is_object($existingForm) OR $existingForm->getVar('form_handle') != $change['data']['form_handle']) {
					throw new \Exception("Form handle {$change['data']['form_handle']} does not exist");
				}
				if(isset($change['data']['id_form'])) {
					unset($change['data']['id_form']);
				}
				$change['data']['fid'] = $existingForm->getVar('id_form');
				formulizeHandler::upsertFormSchemaAndResources($change['data'], applicationIds: null);
				break;

			case 'delete':
				$form = $this->formHandler->getByHandle($change['data']['form_handle']);
				if ($form) {
					$this->formHandler->delete($form);
				}
				break;
		}
		return;
	}

	private function applyElementChange(array $change): ?string
	{

		$formHandle = $change['metadata']['form_handle'];
		if(!$formObject = $this->formHandler->get($formHandle)) {
			throw new \Exception("Form handle $formHandle not found");
		}
		$formId = $formObject->getVar('id_form');
		$table = $this->getTableForType($change['type']);
		$dataType = $change['metadata']['data_type'];
		// check that the element is valid for upsert
		// if not then sanitize handle and we will be using the direct DB writing
		if(formulizeHandler::validateElementType($change['data']['ele_type'], return: true) === false) {
			// KNOWN PROBLEM, not fixed yet - revisit when config as code is developed further:
			// isElementHandleUnique() refuses the names Formulize keeps for its own variables in code (entry, value, uid... -
			// see formulizeElementsHandler::reservedHandleNames()) before it considers which element is asking. So for an
			// existing element that already has one of those handles, enforceUniqueElementHandles() returns a suffixed handle
			// and this throws, although the element is only being updated. Elements of types that do use the upsert have the
			// same problem when they are created: validateElementHandle() gives a new element with a reserved handle a
			// suffixed one, so the element ends up with a different handle on this site than in the config, and the next
			// sync cannot match the two.
			$elementIdentifier = $change['operation'] == 'create' ? null : $change['data']['ele_handle'];
			$enforcedEleHandle = formulizeHandler::enforceUniqueElementHandles($change['data']['ele_handle'], $elementIdentifier, $formId);
			if($enforcedEleHandle != $change['data']['ele_handle']) {
				throw new \Exception($change['data']['ele_handle']. " is not a unique element handle. Globally unique element handles are required.");
			}
			// since we're writing direct, make sure arrays are serialized
			foreach($change['data'] as $key => $value) {
				if (is_array($value)) {
					$change['data'][$key] = serialize($value);
				}
			}
		}

		switch ($change['operation']) {
			case 'create':
				// Ensure the element does not exist
				$existingElement = $this->elementHandler->get($change['data']['ele_handle']);
				if ($existingElement) {
					throw new \Exception("Element handle {$change['data']['ele_handle']} already exists");
				}

				if($this->deferElementChangeIfNecessary($change) === false) {
					$change['data'] = $this->elementHandler->convertDependenciesForImport($change['data']);
					// use upsert if a compatible element type
					if(formulizeHandler::validateElementType($change['data']['ele_type'], return: true)) {
						$change['data']['fid'] = $formId;
						if(formulizeHandler::upsertElementSchemaAndResources($change['data'], dataType: $dataType, createCompanionElements: false)) { // the configuration lists every element, including the ones an element comes with
							return true;
						}
					// otherwise, do a direct update and then update the field separately
					} else {
						$change['data']['id_form'] = $formId;
						if($elementId = $this->insertRecord($table, $change['data'])) {
							$this->formHandler->insertElementField($elementId, $dataType);
							if($elementObject = $this->elementHandler->get($elementId)) {
								addElementToMultiPageScreens($elementObject->getVar('fid'), $elementObject);
							}
							return true;
						}
					}
				}
				break;

			case 'update':
				// Ensure the element exists
				$existingElement = $this->elementHandler->get($change['data']['ele_handle']);
				if (!$existingElement) {
					throw new \Exception("Element handle {$change['data']['ele_handle']} does not exists");
				}
				if($this->deferElementChangeIfNecessary($change) === false) {
					$change['data'] = $this->elementHandler->convertDependenciesForImport($change['data']);
					$change['data']['ele_id'] = $existingElement->getVar('ele_id');
					// use upsert if a compatible element type
					if(formulizeHandler::validateElementType($change['data']['ele_type'], return: true)) {
						$change['data']['fid'] = $formId;
						if(formulizeHandler::upsertElementSchemaAndResources($change['data'], dataType: $dataType, createCompanionElements: false)) { // the configuration lists every element, including the ones an element comes with
							return true;
						}
					// otherwise, do a direct update and then update the field separately
					} else {
						if($this->updateRecord($table, $change['data'], $this->getPrimaryKeyForType($change['type']))) {
							// Apply data type changes to the element
							$this->formHandler->updateField($existingElement, $change['data']['ele_handle'], $dataType);
							return true;
						}
					}
				}
				break;

			case 'delete':
				if ($element = _getElementObject($change['data']['ele_id'])
					AND $this->elementHandler->delete($element)
					AND $this->formHandler->deleteElementField($element)) {
						return true;
				}
				break;
		}

		if(!isset($this->deferredElementChanges[$change['data']['ele_handle']])) {
			throw new \Exception("Failed to perform ".$change['operation']." for element handle {$change['data']['ele_handle']}");
		}
		return false;
	}

	/**
	 * If a change has dependencies, defer the change for later processing
	 */
	private function deferElementChangeIfNecessary(array $change): bool
	{
		// if this change has dependencies, check that they are met
		if(!empty($change['metadata']['dependencies'])) {
			$elementHandle = $change['data']['ele_handle'];
			// if this change was already applied, throw an exception
			if(in_array($elementHandle, $this->appliedElementChanges)) {
				throw new Exception("Checking if we need to defer a change that was already applied: $elementHandle");
			} else {
				// check that all the required elements are in the database already
				foreach($change['metadata']['dependencies'] as $requiredElementHandle) {
					if(!$requiredElementObject = $this->elementHandler->get($requiredElementHandle)) {
						// if required element is not in the database but will be created in a queued change, then defer this change
						if(isset($this->queuedElementChanges[$requiredElementHandle])
							AND $this->queuedElementChanges[$requiredElementHandle]['operation'] == 'create'
							AND !in_array($requiredElementHandle, $this->appliedElementChanges)) {
								$this->deferredElementChanges[$elementHandle] = $change;
								return true;
						// otherwise, the dependency is will never be met
						} else {
							throw new \Exception("Element $elementHandle has unmet dependency on missing element $requiredElementHandle");
						}
					}
				}
			}
		}
		if(isset($this->deferredElementChanges[$change['data']['ele_handle']])) {
			unset($this->deferredElementChanges[$change['data']['ele_handle']]);
		}
		return false;
	}

	/**
	 * Prefix a table name with the XOOPS database prefix
	 *
	 * @param string $table
	 * @return string
	 */
	private function prefixTable(string $table): string
	{
		return XOOPS_DB_PREFIX . '_' . trim($table, '_');
	}

	/**
	 * Insert a record into a database table, used when upsert not available
	 *
	 * @param string $table
	 * @param array $data
	 * @return int|bool The inserted record ID on success, false on failure
	 */
	private function insertRecord(string $table, array $data): int|bool
	{
		$fields = array_keys($data);
		$placeholders = array_fill(0, count($fields), '?');
		foreach($data as $index => $value) {
			$value = is_array($value) ? serialize($value) : $value;
			$data[$index] = $value;
		}

		$sql = sprintf(
			"INSERT INTO %s (%s) VALUES (%s)",
			$this->prefixTable($table),
			'`' . implode('`, `', $fields) . '`',
			implode(', ', $placeholders)
		);

		$stmt = $this->db->prepare($sql);
		$result = $stmt->execute(array_values($data));

		return $result ? (int) $this->db->lastInsertId() : false;
	}

	/**
	 * Update a record in a database table, used when upsert not available
	 *
	 * @param string $table
	 * @param array $data
	 * @param string $primaryKey
	 * @return bool True on success, false on failure
	 */
	private function updateRecord(string $table, array $data, string $primaryKey): bool
	{
		$fields = array_keys($data);
		$sets = array_map(function ($field) {
			return "`{$field}` = ?";
		}, $fields);

		$sql = sprintf(
			"UPDATE %s SET %s WHERE %s = ?",
			$this->prefixTable($table),
			implode(', ', $sets),
			$primaryKey
		);

		$values = [];
		foreach($data as $key => $value) {
			$value = is_array($value) ? serialize($value) : $value;
			$values[] = $value;
		}
		$values[] = $data[$primaryKey];

		$stmt = $this->db->prepare($sql);
		$result = $stmt->execute($values);
		return $result;
	}

	/**
	 * Export current database configuration to a JSON string
	 *
	 * @return string A JSON string of the exported configuration
	 */
	public function exportConfiguration(): string
	{
		try {
			$forms = $this->exportForms();
			$config = [
				'version' => '1.1',
				'lastUpdated' => date('Y-m-d H:i:s'),
				'forms' => $forms,
				'metadata' => [
					'generated_by' => 'FormulizeConfigSync',
					'environment' => XOOPS_DB_NAME, // Assuming XOOPS_DB_NAME is defined
					'export_date' => date('Y-m-d H:i:s')
				]
			];

			return json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
		} catch (\Exception $e) {
			throw new Exception("Error exporting configuration: " . $e->getMessage());
			return '';
		}
	}

	/**
	 * Export forms and their elements
	 *
	 * @return array Array of form configurations
	 */
	private function exportForms(): array
	{
		$formsForExport = [];
		$formRows = $this->loadDatabaseConfig('formulize_id');

		foreach ($formRows as $formRow) {
			$formForExport = $this->prepareFormForExport($formRow);
			$formForExport['elements'] = $this->exportElementsForForm($formRow['id_form']);
			$formsForExport[] = $formForExport;
		}

		return $formsForExport;
	}

	/**
	 * Prepare a form row for export
	 *
	 * @param array $formRow Raw form data from database
	 * @return array Prepared form data for export
	 */
	private function prepareFormForExport(array $formRow): array
	{
		$preparedForm = [];
		$excludedFields = ['on_before_save', 'on_after_save', 'on_delete', 'custom_edit_check', 'defaultform', 'defaultlist', 'id_form'];
		foreach ($formRow as $field => $value) {
			if (!in_array($field, $excludedFields)) {
				$preparedForm[$field] = $value;
			}
		}
		return $this->formHandler->convertDependenciesForExport($preparedForm);
	}

	/**
	 * Export elements for a specific form
	 *
	 * @param int $formId unique form identifier from the database
	 * @return array Array of element configurations
	 */
	private function exportElementsForForm(int $formId): array
	{
		$elementsForExport = [];
		$elementRows = $this->loadDatabaseConfig('formulize', "id_form = '$formId' ORDER BY ele_order ASC");

		foreach ($elementRows as $elementRow) {
			$elementsForExport[] = $this->prepareElementForExport($elementRow);
		}

		return $elementsForExport;
	}

	/**
	 * Prepare an element row for export
	 *
	 * @param array $elementRow Raw element data from database
	 * @return array Prepared element data for export
	 */
	private function prepareElementForExport(array $elementRow): array
	{

		$elementObject = $this->elementHandler->get($elementRow['ele_handle']);
		$elementDataType = $elementObject->getDataTypeInformation();

		// convert serialized data into arrays
		$serializeFields = ['ele_value', 'ele_uitext','ele_filtersettings', 'ele_disabledconditions', 'ele_exportoptions'];
		$preparedElement = [];
		foreach ($elementRow as $field => $value) {
			if (in_array($field, $serializeFields)) {
				$unserialized = $value !== "" ? @unserialize($value) : [];
				$preparedElement[$field] = $unserialized;
			} else {
				$preparedElement[$field] = $value;
			}
		}

		// convert element refs to handles throughout
		$preparedElement = $this->elementHandler->convertDependenciesForExport($preparedElement);

		// clean up ele_value for export, so it's more readable
		$preparedElement['ele_value'] = is_array($preparedElement['ele_value']) ? $this->elementValueProcessor->processElementValueForExport($preparedElement['ele_type'], $preparedElement['ele_value']) : array();

		// Add element Metadata
		$preparedElement['metadata'] = [
			'data_type' => $elementDataType['dataTypeCompleteString']
		];

		// Remove not needed fields
		unset($preparedElement['id_form']);
		unset($preparedElement['ele_id']);
		unset($preparedElement['ele_order']);
		return $preparedElement;
	}

	/**
	 * Normalize a value for comparison
	 *
	 * @param mixed $value
	 * @return mixed
	 */
	private function normalizeValue($value)
	{
		if(is_string($value)) {
			if($value == "b:0;") {
				$value = false;
			} else {
				$unserialized = unserialize($value);
				while($unserialized !== false) {
					$value = $unserialized;

					// if it's a string, try to unserialize it again, and we'll go with the result (unless it's false)
					if(is_string($value)) {
						if($value == "b:0;") {
							$value = false;
							$unserialized = false;
						}	else {
							$unserialized = unserialize($value);
						}

					// unserialize led to a non-string value, so we stop and use that value
					} else {
						$unserialized = false;
					}
				}
			}
		}
		if (is_array($value)) {
			if(!empty($value)) {
				ksort($value);
				return $value;
			}
			$value = null;
		}
		if (is_bool($value)) {
			$value = intval($value);
		}
		if(is_int($value) OR is_float($value)) {
			return $value;
		}
		if(is_numeric($value)) {
			return $value + 0; // Convert numeric strings to their appropriate numeric type
		}
		if(is_string($value)) {
			return $value === "" ? null : $value;
		}
		return $value; // will handle null, and... nothing else?
	}

	/**
	 * Strip key from an array
	 * @param array $configArray
	 * @param string $key
	 * @return array
	 */
	private function stripArrayKey(array $configArray, string $key): array
	{
		$strippedConfigArray = $configArray;
		unset($strippedConfigArray[$key]);
		return $strippedConfigArray;
	}

	/**
	 * Get the database table name for a configuration type
	 *
	 * @param string $type
	 * @return string
	 */
	private function getTableForType(string $type): string
	{
		switch ($type) {
			case 'forms':
				return 'formulize_id';
			case 'elements':
				return 'formulize';
			default:
				throw new \Exception("Unknown configuration type: {$type}");
		}
	}

	/**
	 * Get the primary key field for a configuration type
	 *
	 * @param string $type
	 * @return string
	 */
	private function getPrimaryKeyForType(string $type): string
	{
		switch ($type) {
			case 'forms':
				return 'form_handle';
			case 'elements':
				return 'ele_handle';
			default:
				throw new \Exception("Unknown configuration type: {$type}");
		}
	}
}
