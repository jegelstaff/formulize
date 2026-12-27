// elementId is the hidden element we're interacting with - can be a series of elements with [] which would be the case if multiple is set
// value is the value we're setting
// change is a flag to indicate if we trigger a change on the element when we do this
// multiple indicates if this is a multi-select autocomplete
function setAutocompleteValue(elementId, value, change, multiple) {
  if(multiple) {
		var targetElementId = 'last_selected_'+elementId;
	} else {
		var targetElementId = elementId;
	}
	jQuery('#'+targetElementId).val(value);
	if(!multiple) {
		var chosenThumbnails = jQuery('#'+elementId+'_thumbnails');
		chosenThumbnails.empty();
		if(formulizeAutocompleteThumbnails(elementId, value).length) {
			chosenThumbnails.append(formulizeBuildLinkedThumbnails(formulizeAutocompleteThumbnails(elementId, value)));
		}
	}
	if(change && !multiple) {
		jQuery('#'+elementId).trigger('change');
	}
	formulizechanged=1;
}

// ---------------------------------------------------------------------------
// Thumbnails, for linked entries that include images. The search results say
// which options have them (see formulize_quickselect.php), and they are
// remembered here, by element and value, for when an option is chosen.
// ---------------------------------------------------------------------------
window.formulizeAutocompleteThumbnailUrls = window.formulizeAutocompleteThumbnailUrls || {};

function formulizeAutocompleteThumbnails(elementId, value) {
	var known = window.formulizeAutocompleteThumbnailUrls[elementId] || {};
	// an option can have the same text as something every object has, such as constructor
	return Object.prototype.hasOwnProperty.call(known, value) ? known[value] : [];
}

// Structure must match linkedThumbnailsMarkup() in class/baseClassForLists.php.
// An image that can't be loaded is removed, such as when the user isn't allowed to see it.
function formulizeBuildLinkedThumbnails(urls) {
	var container = jQuery('<span></span>').addClass('formulize-linked-thumbnails');
	for(var i = 0; i < urls.length; i++) {
		jQuery('<img />')
			.addClass('formulize-linked-thumbnail')
			.bind('error', function() { jQuery(this).remove(); })
			.bind('load', function() {
				// portrait images are drawn bigger, see formulize.css
				if(this.naturalHeight > this.naturalWidth) {
					jQuery(this).addClass('formulize-linked-thumbnail-portrait');
				}
			})
			.attr('alt', '')
			.attr('src', urls[i])
			.appendTo(container);
	}
	return container;
}

// ---------------------------------------------------------------------------
// Partial matches. A search finds the options that contain all the words typed.
// When there are none, but some options contain some of the words, the menu has
// an item that offers them, and choosing it searches again to show them.
// ---------------------------------------------------------------------------
var formulizeAutocompleteWantsPartialMatches = false;

function formulizeShowPartialAutocompleteMatches(elementId) {
	// wait until jQuery UI has closed the menu, which it does after an item is chosen
	setTimeout(function() {
		formulizeAutocompleteWantsPartialMatches = elementId;
		jQuery('#'+elementId+'_user').autocomplete('search');
		formulizeAutocompleteWantsPartialMatches = false;
	}, 0);
}

// The part of the search request that asks for partial matches. Only the search started above has it.
function formulizePartialAutocompleteParameter(elementId) {
	return formulizeAutocompleteWantsPartialMatches === elementId ? '&partial=1' : '';
}

// ---------------------------------------------------------------------------
// Filling in the whole entry for a new value, in a linked autocomplete that's
// set to do that. The form its options come from opens in the drawer, with what
// the user typed in it, and when the drawer closes, the new entry is selected.
// ---------------------------------------------------------------------------

// settings are from getNewEntryFormSettings() in class/selectElement.php
function formulizeOpenNewAutocompleteEntry(elementId, multiple, settings) {
	var box = jQuery('#'+elementId+'_user');
	var typedText = box.val();
	var openForm = function() {
		// a conditional element that's still on its way needs the form it's for to be there when it arrives
		if(typeof formulize_waitForConditionalElements === 'function' && formulize_waitForConditionalElements(openForm)) {
			return;
		}
		// where the new entry's starting values come from. See formulize_startingValuesForNewEntry() in functions.php.
		var startingValues = {
			source: 'element',
			id: settings.elementId,
			entry: settings.entryId,
			text: typedText,
			fields: formulizeMappedAutocompleteValues(settings.mappedFields)
		};
		box.blur(); // so what the box does when the user leaves it is done before the drawer opens
		window.formulize.drawer.openNewEntry({
			fid: settings.fid,
			sid: settings.sid,
			startingValues: startingValues,
			onClosed: function(newEntryId) {
				if(newEntryId) {
					formulizeSelectNewAutocompleteEntry(elementId, multiple, settings, newEntryId);
				} else {
					box.val(typedText).focus();
				}
			}
		});
	};
	// wait until jQuery UI has closed the menu, which it does after an item is chosen
	setTimeout(openForm, 0);
}

// The values of the fields that the element's settings map to the new entry, as they are on the page now, by the names
// of the fields. A field that takes several values, such as checkboxes, gives a list of them.
function formulizeMappedAutocompleteValues(fieldNames) {
	if(fieldNames.length && typeof updateCKEditors === 'function') {
		updateCKEditors(); // copies rich text into its fields
	}
	var values = {};
	jQuery.each(fieldNames, function(i, fieldName) {
		jQuery.each(jQuery('[name="'+fieldName+'"], [name="'+fieldName+'[]"]').serializeArray(), function(j, field) {
			if(field.name == fieldName) {
				values[fieldName] = field.value;
			} else {
				values[fieldName] = values[fieldName] instanceof Array ? values[fieldName] : [];
				values[fieldName].push(field.value);
			}
		});
	});
	return values;
}

// The new entry isn't among the options the page has, so ask for what its option would be
function formulizeSelectNewAutocompleteEntry(elementId, multiple, settings, newEntryId) {
	// The entry is saved by now, so if it can't be selected, say so. Otherwise the box is just empty, and people could make the entry again.
	var offerToTryAgain = function() {
		if(window.confirm(formulizeAutocompleteText('newEntryNotSelected'))) {
			formulizeSelectNewAutocompleteEntry(elementId, multiple, settings, newEntryId);
		}
	};
	jQuery.ajax({
		url: settings.optionUrl,
		data: { entryId: newEntryId },
		dataType: 'json',
		success: function(option) {
			if(!option) { // the server found no such entry, or the user can't see it
				offerToTryAgain();
				return;
			}
			formulizePrepareAutocompleteResults(elementId, [option]);
			if(multiple) {
				formulizeAddMultiAutocompleteValue(elementId, option.value, option.label);
			} else {
				jQuery('#'+elementId+'_user').val(option.label);
				setAutocompleteValue(elementId, option.value, 1, multiple);
				window[elementId+'_clearbox'] = false; // see formulize_renderQuickSelect() in class/selectElement.php
			}
		},
		error: offerToTryAgain
	});
}

// ---------------------------------------------------------------------------
// An option has to be clicked, or reached with the keyboard. Pointing at one
// only highlights it, so leaving the box doesn't pick whatever the pointer
// happened to be over.
// ---------------------------------------------------------------------------
var formulizeAutocompletePointedAt = {}; // by element, whether the pointer made the latest highlight in the menu

// Called when an option is highlighted. Returns true if the pointer did it.
// jQuery UI wraps the event that moved the focus in events of its own, so look through all of them.
function formulizeAutocompleteFocusIsFromMouse(elementId, event) {
	var fromMouse = false;
	while(event && !fromMouse) {
		fromMouse = /^mouse/.test(event.type);
		event = event.originalEvent;
	}
	formulizeAutocompletePointedAt[elementId] = fromMouse;
	return fromMouse;
}

// jQuery UI picks the highlighted option when the user leaves the box with Tab, so remove a highlight the pointer made
function formulizeAutocompleteIgnorePointerOnTab(elementId, event) {
	var widget = jQuery('#'+elementId+'_user').data('ui-autocomplete');
	if(event.keyCode == 9 && formulizeAutocompletePointedAt[elementId] && widget && widget.menu.active) {
		widget.menu.blur();
	}
}

// Called with each set of search results, before the menu is drawn.
// Remembers the thumbnails, and makes the menu show them, and any links. Returns the results.
function formulizePrepareAutocompleteResults(elementId, items) {
	var known = window.formulizeAutocompleteThumbnailUrls[elementId] || {};
	var needsDrawing = false;
	for(var i = 0; i < items.length; i++) {
		if(items[i].thumbnails) {
			known[items[i].value] = items[i].thumbnails;
			needsDrawing = true;
		}
		if(items[i].link) {
			needsDrawing = true;
		}
	}
	window.formulizeAutocompleteThumbnailUrls[elementId] = known;
	// the admin UI's older jQuery UI has no 'ui-autocomplete' data, and nothing there has thumbnails
	var widget = needsDrawing ? jQuery('#'+elementId+'_user').data('ui-autocomplete') : null;
	if(widget && !widget.formulizeDrawsItems) {
		widget.formulizeDrawsItems = true;
		var drawItem = widget._renderItem;
		widget._renderItem = function(ul, item) {
			var menuItem = drawItem.call(this, ul, item);
			// newer versions of jQuery UI put the text in a wrapper inside the item
			var wrapper = menuItem.children('.ui-menu-item-wrapper, div').first();
			var content = wrapper.length ? wrapper : menuItem;
			if(item.link) {
				// make the link's words look like a link. The whole item can be clicked, or chosen with the keyboard.
				// They're at the end of the label, and what the user typed, which is before them, could have the same words in it.
				var linkStart = item.label.lastIndexOf(item.link.text);
				menuItem.attr('aria-label', item.label);
				content.empty()
					.append(document.createTextNode(item.label.substring(0, linkStart)))
					.append(jQuery('<span></span>').addClass('formulize-autocomplete-link').text(item.link.text))
					.append(document.createTextNode(item.label.substring(linkStart + item.link.text.length)));
			}
			if(item.thumbnails) {
				content
					.addClass('formulize-autocomplete-option-with-thumbnail')
					.prepend(formulizeBuildLinkedThumbnails(item.thumbnails));
			}
			return menuItem;
		};
	}
	return items;
}

// Add a value to the ones chosen in an autocomplete that allows several
function formulizeAddMultiAutocompleteValue(elementId, value, label) {
	var target;
	if(isNaN(value)) {
		value = String(value).replace(/'/g, "&#039;");
		target = value;
	} else {
		// next number after the highest one in use, ignoring last_selected and any new-value inputs, which have no numeric target
		target = 0;
		jQuery('#'+elementId+'_defaults input[name="'+elementId+'[]"]').each(function() {
			var usedTarget = parseInt(jQuery(this).attr('target'), 10);
			if(!isNaN(usedTarget) && usedTarget >= target) {
				target = usedTarget + 1;
			}
		});
	}
	jQuery('#'+elementId+'_defaults').append("<input type='hidden' name='"+elementId+"[]' jquerytag='"+elementId+"' id='"+elementId+"_"+target+"' target='"+target+"' value='"+value+"' />");
	formulizeBuildAutocompleteChip(elementId, value, label).appendTo('#'+elementId+'_formulize_autocomplete_selections');
	jQuery('#'+elementId+'_user').val('');
	jQuery('#last_selected_'+elementId).val('');
	triggerChangeOnMultiValueAutocomplete(elementId);
}

function removeFromMultiValueAutocomplete(value, elementId) {
	jQuery('#'+elementId+'_defaults input[value="'+value+'"]').remove();
	jQuery('.auto_multi_'+elementId+'[target="'+value+'"]').remove();
	triggerChangeOnMultiValueAutocomplete(elementId);
}

// if there are no items selected (such as if the user just deleted the last one), make a fake one just to trigger the change event
function triggerChangeOnMultiValueAutocomplete(elementId) {
	var triggerElements = jQuery('[name="'+elementId+'[]"]');
	if(triggerElements.length == 0) {
		jQuery('#'+elementId+'_defaults').append("<input type='hidden' name='"+elementId+"[]' jquerytag='"+elementId+"' id='"+elementId+"_0509' value='' />");
	}
	jQuery('[name="'+elementId+'[]"]').first().trigger('change');
	jQuery('#'+elementId+'_0509').remove();
	formulizechanged=1;
}

// ---------------------------------------------------------------------------
// UI text. PHP overwrites window.formulizeAutocompleteLang with the localized
// strings when it renders an autocomplete (see selectElement.php). The defaults
// below keep the component working if the script loads on its own.
// ---------------------------------------------------------------------------
window.formulizeAutocompleteLang = window.formulizeAutocompleteLang || {
	remove: 'Remove',
	removeItem: 'Remove %s',
	confirmMessage: 'Remove %s from the selected items?',
	confirmMessageGeneric: 'Remove this item from the selected items?',
	newEntryNotSelected: 'The new entry was saved, but it could not be selected here. Try again?\n\nIf you choose Cancel, you can select it once you have saved this form.'
};

function formulizeAutocompleteText(key, substitution) {
	var lang = window.formulizeAutocompleteLang || {};
	var text = typeof lang[key] === 'string' ? lang[key] : '';
	if(typeof substitution !== 'undefined' && substitution !== null) {
		text = text.replace('%s', substitution);
	}
	return text;
}

// ---------------------------------------------------------------------------
// Chip (selected value) markup. Built here rather than in the per-element inline
// JS so that every theme, and both the initial server-side render and values
// added after the page has loaded, produce exactly the same structure.
// Returns a jQuery object for the chip.
// ---------------------------------------------------------------------------
function formulizeBuildAutocompleteChip(elementId, value, label) {
	var chip = jQuery('<p></p>')
		.addClass('auto_multi auto_multi_'+elementId)
		.attr('target', value);
	var thumbnails = formulizeAutocompleteThumbnails(elementId, value);
	if(thumbnails.length) {
		chip.addClass('auto_multi_with_thumbnail').append(formulizeBuildLinkedThumbnails(thumbnails));
	}
	jQuery('<span></span>').addClass('auto_multi_label').text(label).appendTo(chip);
	jQuery('<button></button>')
		.attr('type', 'button')
		.addClass('auto_multi_remove')
		.attr('aria-label', formulizeAutocompleteText('removeItem', label))
		.attr('title', formulizeAutocompleteText('remove'))
		.html('&times;')
		.appendTo(chip);
	return chip;
}

// ---------------------------------------------------------------------------
// Removing a selected value. The only way to remove one is the chip's X button,
// and the X always asks for confirmation first, using the browser's own
// confirm() dialog. (The old behaviour was that clicking anywhere on the chip
// removed it immediately, with a strikethrough on hover as the only warning -
// see issue #92.)
//
// One delegated handler on the document covers every autocomplete on the page,
// including chips added after load.
//
// This file also loads in the admin UI (the permissions review autocomplete),
// which runs jQuery 1.4.2, so this uses .delegate() rather than .on() (1.7+).
// Under 1.4.2 an .on() call throws inside the ready queue, and every ready
// handler queued after it never runs - including the one that turns code
// textareas into CodeMirror editors.
// ---------------------------------------------------------------------------
jQuery(document).ready(function() {
	if(window.formulizeAutocompleteRemovalBound) {
		return;
	}
	window.formulizeAutocompleteRemovalBound = true;
	jQuery(document).delegate('.formulize_autocomplete_selections .auto_multi_remove', 'click', function(event) {
		event.preventDefault();
		event.stopPropagation();
		var chip = jQuery(this).closest('.auto_multi');
		var container = chip.closest('.formulize_autocomplete_selections');
		var containerId = container.attr('id') || '';
		var elementId = containerId.replace(/_formulize_autocomplete_selections$/, '');
		var value = chip.attr('target');
		if(!elementId || typeof value === 'undefined') {
			return;
		}
		var label = jQuery.trim(chip.find('.auto_multi_label').text());
		var message = label
			? formulizeAutocompleteText('confirmMessage', label)
			: formulizeAutocompleteText('confirmMessageGeneric');
		if(window.confirm(message)) {
			removeFromMultiValueAutocomplete(value, elementId);
		}
	});
});
