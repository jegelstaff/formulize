jQuery(document).ready(function() {
    // set formulizechanged when the 'check all' checkbox is clicked, or an autocomplete changes
    jQuery('input.checkemall, .formulize_autocomplete').click(function() {
        formulizechanged = 1;
    });

    // show hide blocks on a page using a link
    jQuery(".formulize-open-close-link").click(function(){
        var the_link = jQuery(this);
        var hidden_section = jQuery(the_link.attr("linked-block-id"));
        if (hidden_section.is(":visible")) {
            the_link.text(the_link.attr("open-text"));
        } else {
            the_link.text(the_link.attr("close-text"));
        }
        hidden_section.toggle();
    });

});

function fz_check_php_code(custom_code) {
	let validateCode = new Promise(function(resolve, reject) {
    jQuery.ajax({
        type: "POST",
        url: window.icms_url+"/modules/formulize/formulize_xhr_responder.php?uid="+window.icms_userid+"&op=validate_php_code",
        data: {the_code: custom_code},
        success: function(result) {
							resolve({
								valid: result.length > 0 ? false : true,
								result
							})
        	},
				error: function() {
					reject({
						valid: false,
						result: 'The validation request to the server failed.'
					})
				}
    });
	});
	return validateCode;
}

function getCookie(name) {
	let cookieArr = document.cookie.split(";");
	for(let i = 0; i < cookieArr.length; i++) {
		let cookiePair = cookieArr[i].split("=");
		if(name == cookiePair[0].trim()) {
			return decodeURIComponent(cookiePair[1]);
		}
	}
	return null;
}

/**
 * On a list or map screen's settings, choosing the element for a column row sets the row's search interface to the
 * one that element uses by default, and makes the date oriented interfaces available only for columns that hold
 * dates, and the time range only for columns that hold times. Rows are only changed when someone chooses a column,
 * so a screen's existing settings stay as they are.
 *
 * defaults: handle => {type: stored search type, dates: bool, times: bool}, from formulize_columnSearchDefaults()
 * dateOnlyTypes: the stored search types that only work on dates, from formulizeHandler::dateOnlySearchTypes()
 * timeOnlyTypes: the stored search types that only work on times, from formulizeHandler::timeOnlySearchTypes()
 *
 * Written for jQuery 1.4.2, which the admin UI runs.
 */
function formulizeBindColumnSearchDefaults(defaults, dateOnlyTypes, timeOnlyTypes) {
	timeOnlyTypes = timeOnlyTypes || [];
	jQuery('table.advanceview select[id^=cols-]').live('change', function() {
		var column = defaults[jQuery(this).val()];
		var typeSelect = jQuery(this).closest('tr').find('select[name^=search-type]');
		if(!column || typeSelect.length == 0) {
			return;
		}
		typeSelect.find('option').each(function() {
			var type = jQuery(this).attr('value');
			if((jQuery.inArray(type, dateOnlyTypes) != -1 && !column.dates) || (jQuery.inArray(type, timeOnlyTypes) != -1 && !column.times)) {
				jQuery(this).attr('disabled', 'disabled');
			} else {
				jQuery(this).removeAttr('disabled');
			}
		});
		typeSelect.val(column.type);
	});
}

/**
 * Draw a scrolling list of checkboxes, one for each choice, in a container with the class formulize-checkbox-list.
 * Shift and click ticks or unticks a range, as the handler below says. The captions are set as text, so they can't
 * carry markup into the page.
 *
 * @param container The container, or a selector for it
 * @param name The name of the checkboxes, such as 'things[]'
 * @param choices An array of {id, caption}
 * @param selectedIds An array of the ids to tick
 */
function formulizeAdminCheckboxList(container, name, choices, selectedIds) {
	var list = jQuery(container).empty();
	var selected = {};
	jQuery.each(selectedIds || [], function(i, id) {
		selected[id] = true;
	});
	jQuery.each(choices || [], function(i, choice) {
		var box = jQuery('<input type="checkbox">').attr('name', name).attr('value', choice.id);
		if(selected[choice.id]) {
			box.attr('checked', 'checked');
		}
		list.append(jQuery('<label></label>').append(box).append(document.createTextNode(' ' + choice.caption)));
	});
}

/**
 * The ids of the ticked checkboxes in a list drawn by formulizeAdminCheckboxList(), in the list's order.
 */
function formulizeAdminCheckboxListValues(container) {
	var ids = [];
	jQuery(container).find('input:checkbox:checked').each(function() {
		ids.push(parseInt(jQuery(this).attr('value'), 10));
	});
	return ids;
}

// In a list of checkboxes with the class formulize-checkbox-list, click one, then hold Shift and click another, and
// every checkbox between them is ticked or unticked to match the second one. Either click can be on the box or its label.
// A list can have two checkboxes in each row, and then each column of them is a set of its own, by the name they have.
var formulizeLastClickedCheckboxInList = null;
function formulizeCheckboxListClicked(box, shiftKey) {
	var boxes = jQuery(box).closest('.formulize-checkbox-list').find('input:checkbox').filter(function() { return this.name == box.name; });
	if(shiftKey && formulizeLastClickedCheckboxInList && boxes.index(formulizeLastClickedCheckboxInList) != -1) {
		var start = boxes.index(box);
		var end = boxes.index(formulizeLastClickedCheckboxInList);
		boxes.slice(Math.min(start, end), Math.max(start, end) + 1).each(function() {
			this.checked = box.checked;
		});
	}
	formulizeLastClickedCheckboxInList = box;
	if(typeof setDisplay == 'function') {
		setDisplay('savewarning', 'block'); // these are drawn after the page has set up its warning, so they say so themselves
	}
}
jQuery('.formulize-checkbox-list input:checkbox').live('click', function(e) {
	formulizeCheckboxListClicked(this, e.shiftKey);
});
// Browsers don't pass a shift-click on a label on to its checkbox, so a shift-click on a label ticks or unticks the box
// here. Without Shift, the browser passes the click on, and the handler above gets it.
jQuery('.formulize-checkbox-list label').live('click', function(e) {
	var box = jQuery(this).find('input:checkbox').get(0);
	if(!e.shiftKey || !box || e.target == box) {
		return;
	}
	box.checked = !box.checked;
	formulizeCheckboxListClicked(box, true);
	return false; // so a browser that does pass it on doesn't untick the box again
});
// and Shift with a click on a caption would otherwise select the text since the last click
jQuery('.formulize-checkbox-list label').live('mousedown', function(e) {
	if(e.shiftKey && !jQuery(e.target).is('input')) {
		return false;
	}
});

/**
 * The controls on a linked element's Options tab that choose the form its options come from, the elements shown, and
 * whether lists and spreadsheets show the same elements. The element to link to instead, which is rarely needed, is
 * chosen on the Advanced tab, and copied into this tab's form so it's saved with the rest.
 * What the controls mean for the stored settings is worked out when they're saved, by
 * formulize_linkedSourceFromAdminPost() in include/functions.php.
 *
 * @param data What formulize_linkedSourceAdminJson() made: the forms to choose from, the current form's elements,
 * which are ticked, and the words the script shows
 */
function formulizeLinkedSourceControls(data) {
	var text = data.text || {};
	var elements = data.elements || [];
	var formInput = jQuery('#linked-source-form');
	var fidInput = jQuery('#linked_source_fid');
	var overrideInput = jQuery('#linked_source_override');
	var elementsArea = jQuery('#linked-source-elements');
	var message = jQuery('#linked-source-message');
	var requestNumber = 0;

	var forms = [];
	var currentTitle = '';
	jQuery.each(data.forms || [], function(i, form) {
		forms.push({label: form.title, value: form.id});
		if(form.id == data.fid) {
			currentTitle = form.title;
		}
	});
	formInput.val(currentTitle);

	function unsaved() {
		if(typeof setDisplay == 'function') {
			setDisplay('savewarning', 'block');
		}
	}

	function showMessage(words) {
		if(words) {
			message.text(words).show();
		} else {
			message.text('').hide();
		}
	}

	// a ticked box shows its own list of elements, for lists or spreadsheets to show instead of what the form shows
	function setAlternate(boxSelector, choiceSelector, alternate) {
		if(alternate) {
			jQuery(boxSelector).attr('checked', 'checked');
			jQuery(choiceSelector).show();
		} else {
			jQuery(boxSelector).removeAttr('checked');
			jQuery(choiceSelector).hide();
		}
	}

	function captionOf(id) {
		var caption = '';
		jQuery.each(elements, function(i, element) {
			if(element.id == id) {
				caption = element.caption;
			}
		});
		return caption;
	}

	// the choice on the Advanced tab, and the note on this tab that says it is in effect
	function drawOverride() {
		var override = parseInt(overrideInput.val(), 10) || 0;
		var select = jQuery('#linked-source-override-select');
		select.find('option:not(:first)').remove();
		jQuery.each(elements, function(i, element) {
			select.append(jQuery('<option></option>').attr('value', element.id).text(element.caption));
		});
		select.val(override ? String(override) : '');
		if(fidInput.val() && elements.length) {
			jQuery('#linked-source-override-choice').show();
			jQuery('#linked-source-override-no-form').hide();
		} else {
			jQuery('#linked-source-override-choice').hide();
			jQuery('#linked-source-override-no-form').show();
		}
		var note = jQuery('#linked-source-override-note');
		if(override && captionOf(override) && text.OVERRIDE_NOTE) {
			note.text(text.OVERRIDE_NOTE.replace('%s', captionOf(override))).show();
		} else {
			note.text('').hide();
		}
	}

	function drawLists(display, list, exported, listSame, exportSame) {
		formulizeAdminCheckboxList('#linked-source-display', 'linked_display_elements[]', elements, display);
		formulizeAdminCheckboxList('#linked-source-list', 'linked_list_elements[]', elements, list);
		formulizeAdminCheckboxList('#linked-source-export', 'linked_export_elements[]', elements, exported);
		setAlternate('#linked_list_alternate', '#linked-source-list-choice', !listSame);
		setAlternate('#linked_export_alternate', '#linked-source-export-choice', !exportSame);
		if(fidInput.val() && elements.length) {
			elementsArea.show();
		} else {
			elementsArea.hide();
		}
		drawOverride();
	}

	// alternate elements for lists or spreadsheets start from what the form shows
	jQuery('#linked_list_alternate').click(function() {
		if(this.checked) {
			formulizeAdminCheckboxList('#linked-source-list', 'linked_list_elements[]', elements, formulizeAdminCheckboxListValues('#linked-source-display'));
		}
		setAlternate('#linked_list_alternate', '#linked-source-list-choice', this.checked);
		unsaved();
	});
	jQuery('#linked_export_alternate').click(function() {
		if(this.checked) {
			formulizeAdminCheckboxList('#linked-source-export', 'linked_export_elements[]', elements, formulizeAdminCheckboxListValues('#linked-source-display'));
		}
		setAlternate('#linked_export_alternate', '#linked-source-export-choice', this.checked);
		unsaved();
	});

	jQuery('#linked-source-override-select').change(function() {
		overrideInput.val(jQuery(this).val());
		drawOverride();
		unsaved();
	});

	function chooseForm(fid, title) {
		formInput.val(title);
		currentTitle = title;
		if(String(fid) == String(fidInput.val())) {
			return;
		}
		fidInput.val(fid);
		overrideInput.val('');
		elements = [];
		drawLists([], [], [], true, true);
		jQuery('[name=reload_option_page]').val(1);
		fidInput.trigger('change');
		unsaved();
		showMessage(text.LOADING);
		var thisRequest = ++requestNumber;
		jQuery.ajax({
			url: window.icms_url + '/modules/formulize/formulize_xhr_responder.php?uid=' + window.icms_userid + '&op=get_linked_source_elements&fid=' + encodeURIComponent(fid),
			dataType: 'json',
			cache: false,
			success: function(result) {
				if(thisRequest != requestNumber) {
					return; // another form was chosen since
				}
				// a refused request, such as one whose session has ended, sends nothing, and jQuery 1.4.2 calls that a success
				if(!result || !result.elements) {
					showMessage(text.LOAD_FAILED);
					return;
				}
				elements = result.elements;
				showMessage(elements.length ? '' : text.NO_ELEMENTS);
				// most links show one element, so start with the form's first one
				drawLists(elements.length ? [elements[0].id] : [], [], [], true, true);
			},
			error: function() {
				if(thisRequest == requestNumber) {
					showMessage(text.LOAD_FAILED);
				}
			}
		});
	}

	formInput.autocomplete({
		source: forms,
		minLength: 0, // emptying the box lists every form
		focus: function() {
			return false; // keep the form's id out of the box while moving through the list
		},
		select: function(event, ui) {
			chooseForm(ui.item.value, ui.item.label);
			return false;
		}
	});
	// jQuery UI 1.8.2 puts each label in the list as HTML, so draw them as text
	formInput.data('autocomplete')._renderItem = function(ul, item) {
		return jQuery('<li></li>').data('item.autocomplete', item).append(jQuery('<a></a>').text(item.label)).appendTo(ul);
	};
	// Enter chooses from the list, and never sends the form the box is in
	formInput.keypress(function(e) {
		if(e.keyCode == 13) {
			return false;
		}
	});
	// typing a name without choosing it changes nothing
	formInput.blur(function() {
		setTimeout(function() {
			formInput.val(currentTitle);
		}, 300);
	});
	drawLists(data.display, data.list, data['export'], data.listSame, data.exportSame);
}
