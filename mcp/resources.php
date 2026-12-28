<?php

trait resources {

	/**
	 * Register available MCP resources
	 * Resources are read through the same functions as the equivalent tools, so each one is limited
	 * by the user's permissions in the same way. Reaching them at all needs an API key or a session.
	 * Sets the resources property of the FormulizeMCP class
	 * @return void
	 */
	private function registerResources()
	{
		$this->resources = [];

		$this->resources['system_info'] = [
			'uri' => 'formulize://system/system_info.json',
			'name' => 'System Information',
			'description' => 'Formulize system info and status',
			'mimeType' => 'application/json'
		];

		$this->resources['applications_list'] = [
			'uri' => 'formulize://system/applications_list.json',
			'name' => 'List of Applications',
			'description' => "All the applications in the system. Applications are collections of forms that work together. A form can be part of one or more applications. Applications are purly for organizing forms, any form can still interact with any other form regardless of the application(s) they're in.",
			'mimeType' => 'application/json'
		];

		$this->resources['groups_list'] = [
			'uri' => 'formulize://system/groups_list.json',
			'name' => 'List of Groups',
			'description' => 'All the groups in the system. Groups are collections of users. Each group can have its own permissions to access a form, such as viewing the form, updating entries by other users in the same group, seeing entries by anyone in any group, etc.',
			'mimeType' => 'application/json'
		];

		$this->resources['users_list'] = [
			'uri' => 'formulize://system/users_list.json',
			'name' => 'List of Users',
			'description' => 'All the users in the system. Users are collected into groups. Users can be members of multiple groups. Permissions are assigned to groups, and users inherit all the permissions from all the groups they are a member of. Permissions include things like viewing a form, creating entries in a form, updating entries created by other users in the same group, seeing entries by anyone in any group, etc.',
			'mimeType' => 'application/json'
		];

		$this->resources['forms_list'] = [
			'uri' => 'formulize://system/forms_list.json',
			'name' => 'List of Forms',
			'description' => "All the forms in the system, and their elements, screens and connections to other forms. Forms are the main part of Formulize. Users enter data into forms, and can access data in forms that they or other users have entered. The interactions with forms and data is controlled by the permissions assigned to the groups, and users can be assigned to one or more groups.",
			'mimeType' => 'application/json'
		];

		$this->resources['screens_list'] = [
			'uri' => 'formulize://system/screens_list.json',
			'name' => 'List of Screens',
			'description' => "All the screens in the system. Screens are ways of presenting a form and its entries to users. Lists screens show the entries in the form, and have extensive configuration options to of entries are a type of screen. Versions of the form which users can fill in, are a type of form. , Connection are based pairs of elements, one in each form, that have matching values. Entries in the forms are connected when they have the same value in the paired elements, or when one element is 'linked' to the other, in which case the values in the linked element will be entry_ids in the other form (foreign keys).",
			'mimeType' => 'application/json'
		];

		$this->resources['form_connections_list'] = [
			'uri' => 'formulize://system/form_connections_list.json',
			'name' => 'List of Connections between Forms',
			'description' => "All the connections between forms. Connections are based pairs of elements, one in each form, that have matching values. Entries in the forms are connected when they have the same value in the paired elements, or when one element is 'linked' to the other, in which case the values in the linked element will be entry_ids in the other form (foreign keys).",
			'mimeType' => 'application/json'
		];

		// Dynamically add form schema resources
		$formsList = $this->forms_list();
		$forms = isset($formsList['forms']) ? $formsList['forms'] : [];
		$groupPermsForFormResources = [];
		foreach ($forms as $form) {
			$formId = $form['id_form'];
			if(security_check($formId)) {
				$formTitle = trans($form['form_title']);
				$sanitizedTitle = strtolower(formulizeObject::sanitize_handle_name($formTitle));
				$this->resources["schema_form_$formId"] = [
					'uri' => "formulize://schemas/$sanitizedTitle"."_(form_$formId).json",
					'name' => "Schema of $formTitle (form $formId)",
					'description' => "Complete schema, element definitions, screens, and form connections, for form $formId: $formTitle",
					'mimeType' => 'application/json'
				];
				$groupPermsForFormResources["group_permissions_for_form_$formId"] = [
					'uri' => "formulize://permissions/group_perms_for_$sanitizedTitle"."_(form_$formId).json",
					'name' => "Perms for $formTitle (form $formId)",
					'description' => "All the permissions for all groups on the $formTitle form (form $formId)",
					'mimeType' => 'application/json'
				];
			}
		}
		$this->resources = $this->resources + $groupPermsForFormResources;
		// resources for each groups permissions across all forms
		foreach($this->groups_list()['groups'] as $thisGroupData) {
			$groupId = $thisGroupData['groupid'];
			$groupName = trans($thisGroupData['name']);
			$sanitizedGroupName = formulizeObject::sanitize_handle_name($groupName);
			$this->resources["form_permissions_for_group_$groupId"] = [
				'uri' => "formulize://permissions/form_perms_for_$sanitizedGroupName"."_(group_$groupId).json",
				'name' => "Perms for $groupName (group $groupId)",
				'description' => "All the permissions for $groupName (group $groupId) all the forms in the system that they have access to.",
				'mimeType' => 'application/json'
			];
		}

	}

	/**
	 * Handle resources list request
	 *
	 * @return array JSON-RPC response with list of resources
	 */
	private function handleResourcesList()
	{
		// Re-register resources to ensure fresh data
		$this->registerResources();

		return [
			'resources' => array_values($this->resources)
		];
	}

	/**
	 * Handle resource read request
	 * @param array $params Parameters from the JSON-RPC request
	 * @return array JSON-RPC response with resource contents or error if paramaters are missing
	 * @throws Exception If the resource cannot be read, or the URI format is invalid, or resource type is unknown
	 */
	private function handleResourceRead($params)
	{
		$uri = $params['uri'] ?? '';

		if (!$uri) {
			throw new FormulizeMCPException(
				'Missing required parameter: uri',
				'missing_uri',
				-32602
			);
		}

		try {
			// Enhanced URI parsing with better validation
			$parsedUri = $this->parseResourceUri($uri);

			switch ($parsedUri['type']) {
				case 'schemas':
				case 'permissions':
					$result = $this->handleSchemaOrPermissionResource($parsedUri);
					break;
				case 'system':
					$result = $this->handleSystemResource($parsedUri);
					break;
				default:
					throw new FormulizeMCPException(
						'Unknown resource type: ' . $parsedUri['type'],
						'unknown_resource_type'
					);
			}

			return [
				'contents' => [
					[
						'uri' => $uri,
						'mimeType' => 'application/json',
						'text' => json_encode($result, JSON_PRETTY_PRINT)
					]
				]
			];
		} catch (Exception $e) {
			$context = [];
			$type = 'resource_read_error';
			if(is_a($e, 'FormulizeMCPException')) {
				$context = $e->getContext();
				$type = $e->getType();
			}
			$context = array_merge($context, [
					'requested_uri' => $uri,
					'uri_format' => 'formulize://type/resource_name.extension',
					'available_types' => ['system', 'schemas', 'permissions']
				]);
			throw new FormulizeMCPException(
				'Resource read failed: ' . $e->getMessage(),
				$type,
				-32603,
				$context
			);
		}
	}

	/**
	 * Parse and validate resource URI
	 */
	private function parseResourceUri($uri)
	{
		// Parse: formulize://schemas/form_name_(form_1).json
		if (!preg_match('/^formulize:\/\/([^\/]+)\/([^\/\.]+)\.([^\/]+)$/', $uri, $matches)) {
			throw new FormulizeMCPException(
				'Invalid resource URI format. Expected: formulize://type/name.extension',
				'invalid_uri',
			);
		}

		$type = $matches[1];
		$filename = $matches[2];
		$extension = $matches[3];

		// Validate extension
		if ($extension !== 'json') {
			throw new FormulizeMCPException(
				'Unsupported file extension: ' . $extension . '. Only .json is supported.',
				'invalid_uri'
			);
		}

		// Validate type
		$validTypes = ['system', 'schemas', 'permissions'];
		if (!in_array($type, $validTypes)) {
			throw new FormulizeMCPException(
				'Invalid resource type: ' . $type . '. Valid types: ' . implode(', ', $validTypes),
				'invalid_uri'
			);
		}

		return [
			'type' => $type,
			'filename' => strtolower($filename),
			'extension' => $extension,
			'full_match' => $matches
		];
	}

	/**
	 * Handle schema or permission resources
	 */
	private function handleSchemaOrPermissionResource($parsedUri)
	{
		$filename = $parsedUri['filename'];
		$type = $parsedUri['type'];

		$filenameParts = explode('_', $filename);

		if (empty($filenameParts)) {
			throw new FormulizeMCPException(
				'Invalid filename format for ' . $type . ' resource',
				'invalid_uri'
			);
		}

		$firstPart = $filenameParts[0];
		$secondLastPart = $filenameParts[count($filenameParts)-2];
		$lastPart = end($filenameParts);

		// Extract ID from last part (e.g., "(form_1)" -> "1")
		if (!$id = trim($lastPart, ")")) {
			throw new FormulizeMCPException(
				'Could not extract ID from filename: ' . $filename,
				'invalid_uri'
			);
		}
		// Extract type from second part (e.g., "(form_1)" -> "form", or "(group_1)" -> "group")
		if (!$idType = trim($secondLastPart, "(")) {
			throw new FormulizeMCPException(
				'Could not extract type from filename: ' . $filename,
				'invalid_uri'
			);
		}

		$id = intval($id);
		switch ($type) {
			case 'schemas':
				if ($idType !== 'form') {
					throw new FormulizeMCPException(
						'Schema resources must reference a form ID',
						'invalid_uri'
					);
				}
				return $this->form_schemas($id);

			case 'permissions':
				if ($firstPart === 'form' && $idType === 'group') {
					return $this->group_permissions($id);
				} elseif ($firstPart === 'group' && $idType === 'form') {
					return $this->form_permissions($id);
				} else {
					throw new FormulizeMCPException(
						'Invalid permission resource format. Expected form_perms_for_group or group_perms_for_form',
						'invalid_uri'
					);
				}

			default:
				throw new FormulizeMCPException(
					'Unhandled resource type in schema/permission handler: ' . $type,
					'invalid_uri'
				);
		}
	}

	/**
	 * Handle system resources
	 */
	private function handleSystemResource($parsedUri)
	{
		$filename = $parsedUri['filename'];

		// Dynamically determine valid system resources from registered resources
    $validSystemResources = $this->getSystemResourceNames();

		if (!in_array($filename, $validSystemResources)) {
			throw new FormulizeMCPException(
				'Unknown system resource: ' . $filename . '. Valid resources: ' . implode(', ', $validSystemResources),
				'invalid_uri'
			);
		}

		return $this->$filename();
	}

	/**
	 * Extract system resource names from registered resources
	 */
	private function getSystemResourceNames() {
			$systemResources = [];

			foreach ($this->resources as $resourceKey => $resource) {
					if (isset($resource['uri']) && preg_match('/^formulize:\/\/system\/([^\/\.]+)\.json$/', $resource['uri'], $matches)) {
							$systemResources[] = $matches[1];
					}
			}

			return array_unique($systemResources);
	}

	/**
	 * Refuse to treat a system form (System Users, System Groups) as an ordinary form. They are
	 * managed by Formulize itself, and AI assistants work with what they hold through the tools made for that, which
	 * apply the rules that go with them.
	 * @param int|string $formIdOrHandle
	 * @return void
	 * @throws FormulizeMCPException if the form is a system form
	 */
	private function assertNotSystemForm($formIdOrHandle) {
		if($this->isSystemForm($formIdOrHandle)) {
			throw new FormulizeMCPException(
				"There is no form with the id or handle $formIdOrHandle that these tools can work with.",
				'form_not_found',
				context: [ 'hint' => 'Users and groups are not worked with as forms. Use list_users, create_users and update_users for users; and list_groups, list_group_members, create_groups, update_groups and update_group_members for groups. Use list_forms to see the forms in this system.' ]
			);
		}
	}

	/**
	 * Check if a form reference points at a system form. Arguments are not type checked before they reach the tools,
	 * and the code that uses a reference may cast it to an int, or may hand it to the forms handler, which also accepts
	 * handles. Both readings are tested here, so that neither one can be used to get around the check.
	 * @param int|string $formIdOrHandle
	 * @return bool
	 */
	private function isSystemForm($formIdOrHandle) {
		if(!is_scalar($formIdOrHandle)) {
			return false;
		}
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		foreach(array_unique([$formIdOrHandle, intval($formIdOrHandle)]) as $reference) {
			if(($formObject = $form_handler->get($reference)) AND $formObject->isSystemManagedForm()) {
				return true;
			}
		}
		return false;
	}

	/**
	 * List all forms
	 * This function retrieves all forms from the Formulize database and returns them sorted by name.
	 * Includes simple element list, screens list, connections to other forms. Complete data on all forms.
	 * @param array $arguments An associative array containing any parameters for the request (not used in this case).
	 * @return array An array containing the list of forms.
	 */
	private function forms_list() {

		// system forms (users, groups) are worked with through their own tools, not as forms
		$sql = "SELECT id_form, form_title, singular, plural, form_handle as database_table_name FROM " . $this->db->prefix('formulize_id') . " WHERE COALESCE(lockedform, 0) != " . FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED;

		$result = $this->db->query($sql);

		if (!$result) {
			return ['error' => 'Query failed', 'sql' => $sql];
		}

		$forms = [];
		$formTitles = [];
		while ($row = $this->db->fetchArray($result)) {
			$formId = $row['id_form'];
			if(security_check($formId)) {
				// element list not included to reduce context usage
				// add element identifiers to the $row, not all element data because that would be too much when listing all forms
				/*$row['elements'] = $this->metadataFields();
				$sql = "SELECT ele_handle as element_handle, ele_id as element_id, ele_required, ele_type, ele_display FROM " . $this->db->prefix('formulize') . " WHERE id_form = " . intval($formId) . " ORDER BY ele_order";
				if($elementsResult = $this->db->query($sql)) {
					while($elementRow = $this->db->fetchArray($elementsResult)) {
						if($elementRow['ele_display'] == 1
							OR in_array(XOOPS_GROUP_ADMIN, $this->userGroups)
							OR (
								strstr($elementRow['ele_display'], ",")
								AND array_intersect($this->userGroups, explode(",", $elementRow['ele_display']))
							)) {
								$row['elements'][] = $elementRow;
						}
					}
				}
				$row['element_count'] = count($row['elements']);
				*/

				$sql = "SELECT count(ele_handle) FROM " . $this->db->prefix('formulize') . " WHERE id_form = " . intval($formId);
				if($elementsResult = $this->db->query($sql)) {
					$elementCountRow = $this->db->fetchRow($elementsResult);
					$row['element_count'] = $elementCountRow[0];
				}

				$formTitle = trans($row['form_title']);
				$row['form_title'] = $formTitle; // Use the translated title for display
				$row['database_table_name'] = $this->db->prefix('formulize_'.$row['database_table_name']);
				$forms[] = $row + $this->form_connections_list($formId); // + $this->screens_list($formId, simple: true); // screens_list not included to reduce context usage
				$formTitles[] = $formTitle;
			}
		}

		array_multisort($formTitles, SORT_NATURAL, $forms);

		return [
			'forms' => $forms,
			'form_count' => count($forms)
		];

	}

		/**
	 * Get form schema
	 * @param int $formId The ID of the form to get schema for
	 * @return array Form schema including elements and entry count
	 * @throws Exception If the form does not exist or cannot be retrieved
	 */
	private function form_schemas($formId)
	{

		$this->assertNotSystemForm($formId);
		if(security_check($formId) === false) {
			throw new FormulizeMCPException(
				'Permission denied: user does not have access to form ' . intval($formId),
				'permission_denied',
			);
		}
		// Get form details
		$formSql = "SELECT `id_form`, `form_title`, `form_handle`, `pi`, `singleentry`, `entry_description`, `usage_notes`, `data_conventions`, `entries_are_users`, `entries_are_groups`, `group_categories`, `defaultform`, `defaultlist` FROM " . $this->db->prefix('formulize_id') . " WHERE id_form = " . intval($formId);
		$formResult = $this->db->query($formSql);
		$formData = $this->db->fetchArray($formResult);

		if (!$formData) {
			throw new FormulizeMCPException(
				'Form not found: ' . intval($formId),
				'form_not_found',
			);
		}

		// rename pi to principal_identifying_element for clarity
		$formData['principal_identifying_element'] = $formData['pi'];
		unset($formData['pi']);

		// report the entry limit the same way the create/update form tools accept it
		$formData['limit_entries'] = $this->readableLimitEntries($formData['singleentry']);
		unset($formData['singleentry']);

		// these are stored raw (escaping happens on output via getVar, not on the way in), so they are
		// passed through as-is - just normalize a NULL column to an empty string
		foreach(array('entry_description', 'usage_notes', 'data_conventions') as $descriptionField) {
			$formData[$descriptionField] = $formData[$descriptionField] ?? '';
		}

		// Whether the entries in this form are user accounts or groups. Reported because it changes what
		// writing an entry means: an entry here is not only a row, it is a person who can log in, or a set
		// of groups other permissions are given to. Nothing else about the form reveals that, and an
		// assistant that treats such a form as ordinary data will create accounts or groups without
		// realising it.
		$formData['entries_are_users'] = (bool) $formData['entries_are_users'];
		$formData['entries_are_groups'] = (bool) $formData['entries_are_groups'];
		if($formData['entries_are_users']) {
			$formData['about_entries_are_users'] = 'Each entry in this form has a corresponding user account. Creating an entry will also create an account that can log in; updating an entry can alter that account too. The account details are not stored in this form - the entry holds only a link to the account - so they are the same details the create_users and update_users tools reach, and editing them here or there comes to the same thing. Use this form rather than those tools when the form\'s own fields are involved too.';
		}
		if($formData['entries_are_groups']) {
			// The categories this form actually uses, so that the general explanation below can be read
			// against the real thing. Stored as a serialized map of template group id to category name; the
			// template group id is reported alongside each name because that is what list_groups and
			// get_form_permissions_by_group identify these by.
			$storedCategories = @unserialize((string) $formData['group_categories']);
			$formData['group_categories'] = [];
			if(is_array($storedCategories)) {
				foreach($storedCategories as $templateGroupId => $categoryName) {
					$formData['group_categories'][] = [
						'category' => trans((string) $categoryName),
						'template_group_id' => intval($templateGroupId)
					];
				}
			}
			$formData['about_entries_are_groups'] = 'Each entry in this form generates its own group, or set of groups, named after the entry. There is always an "All Users" group created for the entry. Optionally, a webmaster can create additional categories, that will spawn additional groups. The categories this particular form actually uses are listed in the group_categories property, and they are what determine the groups created for each entry in this form. Example: on a Movie Studios form, a webmaster might create additional categories called Directors, Actors and Producers. In that case, creating a new entry in the form for "Disney" would spawn four groups: "Disney - All Users", "Disney - Directors", "Disney - Actors", and "Disney - Producers". Creating an entry creates the groups automatically, with the names based on the value for the principal identifier element in the entry; changing the value of the principal identifier element in the entry causes the related groups to be renamed too. Groups are what permissions are given to, so an entry here is the beginning of a set of permissions rather than only a record. Use list_groups to see the template groups the sets are made from. Use the get_form_permissions_by_group tool to see what permissions the groups have.';
		} else {
			// only meaningful on an entries-are-groups form, so it is left out entirely elsewhere rather than
			// reported as empty, which would invite the question of what it would mean if it were set
			unset($formData['group_categories']);
		}

		// The screens Formulize falls back to when something points at the form itself rather than at a
		// particular screen - a menu item written as a form, or a link with no screen in it. Which of the two
		// is used is decided per user at the time, so both are reported rather than one "default screen".
		$formData['default_form_screen_id'] = intval($formData['defaultform']) ?: null;
		$formData['default_list_screen_id'] = intval($formData['defaultlist']) ?: null;
		unset($formData['defaultform'], $formData['defaultlist']);
		$formData['about_the_default_screens'] = 'These are the screens used when a URL leads to this form without specifying a screen. Formulize picks which default to show based on whether the user has access to more than one entry or not. In most cases, users will see the list, but if a user\'s permissions are restricted to seeing only their own entries in a form, **and** that form has the limit_entries setting turned on for that user, then they effectively have access to only a single entry so they will see the form instead of the list. Anonymous visitors also see the form rather than the list, unless they have permission to see entries made by their group or by everyone.'
			.(($formData['default_form_screen_id'] AND $formData['default_list_screen_id']) ? '' : ' Where one of these is not set, Formulize still shows a list or a form, but it will be generic rather than a screen anyone configured.')
			.' Both can be set with update_form, or from the screen\'s own side with the is_default_form_screen / is_default_list_screen property of the screen tools.';

		// Get form elements. Only the identifying properties of each element are included here, so that forms
		// with a large number of elements do not overwhelm the context of the AI assistant reading this.
		// Use the get_element_details tool to get the full settings of specific elements.
		$elementsSql = "SELECT `ele_id`, `ele_type`, `ele_caption`, `ele_handle`, `ele_display` FROM " . $this->db->prefix('formulize') . " WHERE id_form = " . intval($formId) . " ORDER BY ele_order";
		$elementsResult = $this->db->query($elementsSql);

		$elements = $this->metadataFields();
		while ($row = $this->db->fetchArray($elementsResult)) {
			if($this->userCanSeeElement($row['ele_display'])) {
				$elements[] = [
					'element_id' => $row['ele_id'], // since the database has the ancient shortform name ele_id, use 'element_id' explicitly
					'ele_handle' => $row['ele_handle'],
					'ele_caption' => $row['ele_caption'],
					'ele_type' => $row['ele_type']
				];
			}
		}

		// count entries
		$entryCountSql = "SELECT COUNT(*) as count FROM " . $this->db->prefix('formulize_' . $formData['form_handle']);
		$entryCountResult = $this->db->query($entryCountSql);
		$entryCount = $this->db->fetchArray($entryCountResult)['count'];

		return [
			'form' => $formData,
			'database_table_name' => $this->db->prefix('formulize_' . $formData['form_handle']),
			'entry_count' => $entryCount,
			'custom_code_present' => $this->customCodePresent($formData['form_handle']),
			'elements' => $elements,
			'element_count' => count($elements),
		]
		+ $this->screens_list($formId, simple: true)
		+ $this->activity_lists_list($formId)
		+ $this->form_connections_list($formId);

	}

	/**
	 * The activity lists of a form, by name only, for get_form_details. get_activity_list_details has their settings.
	 * An empty list is reported as empty, so an assistant knows the form could have them.
	 * @param int $formId The form's id
	 * @return array activity_lists, each with its id, handle and title, in the order they are on the form's Activity Lists tab
	 */
	private function activity_lists_list($formId) {
		$lists = [];
		foreach(xoops_getmodulehandler('activityLists', 'formulize')->getListsForForm($formId) as $list) {
			$lists[] = [
				'activity_list_id' => intval($list->getVar('list_id')),
				'handle' => $list->getVar('list_handle', 'n'),
				'title' => trans($list->getVar('title', 'n'))
			];
		}
		return [ 'activity_lists' => $lists ];
	}

	/**
	 * All the settings of an activity list, in exactly the format create_activity_list and update_activity_list take them,
	 * so they can be read, changed and sent back. See formulizeHandler::upsertActivityList() for how they are stored.
	 * @param object $list The activity list
	 * @return array The settings
	 */
	private function activityListDetails($list) {
		$activityLists_handler = xoops_getmodulehandler('activityLists', 'formulize');
		$icon = formulizeActivityListsHandler::normalizeIcon($list->getVar('icon', 'n'));
		if(substr($icon, 0, 6) == 'emoji:') {
			$icon = [ 'emoji' => substr($icon, 6) ];
		} elseif(substr($icon, 0, 3) == 'fa:') {
			list(, $style, $name) = explode(':', $icon, 3);
			$icon = [ 'font_awesome' => [ 'style' => $style, 'name' => $name ] ];
		} else {
			$icon = 'clock';
		}
		$operations = [];
		foreach(['new' => 'show_new', 'updated' => 'show_updated', 'deleted' => 'show_deleted'] as $operation => $setting) {
			if($list->getVar($setting)) {
				$operations[] = $operation;
			}
		}
		$namedColumns = array_map('intval', (array) $list->getVar('named_columns'));
		$elements = [];
		foreach(array_map('intval', (array) $list->getVar('columns')) as $elementId) {
			try {
				$elements[] = [ 'element' => formulizeHandler::resolveElementHandle($elementId), 'show_name' => in_array($elementId, $namedColumns) ];
			} catch (Exception $e) {
				continue; // an element that has been deleted since, which the list doesn't show
			}
		}
		$scopes = [ 'all' => 'all', 'group' => 'their_groups_entries', 'mine' => 'own_entries' ];
		$groups = $activityLists_handler->getChosenGroups($list);
		$details = [
			'activity_list_id' => intval($list->getVar('list_id')),
			'form_id' => intval($list->getVar('fid')),
			'title' => $list->getVar('title', 'n'),
			'handle' => $list->getVar('list_handle', 'n'),
			'icon' => $icon,
			'groups' => $groups,
			'operations' => $operations,
			'scope' => $scopes[$list->getVar('scope')] ?? 'all',
			'people_choose_scope' => (bool) $list->getVar('scope_choice'),
			'unseen_only' => (bool) $list->getVar('unseen_only'),
			'count_as_seen_before' => $list->getVar('seen_before', 'n') ? (string) $list->getVar('seen_before', 'n') : null,
			'conditions' => formulizeHandler::readableConditionList($activityLists_handler->getConditions($list)),
			'elements' => $elements,
			'entries_to_show' => intval($list->getVar('entry_limit')),
			'days_to_show' => intval($list->getVar('day_limit')),
			'seconds_between_changes' => intval($list->getVar('seconds_to_create')),
			'view_entry_screen' => intval($list->getVar('viewentryscreen')) ?: 'default',
			'view_all_screen' => intval($list->getVar('viewallscreen')) ?: 'default',
			'show_on_all_applications' => (bool) $list->getVar('on_homepage'),
			'position' => intval($list->getVar('position'))
		];
		if(!$groups) {
			$details['about_the_groups'] = 'No group is given this list yet, so no one sees it. Give it groups with update_activity_list.';
		}
		return $details;
	}

	/**
	 * Render the stored per-group entry limit in the same shape the create/update form tools accept,
	 * so that what an AI assistant reads can be handed straight back when writing.
	 *
	 * Internally this is an array of groupid => value where the value stored under the Registered Users
	 * group is the base - the default for everybody, including anonymous visitors, whenever no group they
	 * belong to has its own setting. Almost every form only has that base value, so in that case a plain
	 * value is reported and the caller never has to know about the group keying. Only when a form actually
	 * has group-specific limits is the full map reported.
	 * See buildLimitEntriesArray() in tools.php for the write side of this.
	 *
	 * @param string|array $storedValue The raw singleentry column (normally a serialized array), or the already unserialized array from the form object
	 * @return string|array A plain value, or a map of group id => value when there are group-specific limits
	 */
	private function readableLimitEntries($storedValue) {
		if(is_array($storedValue)) {
			$limits = $storedValue;
		} else {
			// legacy rows can hold a bare value instead of an array
			$limits = (strpos((string)$storedValue, 'a:') === 0) ? unserialize($storedValue) : array(XOOPS_GROUP_USERS => $storedValue);
		}
		if(!is_array($limits)) {
			$limits = array();
		}
		$base = $limits[XOOPS_GROUP_USERS] ?? 'off';
		unset($limits[XOOPS_GROUP_USERS]);
		if(empty($limits)) {
			return $base ?: 'off';
		}
		return array(XOOPS_GROUP_USERS => $base ?: 'off') + $limits;
	}

	/**
	 * Look up the full settings of specific elements, identified by handle and/or id.
	 *
	 * Only elements the authenticated user is allowed to see are returned: the form has to pass
	 * security_check, and the element's ele_display group list has to include one of the user's groups
	 * (webmasters see everything). Anything the caller asked for that could not be returned - because it
	 * does not exist, is in a form they cannot access, is hidden from their groups, or is in a different
	 * form than the one they named - is reported back rather than silently omitted.
	 *
	 * @param array $identifiers Element handles (strings) and/or element ids (integers)
	 * @param int $formId Optional. Restrict the lookup to this form, and validate that the elements belong to it.
	 * @return array 'elements', 'element_count', and 'elements_not_found' when applicable
	 */
	private function element_details($identifiers, $formId = 0) {

		$this->assertNotSystemForm($formId);
		$formId = intval($formId);
		if($formId AND !security_check($formId)) {
			throw new FormulizeMCPException(
				'Permission denied: user does not have access to form ' . $formId,
				'permission_denied',
			);
		}

		$ids = [];
		$handles = [];
		foreach($identifiers as $identifier) {
			if(is_numeric($identifier)) {
				$ids[] = intval($identifier);
			} elseif(is_string($identifier) AND trim($identifier) !== '') {
				$handles[] = $this->db->quoteString(trim($identifier));
			}
		}
		if(empty($ids) AND empty($handles)) {
			throw new FormulizeMCPException(
				'No valid element handles or ids were provided.',
				'invalid_data',
				context: [ 'hint' => 'Each item in the elements array must be an element handle (string) or an element id (number). Use get_form_details to find them.' ]
			);
		}

		$matchClauses = [];
		if(!empty($ids)) { $matchClauses[] = "ele_id IN (".implode(',', $ids).")"; }
		if(!empty($handles)) { $matchClauses[] = "ele_handle IN (".implode(',', $handles).")"; }
		$formClause = $formId ? " AND id_form = $formId" : "";
		// elements can be asked for without saying which form they are in, so the check on the form above is not enough
		$notSystemForms = " AND id_form NOT IN (SELECT id_form FROM ".$this->db->prefix('formulize_id')." WHERE lockedform = ".FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED.")";
		$sql = "SELECT * FROM ".$this->db->prefix('formulize')." WHERE (".implode(' OR ', $matchClauses).")$formClause$notSystemForms ORDER BY id_form, ele_order";

		if(!$result = $this->db->query($sql)) {
			throw new FormulizeMCPException(
				'Failed to look up element data. '.$this->db->error(),
				'database_error'
			);
		}

		// the list of fields that are stored serialized is declared in one place in the codebase, so read it
		// from there rather than repeating it here - that way a newly added serialized field is handled
		// automatically instead of being returned to the AI assistant as a raw serialized blob
		$serializedFields = FormulizeObject::serializedDBFields();
		$serializedElementFields = $serializedFields['formulize'] ?? [];

		$elements = [];
		$found = [];
		while($row = $this->db->fetchArray($result)) {
			if(!security_check($row['id_form'])) {
				continue; // a form this user has no access to
			}
			if(!$this->userCanSeeElement($row['ele_display'])) {
				continue;
			}
			$found[strtolower($row['ele_handle'])] = true;
			$found[$row['ele_id']] = true;
			$elements[] = $this->prepareElementRow($row, $serializedElementFields);
		}

		$notFound = [];
		foreach($identifiers as $identifier) {
			$key = is_numeric($identifier) ? intval($identifier) : strtolower(trim((string)$identifier));
			if(!isset($found[$key])) {
				$notFound[] = $identifier;
			}
		}

		if(empty($elements)) {
			throw new FormulizeMCPException(
				'None of the requested elements could be found: '.implode(', ', $notFound),
				'unknown_element',
				context: array_filter([
					'requested' => $identifiers,
					'valid_element_handles' => $formId ? $this->elementHandlesForForm($formId) : null,
					'hint' => 'Use get_form_details to see the elements in a form.'
				])
			);
		}

		$response = [
			'elements' => $elements,
			'element_count' => count($elements)
		];
		if(!empty($notFound)) {
			// a partial result is more useful than an error, so report the misses alongside the hits
			$response['elements_not_found'] = $notFound;
			if($formId) {
				$response['valid_element_handles'] = $this->elementHandlesForForm($formId);
			}
		}
		return $response;
	}

	/**
	 * Turn a raw row from the elements table into the shape reported to an AI assistant:
	 * serialized fields unserialized, condition fields converted to readable condition lists, and the
	 * ancient ele_id column name reported explicitly as element_id.
	 * @param array $row A row from the formulize elements table
	 * @param array $serializedElementFields The fields on that table which are stored serialized
	 * @return array The prepared element
	 */
	private function prepareElementRow($row, $serializedElementFields) {
		foreach($serializedElementFields as $field) {
			if(!isset($row[$field])) {
				continue;
			}
			$row[$field] = ($row[$field] === '' OR $row[$field] === null) ? [] : unserialize($row[$field]);
		}
		$additionalFields = [
			'element_id' => $row['ele_id'],
			'form_id' => $row['id_form']
		];
		$element_handler = xoops_getmodulehandler('elements', 'formulize');
		$elementObject = $element_handler->get($row['ele_id']);
		// what the element keeps in a file - the content of a static content element, the code of a derived value or
		// a text box - is blank in the row, and the element object reads it from the file
		if($elementObject AND is_array($objectEleValue = $elementObject->getVar('ele_value'))) {
			$row['ele_value'] = $objectEleValue;
		}
		// the search interface the element gets in lists, in the vocabulary the element tools accept, as it is in
		// effect: the one chosen, or the default for this kind of element when none has been chosen
		if($elementObject AND $elementObject->hasData) {
			$additionalFields['list_search_interface'] = array_search($elementObject->listSearchType(), formulizeHandler::listScreenSearchTypes());
			$additionalFields['list_search_interface_is_default'] = ((string) ($row['ele_searchtype'] ?? '') === '');
		}
		unset($row['ele_searchtype']);
		// the settings the update tools can change, in exactly the shape those tools accept, so a setting can be
		// read, changed and sent back - and so the AI assistant can see which settings exist, even unused ones.
		// Done before anything below alters the row, so it gets the same values as an element object's getValues(null, 'n')
		if($properties = $this->publicElementProperties($row)) {
			$additionalFields['properties'] = $properties;
		}
		// the settings as Formulize keeps them, for the element types that cannot report them as properties. Named so
		// they are not taken for the properties the update tools accept, and so the column name means nothing to rely on.
		if(array_key_exists('ele_value', $row)) {
			$row['raw_settings'] = $row['ele_value'];
			unset($row['ele_value']);
		}
		// both of these are built by parseSubmittedConditions(), so both are stored as parallel arrays
		// and both need converting into something readable
		foreach(['ele_filtersettings', 'ele_disabledconditions'] as $field) {
			if(isset($row[$field])) {
				$row[$field] = $this->tidyUpOldConditionsArrayFormat($row[$field]);
			}
		}
		unset($row['ele_id'], $row['id_form']);
		return $additionalFields + $row;
	}

	/**
	 * The settings of an element, using the public property names that the create and update element tools accept.
	 * Only element types whose handler can report them this way are included.
	 * @param array $element The element's fields, keyed by column name, with serialized fields already unserialized
	 *        (a row from the elements table, or an element object's getValues(null, 'n'))
	 * @return array|null The properties, or null if this element type does not report them
	 */
	private function publicElementProperties($element) {
		$elementTypeHandler = xoops_getmodulehandler(($element['ele_type'] ?? '').'Element', 'formulize');
		if(!$elementTypeHandler OR !method_exists($elementTypeHandler, 'readPublicAPIProperties') OR !is_array($element['ele_value'] ?? null)) {
			return null;
		}
		return $elementTypeHandler::readPublicAPIProperties($element);
	}

	/**
	 * Whether the authenticated user is allowed to see an element, based on its ele_display setting.
	 * Webmasters always can. Otherwise ele_display is either 1 (everyone) or a comma separated group list.
	 * @param string $eleDisplay The element's ele_display value
	 * @return bool
	 */
	private function userCanSeeElement($eleDisplay) {
		return ($eleDisplay == 1
			OR in_array(XOOPS_GROUP_ADMIN, $this->userGroups)
			OR (
				strstr($eleDisplay, ",")
				AND array_intersect($this->userGroups, explode(",", $eleDisplay))
			));
	}

	/**
	 * The handles of the elements in a form, for putting into an error response so the AI assistant can
	 * correct a bad identifier without having to make another call.
	 * @param int $formId
	 * @return array
	 */
	private function elementHandlesForForm($formId) {
		$handles = [];
		$sql = "SELECT ele_handle, ele_display FROM ".$this->db->prefix('formulize')." WHERE id_form = ".intval($formId)." ORDER BY ele_order";
		if($result = $this->db->query($sql)) {
			while($row = $this->db->fetchArray($result)) {
				if($this->userCanSeeElement($row['ele_display'])) {
					$handles[] = $row['ele_handle'];
				}
			}
		}
		return $handles;
	}


	/**
	 * Report who can do what with a form.
	 *
	 * Reported as a list of permission SETS rather than a row per group, because a system that uses
	 * form-based groups can easily have hundreds of groups whose permissions are byte identical - entry
	 * groups have theirs copied from their template group - and listing them individually would be almost
	 * entirely repetition. Groups whose grants match are therefore reported together, and the enumerated
	 * names are capped so that a very large family stays readable.
	 *
	 * Two things beyond the permissions themselves are reported because without them the answer would be
	 * misleading: whether the form's permissions are inherited from another form (in which case they cannot
	 * be edited here at all), and whether a group has visibility conditions, which further restrict which
	 * entries its members see in a way no permission name reveals.
	 *
	 * @param int $formId The form to report on
	 * @param array $groupIds Optional. Restrict the report to these groups.
	 * @return array The permission report
	 */
	private function form_permissions_report($formId, $groupIds = []) {

		$this->assertNotSystemForm($formId);
		$formId = intval($formId);
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$formObject = $form_handler->get($formId)) {
			throw new FormulizeMCPException(
				"Form not found: $formId",
				'form_not_found',
				context: [ 'hint' => 'Use the list_forms tool to see the forms in this system.' ]
			);
		}
		$moduleId = getFormulizeModId();

		$groupLimit = '';
		if(!empty($groupIds)) {
			$groupIds = array_filter(array_map('intval', (array) $groupIds));
			if(!empty($groupIds)) {
				$groupLimit = ' AND p.gperm_groupid IN ('.implode(',', $groupIds).')';
			}
		}

		// every grant on this form in one query, with the group names alongside
		$sql = "SELECT p.gperm_groupid AS group_id, g.name AS group_name, p.gperm_name AS permission
			FROM ".$this->db->prefix('group_permission')." p
			LEFT JOIN ".$this->db->prefix('groups')." g ON g.groupid = p.gperm_groupid
			WHERE p.gperm_itemid = $formId AND p.gperm_modid = ".intval($moduleId)."$groupLimit
			ORDER BY p.gperm_groupid, p.gperm_name";
		if(!$result = $this->db->query($sql)) {
			throw new FormulizeMCPException(
				'Failed to look up the permissions for this form. '.$this->db->error(),
				'database_error'
			);
		}
		$byGroup = [];
		while($row = $this->db->fetchArray($result)) {
			$groupId = intval($row['group_id']);
			if(!isset($byGroup[$groupId])) {
				$byGroup[$groupId] = [ 'name' => $row['group_name'], 'permissions' => [] ];
			}
			$byGroup[$groupId]['permissions'][] = $row['permission'];
		}

		// which of these groups are generated from a form's entries, so a template group is not mistaken
		// for an unused one: it has no members, but its permissions are copied to every group made from it
		$groupKinds = [];
		if(!empty($byGroup)) {
			$kindSql = "SELECT groupid, is_group_template, form_id, entry_id FROM ".$this->db->prefix('groups')."
				WHERE groupid IN (".implode(',', array_map('intval', array_keys($byGroup))).")";
			if($kindResult = $this->db->query($kindSql)) {
				while($kindRow = $this->db->fetchArray($kindResult)) {
					$groupKinds[intval($kindRow['groupid'])] = $this->groupKind($kindRow);
				}
			}
		}

		// custom groupscope targets, and any visibility conditions
		$groupScope = $this->groupScopeTargetsForForm($formId);
		$visibilityConditions = $this->visibilityConditionsForForm($formId);

		// collapse groups whose grants are identical in every respect
		$sets = [];
		foreach($byGroup as $groupId => $groupData) {
			// The webmaster group is left out entirely. icms_member_groupperm_Handler::checkRight() short
			// circuits to true whenever that group is among the ones being tested, so whatever is recorded
			// against it means nothing - the Artifacts form stores only view_form and edit_form for
			// webmasters, who can nonetheless do everything. Reporting those rows would describe a limit
			// that does not exist, so the fact is stated once on the response instead.
			// Loose comparison on purpose: the group constants are defined as strings in mainfile.php
			// ('1', '2', '3'), so a strict comparison against an integer group id never matches.
			if($groupId == XOOPS_GROUP_ADMIN) {
				continue;
			}
			sort($groupData['permissions']);
			$scope = $groupScope[$groupId] ?? [];
			sort($scope);
			$conditions = $visibilityConditions[$groupId] ?? [];
			// Permissions come in two flavours and are reported as two fields. Access decides whether members
			// can reach the form at all, and makes this group one of "their groups" for any group-scoped
			// permission its members hold, from any group - no other permission has that second effect.
			// Abilities are everything else: what members may do and see once they are in. A group can
			// legitimately grant access and no abilities, or abilities and no access, and both read as
			// deliberate in this shape where a single flat list of names does not.
			$grantsAccess = in_array('view_form', $groupData['permissions']);
			// view_their_own_entries and manage_own are written for every group the admin interface touches,
			// whatever was ticked, so they distinguish nothing and are stated once on the response instead.
			// set_form_permissions refuses them as input for the same reason, and reporting what the write
			// tool will not accept is the read/write mismatch worth avoiding. Leaving them in also made a
			// group with no real abilities look as though it had two.
			$abilities = array_values(array_diff($groupData['permissions'], ['view_form', 'view_their_own_entries', 'manage_own']));
			$key = md5(serialize([$grantsAccess, $abilities, $scope, $conditions]));
			if(!isset($sets[$key])) {
				$sets[$key] = [
					'groups' => [],
					'group_count' => 0,
					'grants_access' => $grantsAccess,
					'abilities' => $abilities,
					'what_this_set_provides' => $this->describeVisibility($groupData['permissions'], $scope),
				];
				if(!empty($conditions)) {
					$sets[$key]['visibility_conditions'] = $conditions;
					$sets[$key]['about_these_conditions'] = 'Members of these groups only see entries matching these conditions. This applies to anyone in the group, including users who get their access to the form from a different group.';
				}
			}
			$sets[$key]['group_count']++;
			if(count($sets[$key]['groups']) < 15) { // enough to recognise the family without listing hundreds
				$group = [ 'group_id' => $groupId, 'name' => $groupData['name'] ];
				if(($groupKinds[$groupId] ?? 'regular') !== 'regular') {
					$group['group_kind'] = $groupKinds[$groupId];
				}
				$sets[$key]['groups'][] = $group;
			}
		}
		foreach($sets as $key => $set) {
			if($set['group_count'] > count($set['groups'])) {
				$sets[$key]['groups_not_listed'] = $set['group_count'] - count($set['groups']);
			}
		}

		// which forms this one's permissions are tied to, in either direction
		$childIds = [];
		$childSql = "SELECT id_form FROM ".$this->db->prefix('formulize_id')." WHERE parent_perm_fid = $formId";
		if($childResult = $this->db->query($childSql)) {
			while($childRow = $this->db->fetchArray($childResult)) {
				$childIds[] = intval($childRow['id_form']);
			}
		}
		$parentId = intval($formObject->getVar('parent_perm_fid'));

		$response = [
			'form_id' => $formId,
			'form_title' => $formObject->getVar('form_title'),
			// deliberately before the data: two different AI assistants have read a per-group report of
			// this shape and concluded that a group granting nothing means its members have no access,
			// when in practice those same people hold access through another group they also belong to
			'how_to_interpret_group_permissions' => $this->describeHowToInterpretPermissions(!empty($groupIds)),
			'inherits_permissions_from_form' => $parentId ?: null,
			'forms_inheriting_permissions_from_this_form' => $childIds,
			'permission_sets' => array_values($sets),
			'permission_set_count' => count($sets),
			'always_on_for_every_group' => ['view_their_own_entries', 'manage_own'],
			'about_webmasters' => 'Members of the Webmasters group can do anything on every form and can see every entry, no matter what permissions are set, so that group is not listed above.',
		];
		if($parentId) {
			$response['note_about_inheritance'] = "These permissions are inherited from form $parentId and are maintained there. They cannot be changed on this form.";
		}
		if(in_array('form_based_template', $groupKinds)) {
			$response['about_form_based_groups'] = "Some of the groups above are marked form_based_template.\n\n".$this->describeFormBasedGroups();
		}
		// an empty list reads as "nobody can use this form", which is wrong in both directions: webmasters
		// always can, and a narrowed report says nothing about the groups that were left out of it
		if(empty($sets)) {
			$response['note_about_the_empty_result'] = !empty($groupIds)
				? 'None of the groups you asked about have any permissions on this form. That does not tell you the form is unused - other groups may have full access to it, and this report was narrowed to the groups you named. Call again without group_ids to see every group.'
				: 'No group has been given any permissions on this form, so only webmasters can reach it. That is normal for a form that exists to support other forms - holding a list of options that are chosen from elsewhere, for example - rather than being worked with directly.';
		}
		return $response;
	}

	/**
	 * Explain how to read a per-group permission report, and say so before the data rather than after it.
	 *
	 * Worth the words: two different AI assistants, shown a report of this shape, both concluded that a
	 * group holding nothing meant its members had no access - when those same people in fact reached the
	 * form through another group they also belonged to. The advice is deliberately concrete rather than
	 * conceptual, because "combine the permissions across a user's groups" is a mental operation an
	 * assistant can get wrong, whereas re-calling this tool with that user's group ids is a request the
	 * tool answers itself.
	 *
	 * REVISIT WHEN get_form_permissions_for_user EXISTS: the unscoped branch below tells the caller to look
	 * up a user's groups and call again with those ids, which is the best available route only while there
	 * is no per-user tool. Two more copies of that advice live in tools.php, on this tool's description and
	 * on its group_ids parameter. The opening paragraph and the scoped branch stay correct either way.
	 *
	 * @param bool $scopedToRequestedGroups Whether the caller narrowed the report with group_ids
	 * @return string
	 */
	private function describeHowToInterpretPermissions($scopedToRequestedGroups) {
		$explanation = 'These are the permissions configured on each group. They are not necessarily what any particular user can do: users can be members of more than one group, and receive all the permissions from all their groups.

';
		$explanation .= $scopedToRequestedGroups
			? 'This report covers only the groups you asked about. If those are the groups a single user belongs to, then everything shown here applies all together to that user, and equally to anyone else who belongs to the same combination of groups.

'
			: 'To see what one user gets, look up their groups with the list_a_users_groups tool, then call this tool again passing those group ids in the group_ids parameter. The report is then narrowed to that user\'s combination, and describes what they can do - and what anyone else in the same combination of groups can do. Doing that once for a real user is also the quickest way to learn about the organization of groups in this system, which is worth knowing before drawing conclusions from any single group\'s permissions: membership patterns are usually just conventional, and are not necessarily recorded or enforced anywhere.

One arrangement you will see is a series of groups related to a single entity, subdividing users by role or function - Eastern Managers, Eastern Staff, Eastern Clients, Western Managers, Western Staff, Western Clients - often alongside higher level groups covering everyone of a given type: All Managers, All Staff, All Clients. How the permissions are then distributed across those groups varies: each group may grant access and abilities, or the abilities may be defined once on a higher level group while the narrower groups grant access and thereby determine which groups count as "their groups" for group members with group-level abilities (update_group_entries, delete_group_entries, view_groupscope). Several arrangements are properly supported, so none of them is unusual, and the one in front of you was chosen deliberately. Work out which is in use and extend it consistently rather than reshaping it toward any particular style.

';
		$explanation .= 'A group that appears to grant nothing does not mean its members lack access - they very often reach the form through another group they also belong to. Groups are containers for permissions, not descriptions of users.';
		return $explanation;
	}

	/**
	 * The custom groupscope targets set on a form, as groupid => array of target group ids.
	 * An absent entry means the group uses the default, which is every group the user belongs to that can
	 * view this form. Only rows with a real target group are stored, so absence is the normal case.
	 * @param int $formId
	 * @return array
	 */
	private function groupScopeTargetsForForm($formId) {
		$targets = [];
		$sql = "SELECT groupid, view_groupid FROM ".$this->db->prefix('formulize_groupscope_settings')."
			WHERE fid = ".intval($formId)." AND view_groupid > 0";
		if($result = $this->db->query($sql)) {
			while($row = $this->db->fetchArray($result)) {
				$targets[intval($row['groupid'])][] = intval($row['view_groupid']);
			}
		}
		return $targets;
	}

	/**
	 * The visibility conditions set on a form, as groupid => readable list of conditions.
	 *
	 * These restrict which entries a group's members may see, over and above the permissions, and nothing
	 * in the permission names reveals them, so they have to be reported alongside. A row is commonly
	 * present with an empty conditions array - the admin UI writes one whenever the panel is saved - so
	 * only rows that actually hold conditions are returned. Reporting an empty row as "this group has
	 * visibility conditions" would be wrong, and would make an unrestricted group look restricted.
	 *
	 * @param int $formId
	 * @return array groupid => conditions, in the readable form used elsewhere
	 */
	private function visibilityConditionsForForm($formId) {
		$conditions = [];
		$sql = "SELECT groupid, filter FROM ".$this->db->prefix('formulize_group_filters')." WHERE fid = ".intval($formId);
		if($result = $this->db->query($sql)) {
			while($row = $this->db->fetchArray($result)) {
				$filter = @unserialize($row['filter']);
				if(!is_array($filter) OR empty($filter) OR empty($filter[0])) {
					continue; // a row with no conditions in it is the same as having none
				}
				$conditions[intval($row['groupid'])] = $this->tidyUpOldConditionsArrayFormat($filter);
			}
		}
		return $conditions;
	}

	/**
	 * Put what a permission set grants into a sentence, because working it out from three permission names
	 * is exactly the part of Formulize permissions that people get wrong.
	 *
	 * Phrased as what the SET grants, never as what the group's members can do. People are usually in
	 * several groups and receive the combination of everything all of those groups grant, so a set that
	 * grants nothing does not mean its members have no access - they may well reach the form through
	 * another group entirely.
	 *
	 * @param array $permissions The permissions in this set
	 * @param array $scopeTargets Custom groupscope targets, if any
	 * @return string
	 */
	private function describeVisibility($permissions, $scopeTargets) {
		if(!in_array('view_form', $permissions)) {
			// abilities held without view_form are not inert - they apply once the user reaches the form
			// through some other group, which is how a broad group can carry the abilities for a site while
			// narrow groups carry only view_form and thereby define who sees whose entries
			$abilities = array_diff($permissions, ['view_their_own_entries', 'manage_own']);
			if(!empty($abilities)) {
				return "No access to the form from this set on its own, but these permissions are not inactive: a user can be a member of another group that grants access to the form. A broad group that holds abilities and a narrower group that grants access, is a deliberate and common arrangement - the narrower groups are then what decide which groups are \"their groups\" for the purposes of group-level permissions (update_group_entries, delete_group_entries, view_groupscope).";
			}
			return "No access to the form from this set. Anyone in these groups reaches the form only if another group they belong to grants access to it.";
		}
		if(in_array('view_globalscope', $permissions)) {
			return "Access to the form, and every entry in it made by anyone.";
		}
		if(in_array('view_groupscope', $permissions)) {
			return empty($scopeTargets)
				? "Access to the form, and entries belonging to members of their groups (including their own entries). \"Their groups\" means every group they belong to that **also** grants access to this form. A user can be a member of multiple groups, and some might not grant access to this form, so \"their groups\" are limited to only the ones that do."
				: "Access to the form, their own entries, and entries made by members of these specific groups: ".implode(', ', $scopeTargets).".";
		}
		return "Access to the form, and only the entries they made themselves.";
	}

	/**
	 * Report which of a form's custom code procedures have code written for them.
	 * The code itself is not included, since it can be long and is rarely what the caller is after.
	 * Mirrors the file naming used by formulizeForm::getVar() when it reads these procedures off disk.
	 * @param string $formHandle The handle of the form
	 * @return array Map of procedure name => bool
	 */
	private function customCodePresent($formHandle) {
		$present = [];
		foreach(array('on_before_save', 'on_after_save', 'on_delete', 'custom_edit_check') as $procedure) {
			$fileName = XOOPS_ROOT_PATH."/modules/formulize/code/".$procedure."_".$formHandle.".php";
			$present[$procedure] = file_exists($fileName);
		}
		return $present;
	}

	/**
	 * Get all the permissions across all forms, for a given group
	 * @param int groupId - the id of the group
	 * @return array returns an array with the permissions this group has across all forms
	 */
	private function group_permissions($groupId) {

		if(!in_array(XOOPS_GROUP_ADMIN, $this->userGroups) AND !in_array($groupId, $this->userGroups)) {
			throw new FormulizeMCPException(
				"Permission denied: user is not a member of group $groupId.",
				'permission_denied',
			);
		}

		$groupDataSql = "SELECT groupid, `name`, `description` FROM " . $this->db->prefix('groups') . " WHERE groupid = ".intval($groupId);
		$groupDataResult = $this->db->query($groupDataSql);
		$groupData = $this->db->fetchArray($groupDataResult);

		$permissions = [];
		$forms = $this->forms_list();
		$gperm_handler = xoops_gethandler('groupperm');
		foreach($forms['forms'] as $formData) {
			$permissions[] = [
				'form_id' => $formData['id_form'],
				'form_title' => trans($formData['form_title']),
				'permissions' => $gperm_handler->getRights($formData['id_form'], $groupId, getFormulizeModId())
			];
		}

		return [
			'group_id' => $groupData['groupid'],
			'group_name' => $groupData['name'],
			'form_permissions' => $permissions
		];

	}

	/**
	 * Get all the permissions across all groups, for a given form
	 * @param int formId - the id of the form
	 * @return array returns an array with the permissions on this form across all groups
	 */
	private function form_permissions($formId) {

		if(!security_check($formId)) {
			throw new FormulizeMCPException(
				"Permission denied: user does not have access to form $formId.",
				'permission_denied',
			);
		}

		// limit non webmasters to their own groups
		$groupLimitWhereClause = "";
		if(!in_array(XOOPS_GROUP_ADMIN, $this->userGroups)) {
			$groupLimitWhereClause = "WHERE groupid IN (".implode(", ", array_filter($this->userGroups, 'is_numeric')).")";
		}

		// Get groups
		$groupsSql = "SELECT groupid, `name`, description FROM " . $this->db->prefix('groups') . " $groupLimitWhereClause ORDER BY name";
		$groupsResultIds = $this->db->query($groupsSql);
		$groupsResultNames = $this->db->query($groupsSql); // duplicate this since fetchColumn will move to next row... but we want all rows in both arrays... probably not better than just iterating through results with fetchArray, but something different
		$groupIds = $this->db->fetchColumn($groupsResultIds, 0); // groupid column 0
		$groupNames = $this->db->fetchColumn($groupsResultNames, 1); // name column 1

		$permissions = [];
		$gperm_handler = xoops_gethandler('groupperm');
		foreach($groupIds as $i=>$groupId) {
			$permissions[] = [
				'group_id' => $groupId,
				'group_name' => trans($groupNames[$i]),
				'permissions' => $gperm_handler->getRights($formId, $groupId, getFormulizeModId())
			];
		}

		$formData = $this->form_schemas($formId);

		return [
			'groupids' => $groupIds,
			'form_id' => $formId,
			'form_title' => trans($formData['form']['form_title']),
			'form_permissions' => $permissions
		];

	}

	/**
	 * Get system information
	 * @return array Returns an array with site name, Formulize version, PHP version, database version,
	 * form count, user count, group count, server time, and UTC time.
	 */
	private function system_info()
	{

		global $xoopsConfig;
		$gperm_handler = xoops_gethandler('groupperm');

		// Count forms
		if(in_array(XOOPS_GROUP_ADMIN, $this->userGroups)) {
			$formCountSql = "SELECT COUNT(*) as count FROM " . $this->db->prefix('formulize_id') . " WHERE COALESCE(lockedform, 0) != " . FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED;
			$formCountResult = $this->db->query($formCountSql);
			$formCount = $this->db->fetchArray($formCountResult)['count'];
		} else {
			$formIds = $gperm_handler->getItemIds('view_form', $this->userGroups, getFormulizeModId());
			$formCount = count($formIds);
		}

		// Count users
		$userCount = 'Unavailable';
		if(in_array(XOOPS_GROUP_ADMIN, $this->userGroups)) {
			$userCountSql = "SELECT COUNT(*) as count FROM " . $this->db->prefix('users');
			$userCountResult = $this->db->query($userCountSql);
			$userCount = $this->db->fetchArray($userCountResult)['count'];
		}

		// Count groups
		$groupCount = count($this->userGroups);
		if(in_array(XOOPS_GROUP_ADMIN, $this->userGroups)) {
			$groupCountSql = "SELECT COUNT(*) as count FROM " . $this->db->prefix('groups');
			$groupCountResult = $this->db->query($groupCountSql);
			$groupCount = $this->db->fetchArray($groupCountResult)['count'];
		}

		// Get module metadata
		$module_handler = xoops_gethandler('module');
		$formulizeModule = $module_handler->getByDirname("formulize");
		$metadata = $formulizeModule->getInfo();

		// server time zone is used by DB, so NOW() returns actual server time.
		// PHP is set to UTC
		$timeSQL = "SELECT NOW() as server_time";
		$timeResult = $this->db->query($timeSQL);
		$timeData = $this->db->fetchArray($timeResult);

		// check the version of mariadb or mysql
		$dbVersionData = ['version' => 'Unavailable'];
		if(in_array(XOOPS_GROUP_ADMIN, $this->userGroups)) {
			$dbVersionSQL = "SELECT @@version as version";
			$dbVersionResult = $this->db->query($dbVersionSQL);
			$dbVersionData = $this->db->fetchArray($dbVersionResult);
		}

		return [
			'site_name' => $xoopsConfig['sitename'] ?? 'Unknown',
			'formulize_version' => $metadata['version'] ?? 'Unknown',
			'formulize_mcp_version' => FORMULIZE_MCP_VERSION,
			'author' => $metadata['author'] ?? 'Unknown',
			'license' => $metadata['license'] ?? 'Unknown',
			'php_version' => PHP_VERSION,
			'db_version' => $dbVersionData['version'] ?? 'Unknown',
			'form_count' => $formCount,
			'user_count' => $userCount,
			'group_count' => $groupCount,
			'server_timezone' => $xoopsConfig['server_TZ'] ?? 'Unknown',
			'server_time' => $timeData['server_time'] ?? 'Unknown',
			'utc_time' => date('Y-m-d H:i:s', time()),
			'authenticated_user_details' => $this->getAuthenticatedUserDetails()
		];
	}

	/**
	 * Get groups that the user is a member of, or all groups if the user is a webmaster
	 * @return array Returns an array with 'groups' (list of groups) and 'group_count' (number of groups). Each group is an associative array with 'groupid', 'name', and 'description.
	 */
	private function groups_list($group_id = 0, $user_id = 0, $groupIds = [], $names = [])
	{

		$group_id = intval($group_id);
		$user_id = intval($user_id);

		$groupIdsToUse = $user_id ? $this->getGroupIdsFromUserId($user_id) : ($this->isUserAWebmaster() ? [] : $this->userGroups);

		$groupLimitWhereClause = "";
		// if a group id is requested, allow for webmasters and members of the group
		if($group_id AND ($this->isUserAWebmaster() OR in_array($group_id, $groupIdsToUse))) {
			$groupLimitWhereClause = "WHERE groupid = $group_id"; // already sanitized by intval above

		// otherwise, if a set of group ids has been determined, either from a passed in user, or the authenticated user, limit to those groups
		} elseif(!$group_id AND !empty($groupIdsToUse)) {
			$groupLimitWhereClause = "WHERE groupid IN (".implode(", ", array_filter($groupIdsToUse, 'is_numeric')).")";

		// otherwise, no limits specified, so if they're not a webmaster, then this is not allowed
		} elseif($this->isUserAWebmaster() == false) {
			throw new FormulizeMCPException(
				"Permission denied: user does not have access to this group information.",
				'authentication_error'
			);
		}

		// Caller-supplied filters, on top of whatever the permission check above already restricts to.
		// The two are combined with OR, not AND: both of them mean "groups I am asking for", and a group
		// that is both one of the named ids and a name match is a coincidence rather than an intent, so
		// ANDing them would almost always return nothing.
		$askedForSpecificGroups = false;
		$wantedClauses = [];
		if(!empty($groupIds)) {
			$askedForSpecificGroups = true;
			$wanted = array_filter(array_map('intval', (array) $groupIds));
			$wantedClauses[] = "groupid IN (".($wanted ? implode(',', $wanted) : '0').")";
		}
		if(!empty($names)) {
			$askedForSpecificGroups = true;
			foreach((array) $names as $name) {
				if(trim((string) $name) !== '') {
					$wantedClauses[] = "name LIKE ".$this->db->quoteString('%'.formulize_db_escape(trim((string) $name)).'%');
				}
			}
		}
		if($askedForSpecificGroups) {
			$groupLimitWhereClause .= ($groupLimitWhereClause ? " AND" : "WHERE")." (".($wantedClauses ? implode(' OR ', $wantedClauses) : '0').")";
		}

		$groupsSql = "SELECT groupid, name, description, is_group_template, form_id, entry_id
			FROM " . $this->db->prefix('groups') . " $groupLimitWhereClause ORDER BY name";
		$groups = [];
		$formBasedGroupsPresent = false;
		$entryGroupsByForm = []; // form id => how many were left out
		if($groupsResult = $this->db->query($groupsSql)) {
			while ($row = $this->db->fetchArray($groupsResult)) {
				$kind = $this->groupKind($row);
				// Entry groups are left out of a general listing on purpose. There is one per entry per
				// category, so a form with a hundred entries produces hundreds of them, and they are all
				// derivable from the template groups plus that form's entries - the name is the entry's
				// principal identifier followed by the category. Listing them would be the largest part of
				// the response and the least informative part of it. A caller that asks for one by id or by
				// name gets it, because that is an explicit request rather than a general listing.
				if($kind === 'form_based_entry' AND !$askedForSpecificGroups) {
					$formBasedGroupsPresent = true;
					$formId = intval($row['form_id']);
					$entryGroupsByForm[$formId] = ($entryGroupsByForm[$formId] ?? 0) + 1;
					continue;
				}
				$group = [
					'groupid' => $row['groupid'],
					'name' => $row['name'],
					'description' => $row['description'],
					'group_kind' => $kind,
				];
				if($kind !== 'regular') {
					$formBasedGroupsPresent = true;
					$group['comes_from_form'] = intval($row['form_id']);
					if($kind === 'form_based_entry') {
						$group['comes_from_entry'] = intval($row['entry_id']);
					}
					if($kind === 'form_based_template') {
						$group['entries_in_that_form'] = $this->entryCountForForm(intval($row['form_id']));
					}
				}
				$groups[] = $group;
			}
		}

		$response = [
			'groups' => $groups,
			'group_count' => count($groups),
		];
		if($entryGroupsByForm) {
			$response['form_based_entry_groups_not_listed'] = [];
			foreach($entryGroupsByForm as $formId => $count) {
				$response['form_based_entry_groups_not_listed'][] = [
					'comes_from_form' => $formId,
					'group_count' => $count,
				];
			}
			$response['about_the_groups_not_listed'] = 'Groups generated from the entries in a form are left out of this list, because there is one per entry per category and they would be most of the response. Each is named after the entry it comes from, followed by the category - so to know which exist, look at the entries in the form with get_entries_from_form, and at the template groups listed above for the categories. To work with one directly, ask for it here by name or by id and it will be returned.';
		}
		// only worth explaining when this system actually has them, and stated once rather than against
		// every group, since a system can have hundreds of generated ones
		if($formBasedGroupsPresent) {
			$response['about_form_based_groups'] = $this->describeFormBasedGroups();
		}
		return $response;
	}

	/**
	 * How many entries a form holds, for reporting how many groups a template stands for.
	 * The count is what makes a template group's reach legible: one row saying a template covers a form
	 * with 400 entries carries what 400 listed groups would have, at a fraction of the size.
	 * @param int $formId
	 * @return int|null Null when the form or its data table cannot be read
	 */
	private function entryCountForForm($formId) {
		$form_handler = xoops_getmodulehandler('forms', 'formulize');
		if(!$formObject = $form_handler->get(intval($formId))) {
			return null;
		}
		$table = $this->db->prefix('formulize_'.$formObject->getVar('form_handle'));
		if(!$result = $this->db->query("SELECT COUNT(*) AS entry_count FROM $table")) {
			return null;
		}
		$row = $this->db->fetchArray($result);
		return $row ? intval($row['entry_count']) : null;
	}

	/**
	 * Explain form-based groups, for any tool whose results contain them.
	 *
	 * Shared rather than written twice: the same explanation is owed by the group list and by the
	 * permission report, and two copies of a nine-hundred-word concept drift apart quietly.
	 *
	 * Delivered in the response rather than left to the guide on purpose. A pull-based guide only helps an
	 * assistant that knows it has something to learn, and the failure this prevents is the opposite - one
	 * assistant, shown a template group with no members, confidently concluded that setting permissions on
	 * it would achieve nothing and declined to do it. Nothing about that state prompts a question. So the
	 * decision-critical part has to arrive unbidden, and it only costs anything on calls that return a
	 * form-based group at all.
	 *
	 * SPLIT THIS AT STEP 24 (the guide): the background - how entries-are-groups is enabled, how categories
	 * are created, how entry groups are kept in sync - belongs in the guide, where someone reads it
	 * deliberately. What must stay here is the part that stops the wrong conclusion: a template looks empty
	 * and is not unused, and it is where permissions should be set.
	 *
	 * @return string
	 */
	private function describeFormBasedGroups() {
		return 'A form-based template group is a group associated with a form that has the entries-are-groups setting enabled. Whenever an entry is made in such a form, a form-based entry group is created, and it inherits all its permissions from the corresponding form-based template group. There can be several template groups arising from a single form, each representing a different category of users. There is always at least one, known as "All Users", and a webmaster can create as many additional categories as they wish.

For example, a Departments form with entries-are-groups enabled will automatically generate a form-based template group called "Departments - All Users". A webmaster might choose to add the categories "Managers" and "Staff". Then, when entries such as HR and Legal are created in the Departments form, three groups are created for each entry: HR - All Users, HR - Managers, HR - Staff, and Legal - All Users, Legal - Managers, Legal - Staff. Additional categories are not mandatory, but they are often useful.

A form-based template group has no members of its own, so its membership will look empty, but it is not unused: each form-based entry group automatically receives the permissions its template group has, both when the entry group is created and whenever the template group\'s permissions are changed.

That makes the template groups the right place to set and change permissions that should apply to a given role for every entry group arising from the form. Setting permissions on the form-based entry groups directly is far more fragile: those settings are likely to drift out of sync, and to be overwritten by the template group\'s permissions eventually.';
	}

	/**
	 * Which of the three kinds of group this row is.
	 *
	 * Reported as one value rather than as the two raw columns, because the distinction only makes sense
	 * as a combination - a template has a form and no entry, an entry group has both, and a regular group
	 * has neither - and asking a reader to derive that from two nullable columns is how the distinction
	 * gets missed.
	 *
	 * Both form-based kinds carry the "form_based" prefix on purpose. The admin interface calls these
	 * "Form-based" groups, but it applies that label to a whole row covering the template, its categories
	 * and the groups arising from entries - so the term names the family there, not one member of it.
	 * Naming only the template "form-based" here would quietly narrow a word the administrator reads more
	 * broadly, and the two would then disagree while appearing to match. "Regular" matches the label the
	 * admin interface uses for everything else.
	 *
	 * @param array $row A row from the groups table
	 * @return string 'regular', 'form_based_template' or 'form_based_entry'
	 */
	private function groupKind($row) {
		if(!empty($row['is_group_template'])) {
			return 'form_based_template';
		}
		return !empty($row['entry_id']) ? 'form_based_entry' : 'regular';
	}

	/**
	 * Get the groups that a given user id is a member of
	 */
	private function getGroupIdsFromUserId($user_id) {
		$user_id = intval($user_id);
		$groupIds = [];
		$sql = "SELECT groupid FROM ".$this->db->prefix('groups_users_link')." WHERE uid = $user_id";
		if($result = $this->db->query($sql)) {
			while($row = $this->db->fetchArray($result)) {
				$groupIds[] = $row['groupid'];
			}
		}
		return $groupIds;
	}

	/**
	 * Get a list of the users in the system, all users for webmasters, users in groups the authenticated user can see data from otherwise
	 */
	private function users_list() {
		$limitBy = null;
		$user_id = null;
		if($this->isUserAWebmaster() == false) {
			if($groupIds = $this->groupsAuthenticatedUserCanSeeDataFrom()) {
				$limitBy = " INNER JOIN ".$this->db->prefix('groups_users_link')." as l
				ON l.uid = u.uid WHERE l.groupid IN (".implode(",", $groupIds).")";
			} else {
				$user_id = $this->authenticatedUid;
			}
		}
		$users = [];
		if($result = $this->getUserDetails($user_id, $limitBy)) {
			while ($row = $this->db->fetchArray($result)) {
				$users[] = $this->formatTimestamps($row);
			}
		}
		return [
			'users' => $users,
			'user_count' => count($users),
		];
	}

	/**
	 * Convert any timestamps in the user data to ISO 8601 format
	 */
	private function formatTimestamps($userData) {
		foreach($userData as $k=>$v) {
			// format timestamps as ISO 8601 dates
			if(strstr($k, 'timestamp') !== false) {
				$userData[$k] = $v ? date('c', $v) : null; // dates are stored as unix timestamps and PHP is always set to UTC
			}
		}
		return $userData;
	}

	/**
	 * Query for user data
	 * @param int|null $user_id The ID of a specific user to retrieve, or null for all users
	 * @param string|null $limitBy Optional SQL clause to limit which users are returned, e.g. a JOIN to groups_users_link and a WHERE clause. Strong assumption that this is sanitized by the caller!
	 * @return PDOStatement|false The database result, or false on failure
	 */
	private function getUserDetails($user_id = null, $limitBy = null) {
		$user_id = intval($user_id);
		if(!$limitBy AND $user_id) {
			$limitBy = "WHERE u.uid = ".intval($user_id);
		}
		$fields = "u.uid as user_id, u.uname as name, u.timezone_offset as user_timezone";
		if($this->isUserAWebmaster()) {
			$fields .= ", u.user_regdate as registration_timestamp, u.email as email, u.login_name, u.last_login as last_login_timestamp";
		}
		$sql = "SELECT $fields FROM ".$this->db->prefix('users')." as u $limitBy ORDER BY name";
		return $this->db->query($sql);
	}

	/**
	 * Get the connections between forms, based on the Primary Relationship
	 * Optionally can be limited to the connections of a specific form
	 * Only includes connections if the user has permission for at least one of the forms
	 * Each connection has a string describing the relationship, e.g. "Each Provice has many Cities", and the ids for the two forms involved.
	 * @param int|null $formId The ID of the form to limit connections to, or null for all connections
	 * @return array Returns an array with 'connections' (list of connections) and 'connection_count' (number of connections).
	 */
	private function form_connections_list($formId = null)
	{

		$connections = array();
		$framework_handler = xoops_getmodulehandler('frameworks', 'formulize');
		$primaryRelationshipSchema = $framework_handler->formatFrameworksAsRelationships(array($framework_handler->get(-1)), $formId);
		foreach($primaryRelationshipSchema[0]['content']['links'] as $link) {
			if($this->isSystemForm($link['form1Id']) OR $this->isSystemForm($link['form2Id'])) {
				continue;
			}
			if(security_check($link['form1Id']) OR security_check($link['form2Id'])) {
				$connections[] = [
					'description' => "{$link['each']} {$link['form1']} {$link['has']} {$link['form2']}",
					'form1_id' => $link['form1Id'],
					'form2_id' => $link['form2Id'],
					'form1_connected_element_id' => $link['key1'],
					'form2_connected_element_id' => $link['key2'],
				];
			}
		}
		return [
			'connections' => $connections,
			'connection_count' => count($connections)
		];
	}

	/**
	 * Get SQL for limiting applications based on the forms the user has access to
	 * application_form_link table must be aliased as afl in the query!
	 * @return string SQL snippet for limiting applications based on the user's accessible forms, or empty string if the user is a webmaster
	 */
	private function getLimitAppsSQLForSession() {
		$limitAppsSQL = '';
		if($this->isUserAWebmaster() == false) {
			$formsList = $this->forms_list();
			$forms = isset($formsList['forms']) ? $formsList['forms'] : [];
			$formIds = array_column($forms, 'id_form');
			$limitAppsSQL = (!is_array($formIds) OR empty($formIds)) ? 'AND afl.fid = 0' : 'AND afl.fid IN ('.implode(',', array_filter($formIds, 'is_numeric')).')';
		}
		return $limitAppsSQL;
	}

	/**
	 * List the applications
	 */
	private function applications_list() {
		$limitAppsSQL = $this->getLimitAppsSQLForSession();
		// get the application and form data, in order! Proper order is required for the collection of data below to work
		$sql = "SELECT a.appid as appid, a.name as `name`, a.description as `desc`, f.id_form as form_id, f.form_title as form_title
			FROM ".$this->db->prefix("formulize_application_form_link")." AS afl
			LEFT JOIN ".$this->db->prefix("formulize_applications")." as a
			ON afl.appid = a.appid
			LEFT JOIN ".$this->db->prefix("formulize_id")." as f
			ON afl.fid = f.id_form
			WHERE afl.appid > 0
			$limitAppsSQL ORDER BY a.name, f.form_title";
		if(!$res = $this->db->query($sql)) {
			throw new FormulizeMCPException(
				'Failed to lookup application data. '.$this->db->error(),
				'database_error'
			);
		}
		$menuItemCounts = $this->menuItemCountsByApplication();
		$prevApp = 0;
		$applications = [];
		$forms = [];
		$id = '';
		$name = '';
		$desc = '';
		while($row = $this->db->fetchArray($res)) {
			if($prevApp AND $prevApp != $row['appid']) {
				$applications[] = $this->assignAppDataToApplicationsArray($id, $name, $desc, $forms, $menuItemCounts[intval($id)] ?? 0);
				$forms = [];
			}
			$id = $row['appid'];
			$name = trans($row['name']);
			$desc = trans($row['desc']);
			if((empty($forms) OR !in_array($row['form_id'], array_column($forms, 'form_id'))) AND security_check($row['form_id'])) {
				$forms[] = [
					'form_id' => $row['form_id'],
					'form_title' => trans($row['form_title'])
				];
			}
			$prevApp = $id;
		}
		$applications[] = $this->assignAppDataToApplicationsArray($id, $name, $desc, $forms, $menuItemCounts[intval($id)] ?? 0);
		return [
			'applications' => $applications,
			'application_count' => count($applications)
		];
	}

	/**
	 * Assemble one application for the applications list.
	 * Reports whether the application has custom code the same way form_schemas() reports it for a form,
	 * because otherwise there is nothing to tell an AI assistant that the code exists: an application can
	 * carry code that runs on every page, and without this the only way to find it would be to guess and
	 * call get_custom_code on the off chance.
	 * @return array The application
	 */
	private function assignAppDataToApplicationsArray($id, $name, $desc, $forms, $menuItemCount = 0) {
		return [
			'id' => $id,
			'name' => $name,
			'description' => $desc,
			// the shared check, rather than a file_exists() of its own: an empty code file exists but runs
			// nothing, and reporting it as present sends the reader to get_custom_code for an empty answer.
			// get_application_details reports the same fact, so the two must not decide it differently.
			'custom_code_present' => $this->applicationCustomCodePresent($id),
			'forms' => $forms,
			'menu_item_count' => intval($menuItemCount)
		];
	}

	/**
	 * How many menu items each application has, keyed by application id.
	 *
	 * Counted in its own loop rather than joined into the applications query, because that one joins
	 * applications to forms and so returns a row per form - a menu count joined there would be multiplied by
	 * the number of forms, and the surrounding loop depends on that query's exact shape and ordering.
	 *
	 * Goes through menuItemsForApplication() per application, rather than a single COUNT(*) ... GROUP BY,
	 * so that the count a webmaster sees agrees with what a webmaster gets back from list_menu_items or
	 * get_application_details, and the (usually smaller) count anyone else sees agrees with what they get
	 * back from those same tools - both read the same permission- and group-filtered list this way, at the
	 * cost of more queries than a single aggregate would take.
	 *
	 * @return array appid => number of menu items
	 */
	private function menuItemCountsByApplication() {
		$counts = [];
		$appIdSql = "SELECT appid FROM ".$this->db->prefix('formulize_applications');
		if($result = $this->db->query($appIdSql)) {
			while($row = $this->db->fetchArray($result)) {
				$appId = intval($row['appid']);
				$counts[$appId] = count($this->menuItemsForApplication($appId));
			}
		}
		return $counts;
	}

	/**
	 * Convert the internal screen type stored in the database into the name used with AI assistants.
	 * The internal names are historical and would be misleading on their own: a 'multiPage' screen is
	 * simply what a user calls a form. The old single page 'form' screen type is reported separately as
	 * 'legacy_form' rather than being folded in with the others, because it only exists on a couple of
	 * systems and the form screen tools do not operate on it.
	 * @param string $internalType The type as stored in the formulize_screen table
	 * @return string The name to use when talking to an AI assistant
	 */
	private function friendlyScreenType($internalType) {
		$types = [
			'multiPage' => 'form',
			'form' => 'legacy_form',
			'listOfEntries' => 'list',
			'calendar' => 'calendar',
			'map' => 'map',
			'template' => 'template'
		];
		return $types[$internalType] ?? $internalType;
	}

	/**
	 * List the info about screens, or a single screen
	 * Optionally filtered by a formId. Naturally limits to screens on forms the user has access to.
	 * Optionally get a simple list of just the ids and titles
	 */
	private function screens_list($formId = null, $screenId = null, $simple = false) {
		if($formId) {
			$this->assertNotSystemForm($formId);
		}
		if($formId AND !security_check($formId)) {
			throw new FormulizeMCPException(
				"Permission denied: user does not have access to form $formId.",
				'permission_denied',
			);
		}
		// take passed in form id, otherwise, allow all if the user is an admin
		$formIds = [];
		if($formId) {
			$formIds = [ $formId ];
		} elseif(!in_array(XOOPS_GROUP_ADMIN, $this->userGroups)) {
			$formsList = $this->forms_list();
			$forms = isset($formsList['forms']) ? $formsList['forms'] : [];
			$formIds = array_column($forms, 'id_form');
		}
		$limitScreensByFids = !empty($formIds) ? 'AND fid IN ('.implode(',', array_filter($formIds, 'is_numeric')).')' : '';
		$limitScreensBySid = $screenId ? 'AND sid = '.intval($screenId) : '';
		$notSystemForms = "AND fid NOT IN (SELECT id_form FROM ".$this->db->prefix('formulize_id')." WHERE lockedform = ".FORMULIZE_LOCKEDFORM_SYSTEM_MANAGED.")";
		$sql = "SELECT * FROM ".$this->db->prefix('formulize_screen')." WHERE 1 $limitScreensBySid $limitScreensByFids $notSystemForms ORDER BY fid,title";
		if(!$res = $this->db->query($sql)) {
			throw new FormulizeMCPException(
				'Failed to lookup screen data. '.$this->db->error(),
				'database_error'
			);
		}
		$serializedFields = FormulizeObject::serializedDBFields();
		$screens = [];
		while($row = $this->db->fetchArray($res)) {
			if($formId == $row['fid'] OR security_check($row['fid'])) { // already did security check for formId above
				if($simple) {
					$screens[] = [
						'screen_id' => $row['sid'],
						'screen_title' => $row['title'],
						'screen_type' => $this->friendlyScreenType($row['type'])
					];
				} elseif($screenId) {
					// asked for one screen by id: a failure is about the thing that was asked for, so it is
					// raised rather than summarised
					$screens[] = $this->screenDetails($row, $serializedFields);
				} else {
					// listing many screens: one screen that cannot be read must not take the others with it.
					// The usual cause is a setting still naming an element that has been deleted, which is a
					// fault in that one screen and says nothing about the rest, so it is reported in place.
					try {
						$screens[] = $this->screenDetails($row, $serializedFields);
					} catch (Exception $e) {
						$screens[] = [
							'screen_type' => $this->friendlyScreenType($row['type']),
							'screen_id' => intval($row['sid']),
							'screen_title' => $row['title'],
							'form_id' => intval($row['fid']),
							'could_not_be_read' => $e->getMessage(),
							'about_this_screen' => 'This screen holds a setting that could not be resolved, so its details are not included here. The rest of the screens in this response are unaffected. Call get_screen_details on this screen id to see the error on its own.'
						];
					}
				}
			}
		}
		if($screenId AND empty($screens)) {
			throw new FormulizeMCPException(
				"Permission denied: user does not have access to the screen $screenId.",
				'permission_denied',
			);
		}
		return [
			'screens' => $screens,
			'screen_count' => count($screens)
		];

	}

	/**
	 * Build the full details of one screen, from its formulize_screen row.
	 * Split out of screens_list() so that the two call sites can differ in how they treat a failure: asking
	 * for one screen surfaces it, listing many catches it per screen.
	 * @param array $row The row from formulize_screen.
	 * @param array $serializedFields The registry from FormulizeObject::serializedDBFields().
	 * @return array The screen details.
	 */
	private function screenDetails($row, $serializedFields) {
				{
					$screenSQL = "SELECT * FROM ".$this->db->prefix('formulize_screen_'.strtolower($row['type']))." WHERE sid = ".$row['sid'];
					$screenRes = $this->db->query($screenSQL);
					$screenTypeData = $this->db->fetchArray($screenRes);
					$processedFields = [];
					if(isset($serializedFields['formulize_screen_'.strtolower($row['type'])])) {
						foreach($serializedFields['formulize_screen_'.strtolower($row['type'])] as $field) {
							$screenTypeData[$field] = unserialize($screenTypeData[$field]);
							// tidy up the conditions array
							if($row['type'] == 'multiPage' AND $field == 'conditions') {
								foreach($screenTypeData[$field] as $pageOrdinal=>$pageConditions) {
									$screenTypeData[$field][$pageOrdinal] = $this->tidyUpOldConditionsArrayFormat($pageConditions);
								}
							}
							$processedFields[$field] = true;
						}
					}
					foreach($screenTypeData as $field=>$value) {
						if(!isset($processedFields[$field]) AND is_string($value)) {
							$screenTypeData[$field] = undoAllHTMLChars($value);
							$processedFields[$field] = true;
						}
					}
					// a form screen's intro and thanks text are not columns, but files, read by the screen object exactly as typed
					if($row['type'] == 'multiPage' AND $multiPageScreen = xoops_getmodulehandler('multiPageScreen', 'formulize')->get($row['sid'])) {
						$screenTypeData['introtext'] = (string) $multiPageScreen->getVar('introtext', 'n');
						$screenTypeData['thankstext'] = (string) $multiPageScreen->getVar('thankstext', 'n');
					}
					if($row['type'] == 'listOfEntries') {
						return $this->listScreenDetails($row, $screenTypeData);
					}
					if($row['type'] == 'map') {
						return $this->mapScreenDetails($row, $screenTypeData);
					}
					$screen = ['screen_type' => $this->friendlyScreenType($row['type'])] + $row + $screenTypeData;
					// the only friendly key on an otherwise raw report, because it is the one thing here that
					// a tool can write, and a boolean nobody can read back is a setting nobody can verify
					if($row['type'] == 'multiPage') {
						$screen['is_default_form_screen'] = $this->screenIsTheFormsDefault($row, 'defaultform');
					}
					return $screen;
				}
	}

	/**
	 * Report a list screen in the same vocabulary the create_list_screen and update_list_screen tools accept.
	 *
	 * The raw columns of formulize_screen_listofentries would otherwise come back as things like
	 * "usesearch": 2 and "advanceview": [["handle","",0,"Box"]], which say nothing about what they do and do
	 * not match anything a caller can write. Since a list screen is updated by reading it, changing something
	 * and writing the whole property back (columns, filters and the view settings are all replaced rather than
	 * merged), the read side has to speak the same language as the write side or the round trip does not work.
	 *
	 * @param array $screenRow The row from formulize_screen.
	 * @param array $screenTypeData The row from formulize_screen_listofentries, with its serialized fields already unserialized and its text fields already decoded.
	 * @return array The screen, described in tool vocabulary.
	 */
	private function listScreenDetails($screenRow, $screenTypeData) {
		$value = function($key) use ($screenTypeData) {
			return isset($screenTypeData[$key]) ? $screenTypeData[$key] : null;
		};
		// the inverse of each of the translations buildListScreenProperties() does on the way in. The search
		// types come from the same map the write side uses, flipped, so the two cannot drift.
		$searchTypes = array_flip(formulizeHandler::listScreenSearchTypes());
		$quicksearch = [1 => 'shown', 2 => 'hidden', 0 => 'off'];
		$checkboxes = [0 => 'based_on_delete_permission', 1 => 'all_entries', 2 => 'none'];
		$iconStyles = [FORMULIZE_EDIT_ICON_STYLE_PEN => 'pen', FORMULIZE_EDIT_ICON_STYLE_MAGNIFIER => 'magnifying_glass', FORMULIZE_EDIT_ICON_STYLE_OFF => 'none'];
		$editableShown = [FORMULIZE_EDIT_ICON_STYLE_OFF => 'immediately', FORMULIZE_EDIT_ICON_STYLE_PEN => 'pen', FORMULIZE_EDIT_ICON_STYLE_MAGNIFIER => 'magnifying_glass'];

		$columns = [];
		foreach((array) $value('advanceview') as $column) {
			if(!is_array($column) OR !isset($column[0])) {
				continue;
			}
			$sort = isset($column[2]) ? $column[2] : 0;
			// the row is read straight from the table here rather than through the screen object, so the
			// id-to-handle translation the object does in its accessors has to be repeated
			$reportedColumn = [
				'element' => formulizeHandler::resolveElementHandle($column[0]),
				'search_type' => $searchTypes[$column[3] ?? 'Box'] ?? 'search_box'
			];
			// 1 is a legacy way of saying ascending, from before the direction was stored as a word.
			// Always reported, including 'off', so the shape matches what the write side accepts.
			if($sort === 'DESC') {
				$reportedColumn['sort_direction'] = 'DESC';
			} elseif($sort === 'ASC' OR $sort === 1 OR $sort === '1') {
				$reportedColumn['sort_direction'] = 'ASC';
			} else {
				$reportedColumn['sort_direction'] = 'off';
			}
			if(isset($column[1]) AND $column[1] !== '') {
				$reportedColumn['default_search_value'] = $column[1];
			}
			$columns[] = $reportedColumn;
		}

		$buttons = [];
		foreach($this->listScreenButtonMap() as $friendly => $internal) {
			$buttons[$friendly] = (string) $value($internal);
		}

		$viewEntryScreen = $value('viewentryscreen');
		$screen = $this->screenBaseDetails($screenRow) + [
			'is_default_list_screen' => $this->screenIsTheFormsDefault($screenRow, 'defaultlist'),
			'columns' => $columns,
			'fundamental_filters' => $this->tidyUpOldConditionsArrayFormat($value('fundamental_filters')),
			'entries_per_page' => intval($value('entriesperpage')),
			'view_entry_screen' => (is_numeric($viewEntryScreen) AND intval($viewEntryScreen) > 0) ? intval($viewEntryScreen) : 'default',
			'buttons' => $buttons,
			'custom_buttons' => $this->listScreenCustomButtons((array) $value('customactions')),
			'visibility_scope_label' => (string) $value('usecurrentviewlist'),
			'available_views' => $this->listScreenViewNames((array) $value('limitviews')),
			'default_view' => $this->listScreenDefaultViewsByGroup($value('defaultview')),
			'show_column_headings' => (bool) $value('useheadings'),
			'show_search_boxes' => $quicksearch[intval($value('usesearch'))] ?? 'off',
			'show_entry_count' => (bool) $value('usenumberofentries'),
			'show_hide_repeating_data_switch' => (bool) $value('usetogglerepeatdata'),
			'show_checkboxes' => $checkboxes[intval($value('usecheckboxes'))] ?? 'based_on_delete_permission',
			'entry_link_icon_style' => $iconStyles[intval($value('useviewentrylinks'))] ?? 'none',
			'show_working_message' => (bool) $value('useworkingmsg'),
			'max_characters_per_cell' => intval($value('textwidth')),
			'editable_columns' => array_map(['formulizeHandler', 'resolveElementHandle'], array_values((array) $value('decolumns'))),
			'editable_columns_show_option' => $editableShown[intval($value('dedisplay'))] ?? 'immediately',
			'editable_columns_save_button_text' => (string) $value('desavetext')
		];

		return $screen;
	}

	/**
	 * Report a map screen in the same vocabulary the create_map_screen and update_map_screen tools accept, so it
	 * can be read, changed and written back. The filters are replaced rather than merged on the way in, so the read
	 * side has to speak the same language as the write side or the round trip does not work.
	 *
	 * The tile key is reported only as whether there is one. It reaches every visitor's browser inside the tile
	 * addresses, so it is not secret, but there is no reason to hand it to a model either.
	 *
	 * @param array $screenRow The row from formulize_screen.
	 * @param array $screenTypeData The row from formulize_screen_map, with its serialized fields already unserialized and its text fields already decoded.
	 * @return array The screen, described in tool vocabulary.
	 */
	private function mapScreenDetails($screenRow, $screenTypeData) {
		$value = function($key) use ($screenTypeData) {
			return isset($screenTypeData[$key]) ? $screenTypeData[$key] : null;
		};
		// the row is read straight from the table rather than through the screen object, which stores elements as
		// ids, so they are turned into handles here
		$element = function($key) use ($value) {
			$reference = $value($key);
			return ($reference === null OR $reference === '' OR $reference === '0') ? '' : formulizeHandler::resolveElementHandle($reference);
		};
		$searchTypes = array_flip(formulizeHandler::listScreenSearchTypes());
		$filters = [];
		foreach((array) $value('columns') as $column) {
			if(!is_array($column) OR !isset($column[0]) OR $column[0] === '') {
				continue;
			}
			$filter = [
				'element' => formulizeHandler::resolveElementHandle($column[0]),
				'search_type' => $searchTypes[$column[2] ?? 'Box'] ?? 'search_box'
			];
			if(isset($column[1]) AND $column[1] !== '') {
				$filter['default_search_value'] = $column[1];
			}
			$filters[] = $filter;
		}
		$viewEntryScreen = $value('viewentryscreen');
		$tileset = (string) $value('tileset');
		$screen = $this->screenBaseDetails($screenRow) + [
			'plot_by' => $value('plot_by') == 'shapes' ? 'shapes' : 'points',
			'latitude_element' => $element('lat_element'),
			'shape_element' => $element('shape_element'),
			'longitude_element' => $element('lng_element'),
			'label_element' => $element('label_element'),
			'description_element' => $element('description_element'),
			'search_filters' => $filters,
			'fundamental_filters' => $this->tidyUpOldConditionsArrayFormat($value('fundamental_filters')),
			'filter_button_text' => (string) $value('filter_button_text'),
			'view_entry_screen' => (is_numeric($viewEntryScreen) AND intval($viewEntryScreen) > 0) ? intval($viewEntryScreen) : 'default',
			'show_view_entry_link' => (bool) $value('show_view_entry_link'),
			'open_entries_in' => $value('editdestination') == 'drawer' ? 'drawer' : 'full_screen',
			'add_button_text' => (string) $value('add_button_text'),
			'tileset' => $tileset !== '' ? $tileset : 'osm'
		];
		if($screen['tileset'] == 'custom') {
			$screen['custom_tile_url'] = (string) $value('tileset_url');
			$screen['custom_tile_key_is_set'] = ((string) $value('tileset_key')) !== '';
			$screen['custom_tile_attribution'] = (string) $value('tileset_attribution');
		}
		return $screen;
	}

	/**
	 * Is this screen the one its form falls back to when a link leads to the form without naming a screen?
	 *
	 * A form holds two of these at once - one form screen and one list screen - and which of the two a given
	 * user gets is decided at request time. So this answers only "is this screen the one in its own slot", and
	 * a screen reporting false says nothing about the other slot.
	 *
	 * @param array $screenRow The row from formulize_screen.
	 * @param string $formProperty 'defaultform' or 'defaultlist', ie: the slot this kind of screen occupies.
	 * @return bool
	 */
	private function screenIsTheFormsDefault($screenRow, $formProperty) {
		static $defaults = [];
		$formId = intval($screenRow['fid']);
		if(!isset($defaults[$formId])) {
			// one lookup per form, because a screens list can hold many screens from the same form
			$form_handler = xoops_getmodulehandler('forms', 'formulize');
			$formObject = $form_handler->get($formId);
			$defaults[$formId] = [
				'defaultform' => $formObject ? intval($formObject->getVar('defaultform')) : 0,
				'defaultlist' => $formObject ? intval($formObject->getVar('defaultlist')) : 0
			];
		}
		return $defaults[$formId][$formProperty] === intval($screenRow['sid']);
	}

	/**
	 * Report the properties every screen has, in the vocabulary screenBaseSchema() accepts, so that the base
	 * settings can be read and written back the same way the rest of a screen can.
	 * The alternate URL pair is only reported when the site has that feature switched on, matching the write
	 * side, which only offers those properties under the same condition.
	 * @param array $screenRow The row from formulize_screen.
	 * @return array The base properties.
	 */
	private function screenBaseDetails($screenRow) {
		$base = [
			'screen_type' => $this->friendlyScreenType($screenRow['type']),
			'screen_id' => intval($screenRow['sid']),
			'title' => $screenRow['title'],
			'form_id' => intval($screenRow['fid']),
			'handle' => $screenRow['screen_handle'],
			'anonymous_access_needs_passcode' => (bool) $screenRow['anonNeedsPasscode']
		];
		$config_handler = xoops_gethandler('config');
		$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());
		if(!empty($formulizeConfig['formulizeRewriteRulesEnabled'])) {
			$base['alternate_url'] = (string) $screenRow['rewriteruleAddress'];
			$base['alternate_url_element'] = intval($screenRow['rewriteruleElement'])
				? formulizeHandler::resolveElementHandle($screenRow['rewriteruleElement'])
				: 0;
		}
		return $base;
	}

	/**
	 * Report a list screen's custom buttons in the shape the list screen tools accept, so one can be read,
	 * changed and written back the way the rest of the screen can.
	 *
	 * Buttons that do something the tools do not configure are still reported - they are a large part of what a
	 * screen does, and leaving them out would make the screen look simpler than it is - but they carry
	 * 'configured_in_admin_interface' instead of the writable fields, so an assistant can see that the button
	 * exists without being invited to send it back as though it were an in-row button.
	 *
	 * @param array $customActions The screen's stored customactions.
	 * @return array The buttons.
	 */
	private function listScreenCustomButtons($customActions) {
		$supportedApplyTo = formulizeHandler::listScreenCustomButtonSupportedApplyTo();
		$buttons = [];
		foreach($customActions as $buttonId => $customAction) {
			if(!is_array($customAction)) {
				continue;
			}
			$button = [
				'button_id' => $buttonId,
				'label' => undoAllHTMLChars((string) ($customAction['buttontext'] ?? '')),
				'handle' => $customAction['handle'] ?? ''
			];
			if(!in_array($customAction['applyto'] ?? '', $supportedApplyTo)) {
				$button['configured_in_admin_interface'] = 'This button is set to "'.($customAction['applyto'] ?? '').'", which the list screen tools do not configure. Leave it out of custom_buttons and it stays as it is; naming it there is an error rather than a change.';
				$buttons[] = $button;
				continue;
			}
			$button['confirm_text'] = undoAllHTMLChars((string) ($customAction['popuptext'] ?? ''));
			$button['message_text'] = undoAllHTMLChars((string) ($customAction['messagetext'] ?? ''));
			// groups have been stored both as a plain array and as a serialized string over the years, which is
			// why processCustomButton() copes with both; the same tolerance is needed here
			$groups = $customAction['groups'] ?? [];
			if(is_string($groups)) {
				$groups = @unserialize($groups);
			}
			$button['groups'] = array_map('intval', is_array($groups) ? $groups : []);
			$button['effects'] = [];
			foreach($customAction as $key => $effect) {
				if(!is_numeric($key) OR !is_array($effect)) {
					continue; // the button's own properties sit alongside its effects; only effects are numbered
				}
				// stored as an element id; reported as a handle, because that is the vocabulary every tool
				// that accepts an element uses. Same translation, and the same reason, as conditions.
				// 'action' is not reported: the tools only ever write 'replace', so it is not a field a caller
				// can send back, and reporting it would put something in the read shape that the write shape
				// does not accept. A button an administrator set to append or remove keeps that action until
				// its effects are rewritten here - see applyListScreenCustomButtonChanges().
				$button['effects'][] = [
					'element' => formulizeHandler::resolveElementHandle($effect['element'] ?? ''),
					'value' => $effect['value'] ?? ''
				];
			}
			$buttons[] = $button;
		}
		return $buttons;
	}

	/**
	 * Translate the stored view references of a list screen (limitviews) into the names the list screen tools
	 * use. Anything that is not one of the standard views is the id of a saved view, and is reported as an id.
	 * @param array $views The stored values.
	 * @return array The friendly names and/or saved view ids.
	 */
	private function listScreenViewNames($views) {
		$names = [
			'allviews' => 'every_view',
			'blank' => 'blank',
			FORMULIZE_QUERY_SCOPE_MINE => 'their_own_entries',
			FORMULIZE_QUERY_SCOPE_GROUP => 'their_groups_entries',
			FORMULIZE_QUERY_SCOPE_GLOBAL => 'all_entries'
		];
		$translated = [];
		foreach($views as $view) {
			$translated[] = isset($names[$view]) ? $names[$view] : (is_numeric($view) ? intval($view) : $view);
		}
		return $translated;
	}

	/**
	 * Translate a list screen's stored defaultview (a map of group id => view) into the list of
	 * { group_id, group_name, view } objects the tools take, with the group names added so that the
	 * per-group settings can be understood without a second lookup.
	 * @param mixed $defaultView The stored defaultview value.
	 * @return array The per-group default views.
	 */
	private function listScreenDefaultViewsByGroup($defaultView) {
		if(!is_array($defaultView)) {
			return [];
		}
		$member_handler = xoops_gethandler('member');
		$defaults = [];
		foreach($defaultView as $groupId => $view) {
			$groupObject = $member_handler->getGroup(intval($groupId));
			$translated = $this->listScreenViewNames([$view]);
			$defaults[] = [
				'group_id' => intval($groupId),
				'group_name' => $groupObject ? trans($groupObject->getVar('name')) : 'This group no longer exists',
				'view' => $translated[0]
			];
		}
		return $defaults;
	}

	/**
	 * Tidy up the conditions array format for
	 * Go from parallel arrays where the same key in each belongs together, to an array of arrays, where each item is a sub array with 'element', 'operator', 'value', and 'type' keys.
	 * This is purely for AI readability
	 * @param array $conditions The conditions array to tidy up
	 * @return array The tidied up conditions array
	 */
	private function tidyUpOldConditionsArrayFormat($conditions) {
		$tidiedConditions = formulizeHandler::readableConditionList($conditions);
		return empty($tidiedConditions) ? $conditions : $tidiedConditions;
	}

	/**
	 * Check if the user is a member of one or more groups
	 * Webmasters always pass regardless of their memberships
	 * @param array groups - an array of group ids to check
	 * @param boolean matchAll - a flag to indicate whether the user must be in all the groups or only one
	 * @return boolean returns true if the user is a member of a group (or all groups if matchAll is true), or false. Webmasters always return true.
	 */
	private function userBelongsToGroups($groups, $matchAll = false) {
		if(in_array(XOOPS_GROUP_ADMIN, $this->userGroups)) {
			return true;
		} else {
			foreach($groups as $groupId) {
				if(in_array($groupId, $this->userGroups) AND $matchAll == false) {
					return true;
				} elseif(!in_array($groupId, $this->userGroups) AND $matchAll == true) {
					return false;
				}
			}
		}
		return $matchAll; // we're still here, so either they matched none (when matchAll is false) or they matched them all (when matchAll is true)
	}

}
