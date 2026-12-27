// need to be global!
// Keep what is already set up if this file runs again in the same page, so the conditional elements there keep working.
// The drawer skips a file the page has, but not a newer version of it. The drawer's form adds its own entries, which are
// keyed by entry id.
var conditionalHTML = window.conditionalHTML || new Array();
var governedElements = window.governedElements || new Array();
var relevantElements = window.relevantElements || new Array();
var oneToOneElements = window.oneToOneElements || new Array();
var elementScreenIds = window.elementScreenIds || new Array();
var elementFrids = window.elementFrids || new Array();
var elementIsSimpleDisplayCondition = window.elementIsSimpleDisplayCondition || new Array();

var conditionalCheckInProgress = window.conditionalCheckInProgress || 0;
var currentlyProcessingHandles = window.currentlyProcessingHandles || {};
var completedHandlesInCurrentCascade = window.completedHandlesInCurrentCascade || {};

function callCheckCondition(name, callHistory = []) {
	if(callHistory.length === 0) {
		completedHandlesInCurrentCascade = {};
	}
	if(currentlyProcessingHandles[name] || completedHandlesInCurrentCascade[name]) {
		return;
	}

	// Mark this handle as being processed
	currentlyProcessingHandles[name] = true;

	const checks = [];
  const relevantElementSets = [];
	const relevantElementSetsUseOneToOne = [];
	var oneToOne;
	for(key in governedElements[name]) {
		var markupHandle = governedElements[name][key];
		var oneToOneKey = relevantElements[markupHandle].findIndex(element => element === name);
		oneToOne = false;
		if(oneToOneKey > -1) {
			oneToOne = oneToOneElements[markupHandle][oneToOneKey];
		}
		elementValuesForURL = getRelevantElementValues(markupHandle, oneToOne);
    if(elementValuesForURL in relevantElementSets == false) {
			relevantElementSetsUseOneToOne[elementValuesForURL] = oneToOne;
      relevantElementSets[elementValuesForURL] = new Array();
    }
    relevantElementSets[elementValuesForURL].push(markupHandle);
  }
	for(elementValuesForURL in relevantElementSets) {
		checks.push(checkCondition(relevantElementSets[elementValuesForURL], elementValuesForURL, relevantElementSetsUseOneToOne[elementValuesForURL]));
	}
	var results = jQuery.when.apply(jQuery, checks);
	results.done(function() {
		// if only one operation sent, then results are flat and not in an array. Make an array to standardize what we're working with.
		if(typeof arguments[0] === 'string') {
			arguments[0] = new Array(arguments[0]);
		}
		const deferredCalls = [];
		jQuery.each(arguments, function(index, responseData) {
			if(Array.isArray(responseData) === false || 0 in responseData === false) {
				conditionalCheckInProgress = 0;
				return false;
			}
			try {
				var result = JSON.parse(responseData[0]);
			} catch (e) {
				conditionalCheckInProgress = 0;
				return false;
			}
			if(result) {
				try {
					elements = result.elements;
					for(key in elements) {
						var handle = elements[key].handle;
						var data = elements[key].data;
						if(typeof data === 'string') {
							data = data.trim();
						}
						// Determine if we should render based on element type
						var isSimpleDisplayCondition = (typeof elementIsSimpleDisplayCondition[handle] !== 'undefined' && elementIsSimpleDisplayCondition[handle]);
						var elementCurrentlyHidden = (window.document.getElementById('formulize-'+handle) !== null && window.document.getElementById('formulize-'+handle).style.display == 'none');
						var shouldRender = false;
						
						// a grid that's already showing is redrawn around its fields, whatever kind of condition it has
						var gridIsDone = data && data != '{NOCHANGE}' && !elementCurrentlyHidden && redrawGridAroundFields(handle, data);
						
						if(data && data != '{NOCHANGE}' && !gridIsDone) {
							if(isSimpleDisplayCondition) {
								// For simple display conditions: only render if element is currently hidden
								// Don't render if already visible to preserve user's work
								shouldRender = elementCurrentlyHidden;
							} else {
								// For dynamic content conditions: render if element is hidden or HTML changed
								shouldRender = elementCurrentlyHidden || conditionalHTMLHasChanged(handle, data);
							}
						}
						
						if(shouldRender) {
							jQuery('#formulize-'+handle).empty();
							jQuery('#formulize-'+handle).append(data);
							// unless it is a hidden element, show the table row...
							if(parseInt(String(data).indexOf("input type='hidden'"))!=0) {
								if(window.document.getElementById('formulize-'+handle) !== null) {
									window.document.getElementById('formulize-'+handle).style.display = null; // doesn't need real value, just needs to be not set to 'none'
								}
								ShowHideTableRow(handle,false,0); // because the newly appended row will have full opacity so immediately make it transparent
								ShowHideTableRow(handle,true,1000);
								if (typeof window['formulize_initializeAutocomplete'+handle] === 'function') {
									window['formulize_initializeAutocomplete'+handle]();
								}
								// element id comes from the handle being rendered (de_fid_entry_elementId), not the global partsArray, which holds whatever checkCondition processed last
								var renderedElementId = handle.split('_')[3];
								if (typeof window['formulize_conditionalElementUpdate'+renderedElementId] === 'function') {
									window['formulize_conditionalElementUpdate'+renderedElementId](handle);
								}
							}
							// Update stored HTML when rendering
							assignConditionalHTML(handle, data);
						} else if( !data && window.document.getElementById('formulize-'+handle) !== null && window.document.getElementById('formulize-'+handle).style.display != 'none') {
							ShowHideTableRow(handle,false,1000,true);
						}
						// Check for deferred calls regardless of rendering - dependent elements need to react to changes
						if(data != '{NOCHANGE}') {
							// now check if this element has a value, and governed elements, in which case we need to defer a call to check the governed elements' conditions
							if(typeof governedElements[handle] !== 'undefined' && callHistory.indexOf(handle) === -1 && elementHasValue(handle)) {
								deferredCalls.push(handle);
							}
							if(typeof governedElements[handle+'[]'] !== 'undefined' && callHistory.indexOf(handle+'[]') === -1 && elementHasValue(handle+'[]')) {
								deferredCalls.push(handle+'[]');
							}
						}
						conditionalCheckInProgress = conditionalCheckInProgress > 0 ? conditionalCheckInProgress - 1 : 0;
					}
				} catch (e) {
					conditionalCheckInProgress = 0;
					return false;
				}
			}
		});

		completedHandlesInCurrentCascade[name] = true;
		delete currentlyProcessingHandles[name];
		var newCallHistory = callHistory.slice();
		newCallHistory.push(name);
		var uniqueDeferredCalls = deferredCalls.filter(function(value, index, self) {
			return self.indexOf(value) === index;
		});
		uniqueDeferredCalls.forEach(function(deferredHandle) {
			callCheckCondition(deferredHandle, newCallHistory);
		});
	});
}

/**
 * Redraw a grid that's already showing, and keep the fields that people could have entered something in. The new copy replaces everything
 * else: the captions, which can refer to the values of other elements, the cells of any elements that appear or disappear, and the
 * cells where the contents have changed because they depend on the values of other elements. See formulize_gridCellVersionAttribute().
 * @param {string} handle - The element handle (e.g., 'de_8_new_153')
 * @param {string} data - The new HTML for the element
 * @returns {boolean} - True if the element is a grid that's showing, so there's nothing more to do for it
 */
function redrawGridAroundFields(handle, data) {
	var container = window.document.getElementById('formulize-'+handle);
	var grid = container !== null ? container.querySelector('[data-formulize-grid="'+handle+'"]') : null;
	if(grid === null) {
		return false;
	}
	// Compared as it is, and not with conditionalHTMLHasChanged(), because that runs the scripts in the data. They would set up the
	// fields that are kept a second time, and an autocomplete would forget that something was chosen in it.
	// It's kept with the grid that's in the page, because another entry opened in the drawer can have a grid with the same handle.
	if(grid.formulizeGridData === data) {
		return true;
	}
	// Nothing in a template runs, and the copy's scripts run when it goes in the page. So the scripts of the cells that are replaced here never do.
	var template = window.document.createElement('template');
	template.innerHTML = data;
	var newContents = window.document.importNode(template.content, true);
	var entryPrefix = handle.substring(0, handle.lastIndexOf('_') + 1); // ie: 'de_8_new_'
	var isEditable = function(cell) { return cell.querySelector('[name^="decue_"]') !== null; };
	var fieldInUse = window.document.activeElement;
	var appearing = [];
	newContents.querySelectorAll('[data-formulize-grid-element]').forEach(function(newCell) {
		var elementId = newCell.getAttribute('data-formulize-grid-element');
		var cell = container.querySelector('[data-formulize-grid-element="'+elementId+'"]');
		if(cell !== null && isEditable(cell) && isEditable(newCell) && cell.getAttribute('data-formulize-cell-version') === newCell.getAttribute('data-formulize-cell-version')) {
			newCell.parentNode.replaceChild(cell, newCell);
		} else {
			destroyCKEditor(entryPrefix+elementId+'_tarea');
			appearing.push(elementId);
		}
	});
	while(container.firstChild) {
		container.removeChild(container.firstChild);
	}
	container.appendChild(newContents);
	container.querySelector('[data-formulize-grid]').formulizeGridData = data;
	appearing.forEach(function(elementId) {
		if(typeof initializeCKEditor === 'function') { initializeCKEditor(entryPrefix+elementId+'_tarea'); }
	});
	if(fieldInUse !== null && fieldInUse !== window.document.activeElement && container.contains(fieldInUse)) {
		fieldInUse.focus(); // moving a field takes the focus from it
	}
	return true;
}

function captureDataAsInDOM(data) {
	jQuery('#conditionalHTMLCapture').empty();
	jQuery('#conditionalHTMLCapture').append(data);
	let capturedHTML = window.document.getElementById('conditionalHTMLCapture').innerHTML.trim();
	jQuery('#conditionalHTMLCapture').empty();
	return capturedHTML;
}

function assignConditionalHTML(handle, data = '') {
	if(!data && jQuery('#formulize-'+handle).length > 0) {
		data = window.document.getElementById('formulize-'+handle).innerHTML.trim();
	}
	conditionalHTML[handle] = '';
	if(data) {
		conditionalHTML[handle] = captureDataAsInDOM(data);
	}
}

function conditionalHTMLHasChanged(handle, data) {
	if(typeof conditionalHTML[handle] === 'undefined') {
		return true;
	}
  return conditionalHTML[handle] != captureDataAsInDOM(data);
}

function checkCondition(relevantElementSet, elementValuesForURL, oneToOne) {
	var oneToOneAdded = false;
	var elementIds = '';
	var elementIdsSep = '';
	var incrementCount = 0; // Track how many we increment
	// The page's screen and relationship are defaults for elements set up by custom code that doesn't give them. The drawer
	// can put another form in the page, with its own.
	var screenIdToUse = FORMULIZE.SCREEN_ID;
	var fridToUse = FORMULIZE.FRID;

	for(k in relevantElementSet) {
		conditionalCheckInProgress = conditionalCheckInProgress + 1;
		incrementCount++; // Track increments
		var markupHandle = relevantElementSet[k];
		partsArray = markupHandle.split('_');
		elementIds = elementIds + elementIdsSep + partsArray[3];
		entryId = partsArray[2]; // assuming all the same!
		fid = partsArray[1]; // assuming all the same!
		// Use element-specific screen ID if available
		if(typeof elementScreenIds[markupHandle] !== 'undefined' && elementScreenIds[markupHandle] !== null) {
			screenIdToUse = elementScreenIds[markupHandle];
		}
		// Use the relationship of the form the element is in, if available
		if(typeof elementFrids[markupHandle] !== 'undefined' && elementFrids[markupHandle] !== null) {
			fridToUse = elementFrids[markupHandle];
		}
		if(oneToOne && oneToOneAdded == false && oneToOneElements[markupHandle]['onetoonefrid'] && partsArray[1] != oneToOneElements[markupHandle]['onetoonefid']) {
				elementValuesForURL = elementValuesForURL + '&onetoonekey=1&onetoonefrid='+oneToOneElements[markupHandle]['onetoonefrid']+'&onetoonefid='+oneToOneElements[markupHandle]['onetoonefid']+'&onetooneentries='+oneToOneElements[markupHandle]['onetooneentries']+'&onetoonefids='+oneToOneElements[markupHandle]['onetoonefids'];
				oneToOneAdded = true;
		}
		elementIdsSep = ',';
	}
	return jQuery.post(FORMULIZE.XOOPS_URL+"/modules/formulize/formulize_xhr_responder.php?uid="+FORMULIZE.XOOPS_UID+"&sid="+screenIdToUse+"&op=get_element_row_html&elementId="+elementIds+"&entryId="+entryId+"&fid="+fid+"&frid="+fridToUse+elementValuesForURL)
		.fail(function() {
			// Network error - decrement the counter
			conditionalCheckInProgress = Math.max(0, conditionalCheckInProgress - incrementCount);
		});
}

/**
 * Get the current value(s) of a single form element by its handle
 * @param {string} handle - The element handle (e.g., 'de_8_new_153' or 'de_8_new_153[]')
 * @returns {*} - The value (string, array, or undefined if element not found)
 */
function getElementValue(handle) {
	var nameToUse;
	if(handle.indexOf('[]')!=-1) { // grab multiple value elements from a different tag
		nameToUse = '[jquerytag='+handle.substring(0, handle.length-2)+']';
	} else {
		nameToUse = '[name='+handle+']';
	}
	if(jQuery('#subentry-dialog '+nameToUse).length > 0) {
		nameToUse = '#subentry-dialog '+nameToUse;
	}
	if(jQuery(nameToUse).length > 0) {
		var elementType = jQuery(nameToUse).attr('type');
		if(elementType == 'radio') {
			return jQuery(nameToUse+':checked').val();
		} else if(elementType == 'checkbox') {
			var selectedItems = new Array();
			jQuery(nameToUse).map(function() {
				if(jQuery(this).attr('checked')) {
					var foundval = jQuery(this).attr('value');
					selectedItems.push(foundval);
				} else {
					selectedItems.push('');
				}
			});
			return selectedItems;
		} else if(handle.indexOf('[]')!=-1 && elementType == 'hidden') { // multi select auto complete
			var selectedItems = new Array();
			jQuery(nameToUse).map(function() {
				var foundval = jQuery(this).attr('value');
				selectedItems.push(foundval);
			});
			return selectedItems;
		} else {
			return jQuery(nameToUse).val();
		}
	}
	return undefined;
}

/**
 * Check if an element has a non-empty value
 * @param {string} handle - The element handle
 * @returns {boolean} - True if element has a value, false if empty/blank
 */
function elementHasValue(handle) {
	var value = getElementValue(handle);
	if(value === undefined || value === null || value === '') {
		return false;
	}
	if(Array.isArray(value)) {
		// For arrays, check if there's at least one non-empty value
		for(var i = 0; i < value.length; i++) {
			if(value[i] !== '' && value[i] !== null && value[i] !== undefined) {
				return true;
			}
		}
		return false;
	}
	return true;
}

function getRelevantElementValues(markupHandle, oneToOne=false) {
	var ret = '';
	var elements = relevantElements[markupHandle];
	for(var key in elements) {
		if(oneToOne && oneToOneElements[markupHandle][key] == false) {
			continue;
		}
		var handle = elements[key];
		var formulize_selectedItems = getElementValue(handle);

		if(formulize_selectedItems !== undefined) {
			if(Array.isArray(formulize_selectedItems)) {
				for(var k in formulize_selectedItems) {
					ret = ret + '&'+handle+'='+encodeURIComponent(formulize_selectedItems[k]);
				}
			} else {
				ret = ret + '&'+handle+'='+encodeURIComponent(formulize_selectedItems);
			}
		}
	}
	return ret;
}


function ShowHideTableRow(handle, show, speed, empty = false)
{
    var childCellsSelector = jQuery('#formulize-'+handle).children();
    var ubound = childCellsSelector.length - 1;
    var lastCallback = null;

    childCellsSelector.each(function(i)
    {
        // Only execute the callback on the last element.
        if (ubound == i && empty)
            lastCallback = function() { destroyCKEditor(handle+'_tarea'); jQuery('#formulize-'+handle).empty(); window.document.getElementById('formulize-'+handle).style.display = 'none'; }

        if (show)
        {
            if(ubound == i) {
                if(typeof initializeCKEditor === 'function') { initializeCKEditor(handle+'_tarea'); }
            }
            jQuery(this).fadeIn(speed, lastCallback);
        }
        else
        {
            jQuery(this).fadeOut(speed, lastCallback);
        }
    });
}

// tear down the rich text editor for an element that is being removed from the page, otherwise the editor instance is leaked and a stale reference is left behind in CKEditors
function destroyCKEditor(editorID)
{
    if(typeof CKEditors !== 'undefined' && CKEditors[editorID]) {
        CKEditors[editorID].destroy().catch( error => { console.error( error ); } );
        delete CKEditors[editorID];
    }
}
