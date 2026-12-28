<?php
// Module main
define("_formulize_ENTRY_ID", "Entry ID");
define("_formulize_FORM_TITLE", "Contact us by filling out this form.");
define("_AM_CATGENERAL", "General Forms");
// the links at the top level of the menu, beside the applications, as a section of application.php?id=all
define("_AM_MENU_TOP_LEVEL_LINKS", "Links");
define("_AM_MENU_HOME", "Home"); // the link at the top of the menu, unless the site gives it another name
define("_AM_NOFORMS_AVAIL", "");
//define("_formulize_MSG_SUBJECT", $xoopsConfig['sitename'].' - Contact Us Form');
define("_formulize_MSG_SUBJECT", (isset($xoopsConfig['sitename']) ? '['.$xoopsConfig['sitename'].'] -' : ''));
define("_formulize_MSG_FORM", ' Form: ');
//next two added by jwe 7/23/04
define("_formulize_INFO_RECEIVED", "Your information has been received.");
define("_formulize_NO_PERMISSION", "You do not have permission to view this form.");
define("_formulize_ANON_FORM_HAS_NO_SCREEN", "This form isn't available to visitors who aren't logged in.");
define("_formulize_SAVE_REFUSED_TITLE", "Your changes were not saved.");
define("_formulize_SAVE_REFUSED_MESSAGE", "This can happen when a page has been open for a long time. Reload the page and try again.");
define("_formulize_NO_PERM", "You do not have permission to view this form.");
define("_NO_PERM", "You do not have permission to view this part of the website.");
define("_formulize_MSG_SENT", "Your message has been sent.");
define("_formulize_MSG_THANK", "<br />Thank you for your comments.");
define("_formulize_MSG_SUP","<br />Data has been erased");
define("_formulize_MSG_BIG","The join file is too big to be uploaded.");
define("_formulize_MSG_UNSENT","Please join a file with a size down to ");
define("_formulize_MSG_UNTYPE","You could not join this type's file.<br>Types which are authorize are : ");

define("_formulize_NEWFORMADDED","New form added successfully!");
define("_formulize_FORMMOD","Form title modified successfully!");
define("_formulize_FORMDEL","Form erased successfully!");
define("_formulize_FORMCHARG","Form Loading");
define("_formulize_FORMSHOW","Form results: ");
define("_formulize_FORMTITRE","Form sent parameters have been modify with success");
define("_formulize_NOTSHOW","Form: ");
define("_formulize_FORMCREA","Form created with success!");

define("_MD_ERRORTITLE","Error ! You did not put the form title !!!!");
define("_MD_ERROREMAIL","Error ! You did not put a valid E-mail address !!!!");
define("_MD_ERRORMAIL","Error ! You did not put the form recipient !!!!");

define("_FORM_ANON_USER","Someone on the internet");

define("_FORM_ACT","Actions");
define("_FORM_CREAT","Create a Form");
define("_FORM_RENOM","Rename the Form");
define("_FORM_RENOM_IMG","<img src='../images/attach.png'>");
define("_FORM_SUP","Erase a form");
define("_FORM_ADD","Modify the Form's Settings");
define("_FORM_SHOW","Consult the results");
define("_FORM_TITLE","Form title:");
define("_FORM_EMAIL","E-mail: ");
define("_FORM_ADMIN","Send to the admin only:");
define("_FORM_EXPE","Receive the form filled:");
define("_FORM_GROUP","Send to a group:");
define("_FORM_MODIF","Modify a form");
define("_FORM_DELTITLE","Form title to erase:");
define("_FORM_NEW","New form");
define("_FORM_TABLE_CREAT","Create a reference to a database table");
define("_FORM_TABLE_NEW","Create a reference to a database table");
define("_FORM_NOM","Enter the new file name");
define("_FORM_OPT","Options");
define("_FORM_MENU","Modify entries in the Form Menu block");
define("_FORM_PREF","Modify the Preferences");

define("_FORM_TABLE_CONNECTION", "What is the name of the table you want to reference for this \"form\"?<br><br>It must be part of the XOOPS database.  Include the XOOPS prefix, ie: type the entire table name.");

//next section added by jwe 7/25/07
define("_FORM_SINGLEENTRY","This form allows each user only one entry (filling in the form again updates the same entry):");
define("_FORM_SINGLETYPE", "How many entries are allowed for this form?");
define("_FORM_SINGLE_GROUP", "One per group");
define("_FORM_SINGLE_ON", "One per user");
define("_FORM_SINGLE_MULTI", "More than one per user");
define("_FORM_GROUPSCOPE","Entries in this form are shared and visible to all users in the same groups (not just the user who entered them):");
define("_FORM_HEADERLIST","Form elements displayed on the 'View Entries' page:");
define("_FORM_SHOWVIEWENTRIES","Users can view previous entires made in this form:");
define("_FORM_MAXENTRIES","After a user has filled in the form this many times, they cannot access the form again (0 means no limit):");
define("_FORM_DEFAULTADMIN","Groups that have rights to this form:");

define("_FORM_COLOREVEN","First alternate colour for report writing page (alternate colours override default colours to help distinguish one form from another):");
define("_FORM_COLORODD","Second alternate colour for report writing page:");


define("_AM_FORM","Form: ");
define("_FORM_EXPORT","Export in CSV format");
define("_FORM_ALT_EXPORT","Export");
define("_FORM_DROIT","Athorized group to consult the form");
define("_FORM_MODPERM","Modify form access permissions");
define("_FORM_PERM","Permissions");

define("_FORM_MODCLONE", "Clone this form");
define("_FORM_MODCLONEDATA", "Clone this form and data");
define("_FORM_MODCLONED", "%s - Cloned");

define("_FORM_MODPERMLINKS","Modify scope of linked selectboxes (Deprecated -- edit on each selectbox's properties now)");
define("_FORM_PERMLINKS","Linked Selectbox Scopes");

define("_FORM_MODFRAME","Create or Modify a Form Framework");
define("_FORM_FRAME", "Frameworks");


// commented the line below since it's a duplicate of a line above --jwe 7/25/04
//define("_AM_FORM","Form : ");
define("_AM_FORM_SELECT","Select a form");
define("_MD_FILEERROR","Error in sending the file");
define("_AM_FORMUL","Forms");

//added by jwe - 7/28/04
define("_AM_FORM_TITLE", "Form Access Permissions"); // not used
define("_AM_FORM_CURPERM", "Current Permission:");
define("_AM_FORM_CURPERMLINKS", "Current Linked Selectbox:");
define("_AM_FORM_PERMVIEW", "View");
define("_AM_FORM_PERMADD", "Add/Update");
define("_AM_FORM_PERMADMIN", "Admin");
define("_AM_FORM_SUBMITBUTTON", "Show New Permission"); // not used

define("_AM_FORMLINK_PICK", "Choose an option");
define("_AM_CONFIRM_DEL", "You are about to delete this form!  All data in this form will be deleted too.  Please confirm.");

define("_AM_FRAME_NEW", "Create a New Framework:");
define("_AM_FRAME_NAME", "Relationship Name");
define("_AM_FRAME_NEWBUTTON", "Create Now!");
define("_AM_FRAME_EDIT", "Modify an Existing Framework:");
define("_AM_FRAME_NONE", "No Frameworks Exist");
define("_AM_FRAME_CHOOSE", "Choose a Framework");
define("_AM_FRAME_TYPENEWNAME", "Type New Name Here");
define("_AM_CONFIRM_DEL_FF_FORM", "You are about to remove this set of forms from the Relationship!  Please confirm.");
define("_AM_CONFIRM_DEL_FF_FRAME", "You are about to delete this framework!  Please confirm.");
define("_AM_FRAME_NAMEOF", "Framework Name:");
define("_AM_FRAME_ADDFORM", "Add a pair of forms to this Relationship");
define("_AM_FRAME_FORMSIN", "Forms in this Relationship");
define("_AM_FRAME_DELFORM", "Remove");
define("_AM_FRAME_EDITFORM", "Details for:");
define("_AM_FRAME_DONEBUTTON", "Done");
define("_AM_FRAME_NOFORMS", "There are no forms in this Relationship");
define("_AM_FRAME_AVAILFORMS1", "Form One:");
define("_AM_FRAME_AVAILFORMS2", "Form Two:");
define("_AM_FRAME_DELETE", "Delete an Existing Framework:");
define("_AM_FRAME_SUBFORM_OF", "Make it a subform of:");
define("_AM_FRAME_NOPARENTS", "No Forms in Framework");
define("_AM_FRAME_TYPENEWFORMNAME", "Type a short name here");
define("_AM_FRAME_NEWFORMBUTTON", "Add Forms!");
define("_AM_FRAME_NOKEY", "none specified!");
define("_AM_FRAME_FORMNAMEPROMPT", "Name for this form in this framework:");
define("_AM_FRAME_RELATIONSHIP", "Relationship:");
define("_AM_FRAME_ONETOONE", "One to One");
define("_AM_FRAME_EACH", "each");
define("_AM_FRAME_ONE", "one");
define("_AM_FRAME_HAS", "has");
define("_AM_FRAME_MANY", "many");
define("_AM_FRAME_ONETOMANY", "One to Many");
define("_AM_FRAME_MANYTOONE", "Many to One");
define("_AM_FRAME_LINKAGE", "Link between these forms:");
define("_AM_FRAME_SETTINGS", "Settings:");
define("_AM_FRAME_DISPLAY", "Show to users as a single form?");
define("_AM_FRAME_UIDLINK", "User ID of the person who filled them in");
define("_AM_FRAME_LINK_INVALID", "This connection can't be saved. Choose an element from each form to connect them by, or connect them by the user who filled in the entries.");
define("_AM_FRAME_LINK_NO_SOURCE", "This list couldn't be connected to the form its options come from, because no element was chosen as the source of the options. Choose the element the options come from, and save again.");
define("_AM_FRAME_LINK_NOT_FOUND", "This connection no longer exists. Reload the page to see the current connections.");
define("_AM_FRAME_UPDATEBUTTON", "Update this Framework with these settings");
define("_AM_FRAME_UPDATEFORMBUTTON", "Update this Form with these Handles");
define("_AM_FRAME_UPDATEANDGO", "Update, and return to previous page");

//common value language constants added July 19 2006 -- jwe
define("_AM_FRAME_COMMONLINK", "Common value in two elements [pick elements]");
define("_AM_FRAME_WHICH_ELEMENTS", "Choose the two elements that are meant to have common values");
define("_AM_FRAME_SELECT_COMMON", "Common element for ");
define("_AM_FRAME_COMMON_VALUES", "Common values in: ");
define("_AM_FRAME_KEY_ENTRYID", 'Entry ID (experimental!)');
define("_AM_FRAME_COMMON_WARNING", "<b>IMPORTANT NOTE:</b> Frameworks that use the 'common value' setting are still experimental.  Not all framework features are supported for frameworks that use this setting.  Currently, this setting is only recognized by the gatherDataset function, so you can get results from queries on this framework.  However, unified display of forms, subforms, and using displayForm to present all columns in the entire framework, are not currently supported.");

define("_AM_FRAME_FORMHANDLE", "Handle for this form:");
define("_AM_FRAME_FORMELEMENTS", "Elements In This Form");
define("_AM_FRAME_ELEMENT_CAPTIONS", "Captions");
define("_AM_FRAME_ELEMENT_HANDLES", "Handles");
define("_AM_FRAME_HANDLESHELP", "Use this page to specify <i>Handles</i> for this form and its elements.  Handles are short names that can be used to refer to this form and its elements from outside the Formulize module.");

define("_AM_SELECT_PROXY", "Set entry owner");
define("_AM_SELECT_UPDATE_OWNER", "Change entry owner");
define("_AM_SELECT_UPDATE_NOCHANGE", "Current owner: ");

define("_FORM_EXP_CREE","File has been exported with success");

//template constants added by jwe 7/24/04
define("_formulize_TEMP_ADDENTRY", "ADD AN ENTRY");
define("_formulize_TEMP_VIEWENTRIES", "VIEW ENTRIES");
define("_formulize_TEMP_ADDINGENTRY", "ADDING AN ENTRY");
define("_formulize_TEMP_VIEWINGENTRIES", "VIEWING ENTRIES");
define("_formulize_TEMP_SELENTTITLE", "Your entries in '");
define("_formulize_TEMP_SELENTTITLE_GS", "All entries in '");
define("_formulize_TEMP_SELENTTITLE_RP", "Search Results for '");
define("_formulize_TEMP_SELENTTITLE2_RP", "Calculation Results for '");
define("_formulize_TEMP_VIEWTHISENTRY", "View this entry");
define("_formulize_TEMP_EDITINGENTRY", "EDITING AN ENTRY");
define("_formulize_TEMP_NOENTRIES", "No entries.");
define("_formulize_TEMP_ENTEREDBY", "Entered by: ");
define("_formulize_TEMP_ENTEREDBYSINGLE", "Entered ");
define("_formulize_TEMP_ON", "on");
define("_formulize_TEMP_AT", "at");
// The two _formulize_TEMP_Q constants below are DEPRECATED as of 2026 and no longer used by Formulize itself. The core _YES and _NO constants are used instead. These remain defined only in case custom code in templates or derived value formulas refers to them.
define("_formulize_TEMP_QYES", "Yes");
define("_formulize_TEMP_QNO", "No");
define("_formulize_REPORT_ON", "Turn Report Writing Mode ON");
define("_formulize_REPORT_OFF", "Turn Reporting Writing Mode OFF");
define("_formulize_VIEWAVAILREPORTS", "View Report:");
define("_formulize_NOREPORTSAVAIL", "Default View");
define("_formulize_CHOOSEREPORT", "Default View");
define("_formulize_REPORTING_OPTION", "Reporting Options");
define("_formulize_SUBMITTEXT", "Apply");
define("_formulize_RESETBUTTON", "RESET");
define("_formulize_QUERYCONTROLS", "Query Controls");
define("_formulize_SEARCH_TERMS", "Search Terms:");
define("_formulize_STERMS", "Terms:");
define("_formulize_AND", "AND");
define("_formulize_OR", "OR");
define("_formulize_SEARCH_OPERATOR", "Operator:");
define("_formulize_NOT", "NOT");
define("_formulize_LIKE", "LIKE");
define("_formulize_NOTLIKE", "NOT LIKE");
define("_formulize_CALCULATIONS", "Calculations:");
define("_formulize_SUM", "Sum");
define("_formulize_SUM_TEXT", "Total of all values in column:");
define("_formulize_AVERAGE", "Average");
define("_formulize_AVERAGE_INCLBLANKS", "Average value in column:");
define("_formulize_AVERAGE_EXCLBLANKS", "Average value excluding blanks and zeros:");
define("_formulize_MINIMUM", "Minimum");
define("_formulize_MINIMUM_INCLBLANKS", "Minimum value in column:");
define("_formulize_MINIMUM_EXCLBLANKS", "Minimum value excluding blanks and zeros:");
define("_formulize_MAXIMUM", "Maximum");
define("_formulize_MAXIMUM_TEXT", "Maximum value in column:");
define("_formulize_COUNT", "Counts");
define("_formulize_COUNT_INCLBLANKS", "Total values in column:");
define("_formulize_COUNT_ENTRIES", "Total entries in column:");
define("_formulize_COUNT_NONBLANKS", "Total non-blank, non-zero entries in column:");
define("_formulize_COUNT_EXCLBLANKS", "Total non-blank, non-zero values in column:");
define("_formulize_COUNT_PERCENTBLANKS", "Percentage of non-blank, non-zero values:");
define("_formulize_COUNT_UNIQUES", "Total unique values in column:");
define("_formulize_COUNT_UNIQUEUSERS", "Number of users who have made entries in column:");
define("_formulize_PERCENTAGES", "Percentages");
define("_formulize_PERCENTAGES_VALUE", "Value:");
define("_formulize_PERCENTAGES_COUNT", "Count:");
define("_formulize_PERCENTAGES_PERCENT", "% of total:");
define("_formulize_PERCENTAGES_PERCENTEXCL", "% excl. blanks:");
define("_formulize_SORTING_ORDER", "Sorting Order:");
define("_formulize_SORT_PRIORITY", "Sort Priority:");
define("_formulize_NONE", "None");
define("_formulize_CHANGE_COLUMNS", "Change to viewing different columns:");
define("_formulize_CHANGE", "Change");
define("_formulize_SEARCH_HELP", "If you specify search terms in more than one column, the Interfield AND/OR Setting determines whether to search for entries that match in all columns (AND), or at least one column (OR).<br><br>The AND/OR option below the terms box determines whether to search for entries that match all the terms (AND), or at least one of the terms (OR).<br><br>Use commas to separate terms.  Use [,] to specify a comma within a term.");
define("_formulize_SORT_HELP", "You can sort by any element, except ones that accept multiple inputs, such as checkboxes.");
define("_formulize_REPORTSCOPE", "Select the scope of the report:");
define("_formulize_SELECTSCOPEBUTTON", "Select");
define("_formulize_GROUPSCOPE", "Group: ");
define("_formulize_USERSCOPE", "User: ");
define("_formulize_GOREPORT", "Go");
define("_formulize_REPORTSAVING", "Save this query as one of your reports:");
define("_formulize_SAVEREPORTBUTTON", "Save");
define("_formulize_REPORTNAME", "Report Name:");
define("_formulize_ANDORTITLE", "Interfield AND/OR Setting:");
define("_formulize_DAYS", "Days");
define("_formulize_HOURS", "Hours");
define("_formulize_MINUTES", "Minutes");
define("_formulize_DAY", "Day");
define("_formulize_HOUR", "Hour");
define("_formulize_MINUTE", "Minute");

define("_formulize_SHOWCALCONLY", "Show Calculations Only (no list of entries)");

define("_formulize_PUBLISHINGOPTIONS", "Publishing Options:");
define("_formulize_PUBLISHREPORT", "Publish this report to other users.");
define("_formulize_PUBLISHNOVE", "Remove 'View this entry' links from the report (so users can't see the full details of each entry).");
define("_formulize_PUBLISHCALCONLY", "Remove the list of entries entirely, and show only the aggregate calculations.");


define("_formulize_LOCKSCOPE", "<b>Save report with the current scope locked</b> (otherwise viewers are limited to their default scope).");
define("_formulize_REPORTPUBGROUPS", "Select the groups to publish to:");
define("_formulize_REPORTDELETE", "Delete the currently selected report:");
define("_formulize_DELETE", "Delete");
define("_formulize_DELETECONFIRM", "Check this box and then press the button to delete");

define("_formulize_REPORTEXPORTING", "Export this query as a spreadsheet file:");
define("_formulize_EXPORTREPORTBUTTON", "Export");
define("_formulize_EXPORTEXPLANATION", "Click the <b>Export</b> button to download a spreadsheet-readable file containing the results of the current query.  Note that you can specify the delimiter used between the fields.  If the delimiter character you choose is present in the your results, then the spreadsheet file will not open correctly, so try exporting with a different delimiter.");
define("_formulize_FILEDELTITLE", "Field Delimiter:");
define("_formulize_FDCOMMA", "Comma");
define("_formulize_FDTAB", "Tab");
define("_formulize_FDCUSTOM", "Custom");
define("_formulize_exfile", "exported_data_");
define("_formulize_DLTEXT", "<b>Right-click on the link below and select <i>Save</i>.</b> (Ctrl-click on a Mac.)  Once the file is on your computer, you will be able to open it in a spreadsheet program.  If the fields do not align properly when you open the file, try exporting with a different delimiter.");
define("_formulize_DLHEADER", "Your file is ready for download.");

define("_formulize_PICKAPROXY", "Current logged-in user");
define("_formulize_PROXYFLAG", "(Proxy)");

define("_formulize_DELBUTTON", "Delete");
define("_formulize_DELCONF", "You are about to delete an entry!  Please confirm.");

define("_CONTINUE", "Continue to the next part");
define("_SAVE_AND_GO_BACK", "Submit, and return to main form");
define("_formulize_RELENTRIES", "Related Entries:");
define("_formulize_SUBFORM_MESSAGE", "Continuing to the next part of the form...");
define("_formulize_SUBFORM_RETURN", "Returning to the main form...");
define("_formulize_ADDNEW_SUBFORM", "Add a new entry");

define("_formulize_GROUPS", "Groups");

define("_AM_MODIFY_MULTI","Permissions for multiple groups");
define("_AM_MULTI_PERMISSIONS","Modify Permissions for these Groups");
define("_AM_MULTI_CREATION_ORDER","Creation Order");
define("_AM_MULTI_ALPHABETICAL_ORDER","Alphabetical Order");
define("_AM_MULTI_GROUP_LISTS","Saved Group Lists");
define("_AM_MULTI_GROUP_LISTS_NOSELECT","No Group List Selected");
define("_AM_MULTI_SAVE_LIST","Save List");
define("_AM_MULTI_DELETE_LIST","Delete List");
define("_AM_MULTI_MODIFICATION","Type of Modification");
define("_AM_MULTI_ADD_PERMISSIONS","Add Permissions");
define("_AM_MULTI_REMOVE_PERMISSIONS","Remove Permissions");
define("_AM_MULTI_GROUP_LIST_NAME","Enter a group list name");
define("_AM_MULTI_GROUP_LIST_DELETE","Are you sure that you want to delete item");

define("_formulize_FORM_LIST", "Modify Permissions for these Forms");
define("_formulize_SHOW_PERMS", "Show these Permissions");
define("_formulize_SAME_PERMS", "Set the same permissions for all the selected groups?");
define("_formulize_SAME_PERMS_TEXT", "Choose the permissions that you want applied to all of these groups.<br>WARNING! Any existing permissions will be replaced by the permissions you select here!<br>Click 'Return to the main page' above to cancel this operation.<br><br>The groups you selected:");
define("_formulize_MODFORM_TITLE", "Choose the Groups and Forms you want to change permissions for:");
define("_formulize_MODPERM_TITLE", "Modify the permissions:");

define("_formulize_FD_ABOUT", "About this entry:");
define("_formulize_FD_CREATED", "Created by: ");
define("_formulize_FD_MODIFIED", "Modified by: ");
define("_formulize_FD_NEWENTRY", "This is a new entry that has not been saved yet.");
define("_formulize_LIST_NO_VALUE", "No value");

define("_formulize_ADD", "Add");
define("_formulize_ADD_ONE", "Add One");
define("_formulize_ADD_ENTRIES", "entries");
define("_formulize_SUBFORM_SIMPLE_BUTTON", "Display a simple button for adding one entry at a time");
define("_formulize_SUBFORM_SIMPLE_LABEL", "What text should appear on the button?");
define("_formulize_SUBFORM_MULTIPLE_BUTTON", "Display a button with a text box for choosing the number of entries to add");
define("_formulize_SUBFORM_MULTIPLE_LABEL", "What text should be used to describe each entry? ie: Add x Entries, Add x Participants, etc.");
define("_formulize_DELETE_CHECKED", "Delete");
define("_formulize_CLONE_CHECKED", "Clone");
define("_formulize_ADD_HELP", "Add an entry in this section by clicking the <i>Add</i> button.");
define("_formulize_ADD_HELP2", "See an entire entry by clicking the <i>View</i> button.");
define("_formulize_ADD_HELP3", "Update an entry by changing the values on the right.");
define("_formulize_ADD_HELP4", "Delete an entry by checking the boxes and clicking the button below.");
define("_formulize_SUBFORM_VIEW", "View");
define("_formulize_SUBFORM_FILTER_GO","Go");
define("_formulize_SUBFORM_NO_ENTRIES","No entries yet");
define("_formulize_SUBFORM_FILTER_SEARCH","Filter by '%s' using this value:");
define("_formulize_SUBFORM_FILTER_PLACEHOLDER","Filter by %s");
define("_formulize_SUBFORM_COLUMN_HELP","Help for %s");
define("_AM_ELE_SUBFORM_NEWENTRY_LABEL", "New entry");
define("_formulize_SAVE", "Save");
define("_formulize_SAVE_AND_GOBACK", "Save and Go Back");
define("_formulize_SAVE_AND_LEAVE", "Save and Close");
define("_formulize_DONE", "Close");
// The single source of truth for the "you are about to throw away edits" prompt.
// Used everywhere an entry can be abandoned: the right drawer (close button, scrim,
// Escape, Cancel, Back) and the full page form's Close/Done control. Keep it phrased
// so that OK means "discard".
define("_formulize_CONFIRM_DISCARD_CHANGES", "Discard unsaved changes to this entry?");

define("_formulize_INFO_SAVED", "Your information has been saved.");
define("_formulize_INFO_DONE1", "Click the <i>");
define("_formulize_INFO_DONE2", "</i> button if you are finished.");
define("_formulize_INFO_CONTINUE1", "You can update your information below.");
define("_formulize_INFO_CONTINUE2", "You can make another entry by filling in the form again.");
define("_formulize_INFO_SAVEBUTTON", "Click the <i>" . _formulize_SAVE . "</i> button to save your changes.");
define("_formulize_INFO_SAVE1", "Click the <i>");
define("_formulize_INFO_SAVE2", "</i> button to save your changes.");
define("_formulize_INFO_SAVEANDLEAVE1", "Click the <i>");
define("_formulize_INFO_SAVEANDLEAVE2", "</i> button if you want to save your changes and leave this page.");
define("_formulize_INFO_NOSAVE", "You can review this entry, but you <i>cannot save changes</i>.");
define("_formulize_INFO_MAKENEW", "You can make a new entry by filling in the form below.");

define("_formulize_NOSUBNAME", "Entry: ");

define("_formulize_DEL_ENTRIES", "You are about to delete the selected entries!  Please confirm.");

define("_formulize_PRINTVIEW", "Printable Version");
define("_formulize_PRINTALLVIEW", "Printable Version - All Pages"); // nmc 2007.03.24 - added

// constants related to the new display entries functions...

define("_formulize_DE_CURRENT_VIEW", "Showing: ");
define("_formulize_DE_FILLINFORM", "Fill In This Form: ");
define("_formulize_DE_ACTIONS", "Actions: ");
define("_formulize_DE_NODATAFOUND", "No entries were found in the current view that match the current search terms.");
define("_formulize_DE_STANDARD_VIEWS", "STANDARD VIEWS:");
define("_formulize_DE_NO_STANDARD_VIEWS", "No standard views available");
define("_formulize_DE_SAVED_VIEWS", "YOUR SAVED VIEWS:");
define("_formulize_DE_PUB_VIEWS", "PUBLISHED VIEWS:");
define("_formulize_DE_SEARCH_HELP", "Search here");
define("_formulize_GLOBAL_SEARCH", "Search:");
define("_formulize_MANAGE_VIEWS_TITLE", "Views:");
define("_formulize_MANAGE_SELECTION_TITLE", "Select entries:");
define("_formulize_MANAGE_ACTIONS_TITLE", "Alter entries:");
define("_formulize_MANAGE_OPERATIONS_TITLE", "Actions:");
define("_formulize_DE_CHANGEOWNER_SELECT_NEW_OWNER", "Choose the new owner for the selected entries");
define("_formulize_DE_CHANGEOWNER_WHICH_FORMS", "Change ownership for which forms in the dataset?");
define("_formulize_DE_CHANGEOWNER_CANCEL_BUTTON", "Cancel");
define("_formulize_DE_CHANGEOWNER_CONFIRM_BUTTON", "Confirm");
define("_formulize_DE_SEARCH_POP_HELP", "Click here for info about the search terms");
define("_formulize_DE_SEARCH_HELP_TITLE", "Search cheat sheet");
define("_formulize_DE_TOGGLE_SEARCHES", "Click to open the search interface");
define("_formulize_DE_MINE", "Entries by me");
define("_formulize_DE_GROUP", "Entries by all users in my group(s)");
define("_formulize_DE_ALL", "Entries by all users in all groups");
define("_formulize_DE_GO", "Apply search terms");
define("_formulize_DE_MODIFYSCREEN", "Configure this Screen");
define("_formulize_DE_CHANGECOLS", "Change columns");
define("_formulize_DE_CLEAR_ALL", "Clear all selected columns");
define("_formulize_DE_RESET_COLS", "Reset to the initially selected columns");
define("_formulize_DE_PICKNEWCOLS", "Pick different columns to view");
define("_formulize_DE_AVAILCOLS", "Available columns:");
define("_formulize_DE_SHOWALLCOLS", "Click to show/hide more columns");
define("_formulize_DE_LASTMOD", "Last modified by");
define("_formulize_DE_CREATED", "Created by");
define("_formulize_DE_ON", "on");
define("_formulize_DE_VIEWDETAILS", "Click to view details for this entry.");
define("_formulize_DE_RESETVIEW", "Reset view");
define("_formulize_DE_CALCS", "Calculations");
define("_formulize_DE_ADVCALCS", "Procedures");
define("_formulize_DE_EXPORT", "Export Entries");

// new constants related to the export popup
define("_formulize_DE_EXPORT_FILE_ERROR", "Sorry!  There is an error with the query file.  Please close this window, reload the list of entries page, and try exporting again.");
define("_formulize_DE_EXPORT_TITLE", "Export Data");
define("_formulize_DB_EXPORT_METAYES", "Include all metadata columns (user who created the entry, last modification time, etc)");
define("_formulize_DB_EXPORT_METANO", "Do not include metadata columns");
define("_formulize_DE_EXPORT_MAKEFILE", "Start data file download");
define("_formulize_DE_EXPORT_SHOW_ADVANCED", "Show advanced options");
define("_formulize_DE_EXPORT_HIDE_ADVANCED", "Hide advanced options");
define("_formulize_DB_EXPORT_TO_EXCEL", "Use compatibility mode for some versions of Microsoft Excel (helps with accented characters in some cases)");
define("_formulize_DB_EXPORT_NULL_OPTION", "Use this value in place of all NULL values: ");
define("_formulize_EXPORT_FILENAME_TEXT", "Exported_data_from");


define("_formulize_DE_EXPORT_CALCS", "Export Calcs");
define("_formulize_DE_SAVE", "Save view");
define("_formulize_DE_DELETE", "Delete view");
define("_formulize_DE_ADDENTRY", "Add one entry");
define("_formulize_DE_ADDSINGULAR", "Add %s");
define("_formulize_DE_UPDATESINGULAR", "Update my %s");
define("_formulize_DE_ADD_MULTIPLE_ENTRY", "Add multiple entries");
define("_formulize_DE_ADD_PLURAL_ENTRY", "Add %s");
define("_formulize_DE_PROXYENTRY", "Make a proxy entry");
define("_formulize_DE_UPDATEENTRY", "Update my entry");
define("_formulize_DE_DELETESEL", "Delete selected");
define("_formulize_DE_CLONESEL", "Clone selected");
define("_formulize_DE_CHANGEOWNER", "Change owner");
define("_formulize_DE_CLONE_PROMPT", "How many copies of the selected entries do you want to make? (use numbers, not words)");
define("_formulize_DE_CLONE_SELECT_FORMS", "Select which forms to include when cloning:");
define("_formulize_DE_CLONE_NUM_COPIES", "Number of copies:");
define("_formulize_DE_CLONE_CONFIRM_BUTTON", "Clone");
define("_formulize_DE_CLONE_CANCEL_BUTTON", "Cancel");
define("_formulize_DE_SELALL", "Select all");
define("_formulize_DE_CLEARALL", "Clear selection");
define("_formulize_DE_CONFIRMDEL", "You are about to delete the selected entries.  Please confirm!");
define("_formulize_DE_DELETE_USER_BUTTON", "Delete user");
define("_formulize_DE_DELETE_USER_CONFIRM", "Do you really want to delete %s?\n\nAny data they have entered will still be associated with their groups, but we will no longer have a name on file for who created the data. Consider disabling their account instead.\n\nClick OK to delete. Click Cancel to keep their account.");
define("_formulize_DE_DELETE_GROUP_BUTTON", "Delete group");
define("_formulize_DE_DELETE_GROUP_CONFIRM", "Do you really want to delete the group \"%s\"?\n\nThis cannot be undone.\n\nClick OK to delete. Click Cancel to keep the group.");
define("_formulize_UA_STATUS_ACTIVE", "Active");
define("_formulize_UA_STATUS_DISABLED", "Disabled");
define("_formulize_UA_STATUS_PENDING", "Pending confirmation");
define("_formulize_DE_DELBOXDESC", "Check this box to select/unselect this entry.");
define("_formulize_DE_CHOOSE_EXPORT", "Choose the export format you want");
define("_formulize_DE_EXPORT_INST", "Choose the format you would like your data exported in.  Comma delimited should work with all data.  However, if you have especially complex combinations of quotation marks and commas within your data itself, and your exported files are not formatting correctly, you may want to try one of the other delimiters instead.");
define("_formulize_DE_XCOMMA", "Comma delimited");
define("_formulize_DE_XTAB", "Tab delimited");
define("_formulize_DE_XCUST", "Custom:");
define("_formulize_DE_XF", "exported_");
define("_formulize_DE_EXPORTCALC_TITLE", "Calculation Results for: ");
define("_formulize_DE_CLICKSAVE", "Right click and save to download your data.");
define("_formulize_DE_CANCELCALCS", "Cancel calculations");
define("_formulize_DE_SHOWLIST", "Switch to entries");
define("_formulize_DE_HIDELIST", "Switch to calcs.");
define("_formulize_DE_SORTTHISCOL", "Click to sort entries by this column");
define("_formulize_DE_SHIFTSORT", "Shift+click to add as secondary sort");
define("_formulize_DE_MOREINFO", "Click for more info about this column");
define("_formulize_DE_FREEZECOLUMN", "Click to freeze this column so it's visible when you scroll right");

define("_formulize_DE_MOREINFO_TITLE", "More info about this form element");
define("_formulize_DE_MOREINFO_QUESTION", "Text for this question as it appears in the form:");
define("_formulize_DE_MOREINFO_OPTIONS", "Options for answering this question:");

define("_formulize_DE_DELETE_ALERT", "You are not allowed to delete that view from the list.");
define("_formulize_DE_CONF_DELVIEW", "You are about to delete this view!  Please confirm.");

//calculations
define("_formulize_DE_CALC_NEEDDATATYPES1", "<b>Important:</b> certain numeric calculations will only work properly if the element's database field type has been set correctly.  You can set database field types in ");
define("_formulize_DE_CALC_NEEDDATATYPES2", "the admin section, on the 'edit' page for each element.");
define("_formulize_DE_PICKCALCS", "Pick the calculations you want");
define("_formulize_DE_MODCALCS", "Modify Calculations");
define("_formulize_DE_CALC_COL", "Column(s) to use for the calculations:");
define("_formulize_DE_CALCSUB", "Add Calculation(s) to list");
define("_formulize_DE_CALC_CALCS", "Calculations to perform on the column(s):");
define("_formulize_DE_CALCGO", "Perform Requested Calculations");
define("_formulize_DE_REQDCALCS", "Requested Calculations:");
define("_formulize_DE_CALCALL", "Include blanks/zeros");
define("_formulize_DE_CALCNOBLANKS", "Exclude blanks/zeros");
define("_formulize_DE_CALCONLYBLANKS", "Include only blanks/zeros");
define("_formulize_DE_CALCJUSTNOBLANKS", "Exclude blanks");
define("_formulize_DE_CALCJUSTNOZEROS", "Exclude zeros");
define("_formulize_DE_CALCCUSTOM", "Exclude custom list:");
define("_formulize_DE_CALC_GROUPING", "Group results by...");
define("_formulize_DE_NOGROUPING", "Do not group results");
define("_formulize_DE_GROUPBYCREATOR", "Group by: User who made entry");
define("_formulize_DE_GROUPBYCREATEDATE", "Group by: Creation date");
define("_formulize_DE_GROUPBYMODIFIER", "Group by: User who last modified entry");
define("_formulize_DE_GROUPBYMODDATE", "Group by: Last modification date");
define("_formulize_DE_GROUPBYCREATOREMAIL", "Group by: Creator's e-mail address");
define("_formulize_DE_GROUPBYOWNERGROUPS", "Group by: Creator's groups");
define("_formulize_DE_CALC_LISTDISPLAY", "Only display calculations<br>(hide the list of entries)");
define("_formulize_DE_CALC_CREATOR", "User who made entry");
define("_formulize_DE_CALC_CREATEDATE", "Creation date");
define("_formulize_DE_CALC_MODIFIER", "User who last modified entry");
define("_formulize_DE_CALC_MODDATE", "Last modification date");
define("_formulize_DE_CALC_CREATOR_EMAIL", "Creator's e-mail address");
define("_formulize_DE_CALC_OWNERGROUPS", "Creator's groups");
define("_formulize_DE_REMOVECALC", "Remove this calculation from the list");
define("_formulize_DE_CALC_BTEXT", "Exclude which entries?");
define("_formulize_DE_CALC_GTEXT", "Group Results?");
define("_formulize_DE_CALC_GTEXT2", "2nd level Grouping?");
define("_formulize_DE_CALCHEAD", "Calculation Results");
define("_formulize_DE_CALC_SUM", "Total");
define("_formulize_DE_CALC_AVG", "Averages");
define("_formulize_DE_CALC_MIN", "Minimum Value");
define("_formulize_DE_CALC_MAX", "Maximum Value");
define("_formulize_DE_CALC_COUNT", "Counts");
define("_formulize_DE_CALC_PER", "Percentage Breakdown");
define("_formulize_DE_EXCLBLANKS", "Excludes blanks/zeros");
define("_formulize_DE_INCLBLANKS", "Includes blanks/zeros");
define("_formulize_DE_INCLONLYBLANKS", "Includes <i>only</i> blanks/zeros");
define("_formulize_DE_EXCLONLYBLANKS", "Excludes blanks");
define("_formulize_DE_EXCLONLYZEROS", "Excludes zeros");
define("_formulize_DE_EXCLCUSTOM", "Excludes these items: ");
define("_formulize_DE_CALC_MEAN", "Mean (average)");
define("_formulize_DE_CALC_STD", "Standard Deviation");
define("_formulize_DE_CALC_MEDIAN", "Median (50th Percentile)");
define("_formulize_DE_CALC_MEDIAN25", "25th Percentile");
define("_formulize_DE_CALC_MEDIAN75", "75th Percentile");
define("_formulize_DE_CALC_MODE", "Mode (most common)");
define("_formulize_DE_CALC_NO25OR75", "Not enough values to calculate this");
define("_formulize_DE_CALC_NUMENTRIES", "Total");
define("_formulize_DE_CALC_NUMUNIQUE", "Total Unique");
define("_formulize_DE_CALC_GRANDTOTAL", "Grand Total");
define("_formulize_DE_PER_ITEM", "Item");
define("_formulize_DE_PER_COUNT", "Count");
define("_formulize_DE_PER_PERCENT", "Percentage");
define("_formulize_DE_PER_PERCENTRESPONSES", "As % of responses");
define("_formulize_DE_PER_PERCENTENTRIES", "As % of entries");
define("_formulize_DE_PER_TOTAL", "TOTAL");
define("_formulize_DE_PER_TOTALRESPONSES", "responses");
define("_formulize_DE_PER_TOTALENTRIES", "entries");
define("_formulize_DE_PER_RESPONSESPERENTRY", "response(s) / entry");
define("_formulize_DE_DATAHEADING", "List of Entries");

//CHANGE SCOPE:
define("_formulize_DE_ADVSCOPE", "Advanced scope");
define("_formulize_DE_PICKASCOPE", "Choose the groups to use for the scope");
define("_formulize_DE_AVAILGROUPS", "Available groups:");
define("_formulize_DE_SCOPE_REGULAR_GROUPS", "Regular groups");
define("_formulize_DE_USETHISSCOPE", "Use these groups as the scope");
define("_formulize_DE_AS_ENTRIESBY", "Entries by: ");
define("_formulize_DE_AS_PICKGROUPS", "Entries by all users in...[pick groups]");
define("_formulize_DE_PICKDIFFGROUP", "Pick diff. groups");
define("_formulize_DE_NOGROUPSPICKED", "Please click on one or more groups from the list above.  Use CTRL-click to select more than one group.");


//SAVE VIEW:
define("_formulize_DE_SAVEVIEW", "Options for saving this view");
define("_formulize_DE_SAVE_UPDATE", "Update: ");
define("_formulize_DE_SAVE_REPLACE", "Replace: ");
define("_formulize_DE_SAVE_LASTLOADED", "most recently loaded view");
define("_formulize_DE_SAVE_AS", "[Save a new view]");
define("_formulize_DE_SAVE_USECURRENT", "Use the current view settings to...");
define("_formulize_DE_SAVE_SCOPE", "When this view is selected, only show entries made by...");
// this help line not used at the moment
define("_formulize_DE_SAVE_SCOPE_HELP", "To select specific groups, close this window and choose the [pick groups] option from the Current View.  Then click the <i>Save</i> button again.");
define("_formulize_DE_SAVE_SCOPE1", "The person viewing it and no one else");
define("_formulize_DE_SAVE_SCOPE2", "Everyone in the viewer's groups");
define("_formulize_DE_SAVE_SCOPE3", "Everyone in all groups (no limit)");
define("_formulize_DE_SAVE_SCOPE4", "Everyone in: ");
define("_formulize_DE_SAVE_SCOPE5", "Everyone in these groups, if the viewer is a member of the group too: ");
define("_formulize_DE_SAVE_SCOPE1_SELF", "Me");
define("_formulize_DE_SAVE_SCOPE2_SELF", "Everyone in my groups");
define("_formulize_DE_SAVE_SCOPE3_SELF", "Everyone in all groups (no limit)");
define("_formulize_DE_SAVE_SCOPE4_SELF", "Everyone in: ");
define("_formulize_DE_SAVE_NOSPECIFICS", "[no specific groups picked]");
define("_formulize_DE_SAVE_PUBGROUPS", "Publish this view to these groups");
define("_formulize_DE_SAVE_PUBFILTERS", "Make these elements available as filters");
define("_formulize_DE_SAVE_PUBFILTERS_DESC", "Normally, the visible columns are available as filters/search boxes. If you are making a screen where you want alternative columns to be used, select them here.");
define("_formulize_DE_SAVE_NOPUB", "[Do not publish this view]");
define("_formulize_DE_SAVE_LOCKCONTROLS", "Lock the controls?");
define("_formulize_DE_SAVE_LOCKCONTROLS_HELP1", "<span style=\"font-weight: bold;\">About locking the controls:</span>");
define("_formulize_DE_SAVE_LOCKCONTROLS_HELP2", "<span style=\"font-weight: normal;\">Certain actions, such as advanced searches, calculations and changing columns, can reveal more information to the viewer than what is presented by default.  When the controls are locked, and this view is selected by viewers who don't otherwise have access to these entries, then all actions that can reveal more information are turned off.  Locking the controls has no effect on viewers who can normally view all the details by themselves.</span>");
define("_formulize_DE_SAVE_ADVANCED", "Advanced options");
define("_formulize_DE_SAVE_USE_FEATURES", "Which features of the list should be saved?");
define("_formulize_DE_SAVE_UF_SCOPE", "Scope (entries from which groups)");
define("_formulize_DE_SAVE_UF_COLS", "Columns");
define("_formulize_DE_SAVE_UF_SEARCHES", "Searches");
define("_formulize_DE_SAVE_UF_SORT", "Sorting Order");
define("_formulize_DE_SAVE_UF_CALCS", "Caclulations");
define("_formulize_DE_SAVE_UF_EPP", "Entries per page");
define("_formulize_DE_SAVE_BUTTON", "Save the current view settings with these options");
define("_formulize_DE_SAVE_NEWPROMPT", "Please type a name for this view:");
define("_formulize_DE_SAVE_SEARCHES_FUNDAMENTAL", "Should the user be able to alter the saved searches?");
define("_formulize_DE_SAVE_SEARCHES_NOT_FUNDAMENTAL", "Yes. This is the normal behaviour.");
define("_formulize_DE_SAVE_SEARCHES_ARE_FUNDAMENTAL", "No. Treat the searches like fundamental filters.");

//IMPORT
define("_formulize_DE_IMPORTDATA", "Import Entries");

// CALENDAR
define("_formulize_CAL_ADD_ITEM", "Click to add a new item on this day.");
define("_formulize_CAL_RETURNFROMMULTI", "Return to the Calendar");

define("_formulize_CAL_MONTH_01", "January");
define("_formulize_CAL_MONTH_02", "February");
define("_formulize_CAL_MONTH_03", "March");
define("_formulize_CAL_MONTH_04", "April");
define("_formulize_CAL_MONTH_05", "May");
define("_formulize_CAL_MONTH_06", "June");
define("_formulize_CAL_MONTH_07", "July");
define("_formulize_CAL_MONTH_08", "August");
define("_formulize_CAL_MONTH_09", "September");
define("_formulize_CAL_MONTH_10", "October");
define("_formulize_CAL_MONTH_11", "November");
define("_formulize_CAL_MONTH_12", "December");

// Used by the list search "October" / "2026-10" period search, in addition to the full names above. Kept to 3 letters like the
// week day abbreviations below - if a language's abbreviations collide (two months sharing a short form), leave the colliding
// ones undefined rather than guessing; the full month name still works for those.
define("_formulize_CAL_MONTH_01_3ABRV", "Jan");
define("_formulize_CAL_MONTH_02_3ABRV", "Feb");
define("_formulize_CAL_MONTH_03_3ABRV", "Mar");
define("_formulize_CAL_MONTH_04_3ABRV", "Apr");
define("_formulize_CAL_MONTH_05_3ABRV", "May");
define("_formulize_CAL_MONTH_06_3ABRV", "Jun");
define("_formulize_CAL_MONTH_07_3ABRV", "Jul");
define("_formulize_CAL_MONTH_08_3ABRV", "Aug");
define("_formulize_CAL_MONTH_09_3ABRV", "Sep");
define("_formulize_CAL_MONTH_09_4ABRV", "Sept");
define("_formulize_CAL_MONTH_10_3ABRV", "Oct");
define("_formulize_CAL_MONTH_11_3ABRV", "Nov");
define("_formulize_CAL_MONTH_12_3ABRV", "Dec");

define("_formulize_CAL_WEEK_1", "Sunday");
define("_formulize_CAL_WEEK_2", "Monday");
define("_formulize_CAL_WEEK_3", "Tuesday");
define("_formulize_CAL_WEEK_4", "Wednesday");
define("_formulize_CAL_WEEK_5", "Thursday");
define("_formulize_CAL_WEEK_6", "Friday");
define("_formulize_CAL_WEEK_7", "Saturday");
define("_formulize_CAL_WEEK_1_3ABRV", "Sun");
define("_formulize_CAL_WEEK_2_3ABRV", "Mon");
define("_formulize_CAL_WEEK_3_3ABRV", "Tue");
define("_formulize_CAL_WEEK_4_3ABRV", "Wed");
define("_formulize_CAL_WEEK_5_3ABRV", "Thu");
define("_formulize_CAL_WEEK_6_3ABRV", "Fri");
define("_formulize_CAL_WEEK_7_3ABRV", "Sat");

// account creation
define("_formulize_ACTDETAILS", "Account Details:");
define("_formulize_PERSONALDETAILS", "Personal Details:");
define("_formulize_TYPEPASSTWICE_NEW", "(Type your password twice.  Must be at least ");
define("_formulize_TYPEPASSTWICE_CHANGE", "(To change your password, type a new password twice.  Must be at least ");
define("_formulize_CDISPLAYMODE", "Your default way of displaying comments/posts");
define("_formulize_CSORTORDER", "Your default sort order for comments/posts");
define("_formulize_CREATEACT", "Create My Account!");
define("_formulize_ACTCREATED", "Your account has been created and you are being logged into the site now.");
define("_formulize_USERNAME_HELP1", " (May not contain spaces.  Must be between ");
define("_formulize_USERNAME_HELP2", " and ");
define("_formulize_USERNAME_HELP3", " characters long)");
define("_formulize_PASSWORD_HELP1", " characters long)");

// "Other" for checkboxes and radio buttons:
define("_formulize_OPT_OTHERWORD", "Other");
define("_formulize_OPT_OTHER", _formulize_OPT_OTHERWORD.": ");

// Notifications
define("_formulize_DE_NOTBUTTON", "Notifications");
define("_formulize_DE_SETNOT", "Add a notification option for this form");
define("_formulize_DE_SETNOT_WHEN", "Send this notification when:");
define("_formulize_DE_SETNOT_TOME_WHEN", "Send me this notification when:");
define("_formulize_DE_SETNOT_WHEN_NEW", "a new entry is created");
define("_formulize_DE_SETNOT_WHEN_UPDATE", "an entry is updated");
define("_formulize_DE_SETNOT_WHEN_DELETE", "an entry is deleted");
define("_formulize_DE_SETNOT_WHO", "Send this notification to:");
define("_formulize_DE_SETNOT_WHO_ME", "me");
define("_formulize_DE_SETNOT_WHO_CURUSER", "the user who just created/updated/deleted the entry");
define("_formulize_DE_SETNOT_WHO_CREATOR", "the user who created the entry");
define("_formulize_DE_SETNOT_WHO_ELEMENTUIDS", "the user(s) selected in: ");
define("_formulize_DE_SETNOT_WHO_ELEMENTEMAIL", "the e-mail address specified in the form element: ");
define("_formulize_DE_SETNOT_NOELEMENTOPTIONS", "No user lists in this form");
define("_formulize_DE_SETNOT_WHO_LINKCREATOR", "the user who created the selected item(s) in this element: ");
define("_formulize_DE_SETNOT_NOLINKCREATOROPTIONS", "No linked elements in this form");
define("_formulize_DE_SETNOT_WHO_GROUP", "users in this group: ");
define("_formulize_DE_SETNOT_WHO_ARBITRARY", "these email addresses: ");
define("_formulize_DE_SETNOT_FOR", "Send this notification for:");
define("_formulize_DE_SETNOT_FOR_ALL", "all entries");
define("_formulize_DE_SETNOT_FOR_CON", "only entries that meet these conditions:");
define("_formulize_DE_SETNOT_ADDCON", "Add another condition");
define("_formulize_DE_SETNOT_TEMP", "Use a custom message template?  If so, type the filename here.");
define("_formulize_DE_SETNOT_TEMP_DESC", "Upload your custom message template file into the 'modules/formulize/language/english/mail_template/' folder.");
define("_formulize_DE_SETNOT_SUBJ", "Use a custom message subject line?  If so, type the subject here.");
define("_formulize_DE_SETNOT_SAVE", "Save this notification");
define("_formulize_DE_NOTLIST", "Current notifications");
define("_formulize_DE_NOT_WHENTEXT", "When ");
define("_formulize_DE_NOT_SENDTEXT", " send a notification to ");
define("_formulize_DE_NOT_CONTEXTIF", " only if ");
define("_formluize_DE_NOT_CONTEXTAND", ", and ");
define("_formulize_DE_NOT_TEMPTEXT", "Use this custom template file: ");
define("_formulize_DE_NOT_SUBJTEXT", "Use this custom subject line: ");
define("_formulize_DE_NOT_DIGEST_SUBJECT", "Notification Digest");

// multi-page forms
define("_formulize_DMULTI_THANKS", "Thank you!"); // the heading of the Thank You page, when the screen has no thanks text of its own
define("_formulize_DMULTI_NEXT", "Save and Continue");
define("_formulize_DMULTI_PREV", "Save and Go Back");
define("_formulize_DMULTI_SAVE", "Save and Finish");
define("_formulize_DMULTI_PAGE", "Page");
define("_formulize_DMULTI_OF", "of");
define("_formulize_DMULTI_SKIP", "One or more pages was skipped because they don't apply");
define("_formulize_DMULTI_CONTINUE", "Continue");
define("_formulize_DMULTI_JUMPTO", "Jump to page:");
define("_formulize_DMULTI_YOUAREON", "You are on:");


// import
define("_formulize_DE_IMPORT", "Import Data");
define("_formulize_DE_IMPORT_RESULTS", "Results...");
define("_formulize_DE_IMPORT_STEP1", "Download Spreadsheets:");
define("_formulize_DE_IMPORT_STEP3", "Tips");
define("_formulize_DE_IMPORT_STEP2", "Upload a spreadsheet with data to import:");
define("_formulize_DE_IMPORT_GO", "Upload");
define("_formulize_DE_IMPORT_VALIDATEDATA", "Automatically validate the structure and data in the .csv file before actually importing (highly recommended!)");
define("_formulize_DE_IMPORT_UPDATEDERIVED", "Automatically updated derived values in the form");
define("_formulize_DE_IMPORT_SENDNOTIFICATIONS", "Automatically send notifications to users based on the imported data");
define("_formulize_DE_IMPORT_IDENTIFIER_COLUMN", "This column uniquely identifies each entry in the spreadsheet:");
define("_formulize_DE_IMPORT_USEPKASID", "Advanced option: the value of the unique identifier column is also the internal entry id");
define("_formulize_DE_IMPORT_INSTRUCTIONS", "<p><b>Open the file you downloaded in a spreadsheet program, like Excel, and modify it</b> so it contains the data you want to upload.  You don't have to do this right now, you can modify the file and come back later to upload it.</p>

<p>When you save the file, <b>make sure you save it in .csv format.</b>  If you save it in a different format, like .xls, then the import process won't work!</p>

<p><b>You can only import data to the main form</b>, not any subforms or other connected forms. To import data to a connected form, you need to use a screen that is based on that form. You should import data to the primary form first, so that when you import data into other forms, they can link to the entries you have already imported. ie: Import the 'Countries' data first, then import the 'Cities.' That way, if the City form contains a link to its Country entry, the Country data will already be in place.</p>
");

define("_formulize_DE_IMPORT_INSTNEWPROFILE","<p><b>If you are creating new entries in the user profile form,</b> you must include a unique username, a full name, a password, a unique e-mail address and a valid registration code for each entry.  A new user account will be created for each entry, based on the information you provide.</p>");

define("_formulize_DE_IMPORT_INSTUPDATE", "<p>To update existing entries, <b>make sure you leave the values in the '"._formulize_ENTRY_ID."' column unchanged</b>, because that is how Formulize can tell which entry you are editing. You can also choose to use a different column to identify the entries, as long as it has a unique value for every entry (such as a student number, employee number, etc).</p>

<p><b>Every row in the spreadsheet (after the headings) represents one entry in the form.</b>  So if you want to import three entries, then you need to have three rows of data in the spreadsheet. The order of the rows does not matter. If you download a spreadsheet with all your data, and you delete rows from the spreadsheet and then upload it, that <i>will not</i> delete those entries from the database. That will simply update the entries that you did include in the spreadsheet.</p>

<p><b>If a question has a choice of answers,</b> the information in your spreadsheet must match exactly with the options in the form. This includes spelling, capitalization and spacing.  Some questions in some forms allow you to select more than one answer; for instance, a series of checkboxes.  <b>To include multiple answers in your spreadsheet,</b> each answer must be in the same cell with a line break between them.  In Excel, press ALT-Enter after each answer to add a line break.</p>");

define("_formulize_DE_IMPORT_NEWENTRYID", "Use this entry id");
define("_formulize_DE_IMPORT_INSTNEW", "<p><b>If you are creating new entries,</b> then the column called '" . _formulize_DE_CALC_CREATOR . "' can have the username or full name of the person who should be recorded as the entry's creator.  If you leave that column blank, then you will be recorded as the creator.  If you are updating existing entries, then this column is ignored.</p>");

define("_formulize_DE_IMPORT_BACK", "Go Back");
define("_formulize_DE_IMPORT_OR", "OR");
define("_formulize_DE_IMPORT_BLANK2", "Blank for making new entries");
define("_formulize_DE_IMPORT_DATATEMP2", "With data for editing entries");
define("_formulize_DE_IMPORT_DATATEMP3", "Templates always include all columns regardless of what columns are currently selected.  Templates only include the rows (entries) that are currently visible.  To include all entries, turn off all searches and other filters.");
define("_formulize_DE_IMPORT_DATATEMP4", "After you have downloaded the template, and made your changes,");
define("_formulize_DE_IMPORT_DATATEMP5", "go back to the import page and upload your template.");
define("_formulize_DE_IMPORT_USERNAME", "Username");
define("_formulize_DE_IMPORT_FULLNAME", "Full name");
define("_formulize_DE_IMPORT_PASSWORD", "Password");
define("_formulize_DE_IMPORT_EMAIL", "E-mail");
define("_formulize_DE_IMPORT_REGCODE", "Registration Code");

define("_formulize_DE_IMPORT_IDREQCOL", "ID number of this entry (do NOT remove or modify this column)");
define("_formulize_DE_CLICKSAVE_TEMPLATE", "Right click and save to download your template.");

define("_AM_FORMULIZE_SCREEN_LOE_TEMPLATE_ERROR", "There is an error in your template code.  Sorry, we don't know more than that.  Typos or syntax errors are the most common problems.  Also, if your template has an if...else condition around all its code, and that condition is never met, then there will be no template found which can cause this error.  To avoid that, make sure your template always outputs something, even if it's only '&amp;nbsp;'");
define("_AM_FORMULIZE_LOE_FIRSTPAGE", "<< First");
define("_AM_FORMULIZE_LOE_LASTPAGE", "Last >>");
define("_AM_FORMULIZE_LOE_ONPAGE", "Page");
define("_AM_FORMULIZE_LOE_PREVIOUS", "Previous");
define("_AM_FORMULIZE_LOE_NEXT", "Next");
define("_AM_FORMULIZE_LOE_TOTAL", "Showing entries: %d to %d of %d.");
define("_AM_FORMULIZE_LOE_PAGE_X_OF_Y", "Page %s of %s");
define("_AM_FORMULIZE_LOE_HIDE_REPEATS", "Hide repeating data:");

define("_formulize_DE_LOE_LIMIT_REACHED1", "There are");
define("_formulize_DE_LOE_LIMIT_REACHED2", "entries in the list.  It would take a long time to retrieve them.  You can use search terms to limit the number of entries, or");
define("_formulize_DE_LOE_LIMIT_REACHED3", "you can click here to have the system retrieve all the entries.");

define("_formulize_OUTOFRANGE_DATA","Keep this other value found in the database: ");

define("_AM_FORMULIZE_PREVIOUS_OPTION", "Use a previous answer:");
define("_formulize_VALUE_WILL_BE_CALCULATED_AFTER_SAVE","This will be determined after the form is saved");

define("_formulize_QSF_DefaultText", "Show all");
define("_formulize_QDR_to", "to");
define("_formulize_QDR_go", "Go");
define("_formulize_BLANK_KEYWORD", "{BLANK}");
define("_SHOW_BLANKS", "Show Blanks");

define("_formulize_ERROR_IN_LEFTRIGHT", "There appears to be an error in the PHP code that generates the text for this space.  Please notify the webmaster.");

// Shown in place of the embedded PHP region in element help text when the code fails
define("_formulize_ERROR_IN_PHP_CODE", "There is an error in your PHP code");

// Shown in place of a default value when the PHP code that generates it fails. Only people who can
// edit the form see this - everyone else gets a blank value - so it is addressed to the person who
// is in a position to fix the code.
define("_formulize_ERROR_IN_DEFAULT_VALUE_CODE", "There is an error in the PHP code that generates the default value for this field. The error has been logged. Only people who can edit this form see this message.");

define("_formulize_GENERIC_FILTER_ALL", "No filter in effect (select this to clear existing filters)");
define("_formulize_GENERIC_FILTER_CON", "Filter based on this/these conditions:");
define("_formulize_GENERIC_FILTER_ADDBUTTON", "Add another condition");
/* ALTERED - 20100315 - freeform - jeff - start */
define("_formulize_GENERIC_FILTER_MATCH_ALL", "Match all of these:");
define("_formulize_GENERIC_FILTER_MATCH_ONEORMORE", "Match one or more of these:");
/* ALTERED - 20100315 - freeform - jeff - stop */

define("_formulize_REQUIRED_UNIQUE", "The value you entered for '%s' has been entered already.  You must type a unique value.");

// A date element's earliest and latest dates (check_date_limits(), in formulize_elementScripts() in include/functions/element_scripts.php).
// Every constant starting _formulize_JS_DATE_LIMIT_ goes to the script, which knows it by the rest of its name. %s is the date.
define("_formulize_JS_DATE_LIMIT_TOO_EARLY", "The date you selected is too far in the past.\n\nPlease select a date on or after %s.");
define("_formulize_JS_DATE_LIMIT_TOO_LATE", "The date you selected is too far in the future.\n\nPlease select a date on or before %s.");

// The checks before a form is submitted (formulize_submitStepJs() in include/functions/element_scripts.php).
// Every constant starting _formulize_JS_SUBMIT_ goes to the script, which knows it by the rest of its name. %s is what was typed.
define("_formulize_JS_SUBMIT_NUMBERS_ONLY", "You have entered %s in a box that is supposed to have numbers only.  The letters will be removed if you save.  Is this OK?");
define("_formulize_JS_SUBMIT_CONDITIONAL_ERROR", "Error: something unexpected happened when trying to display conditional elements. Please contact the webmaster for assistance.");

define("_formulize_NO_MATCH_FOUND", "No match found");
define("_formulize_NO_MATCH_FOUND_PARTIAL", "No match found - %s"); // when no option in an autocomplete has all the words typed, but some have some of them. %s is _formulize_SHOW_PARTIAL_MATCHES, as a link
define("_formulize_SHOW_PARTIAL_MATCHES", "show partial matches");
define("_formulize_NEW_VALUE", "New Value: ");
define("_formulize_NEW_VALUE_FORM", "New Value: %1\$s - %2\$s"); // when users fill in the whole entry for a new value in an autocomplete. %1$s is what they typed, and %2$s is _formulize_NEW_VALUE_FORM_LINK, as a link
define("_formulize_NEW_VALUE_FORM_LINK", "fill in the details");

define("_formulize_ENTRY_IS_LOCKED", "Some or all of the data on this page has been opened by '%s', therefore it is locked and you cannot make any changes to it.  Wait for the other person to save the data, or get a webmaster to save it (webmasters can override locks like this).");

/* Upload element translation by François */
define("_AM_UPLOAD", "Upload a file:");
define("_AM_UPLOAD_DELETE", "  Delete this file");
define("_AM_UPLOAD_DELETE_FAIL", "There was an error deleting the file, please reload the form and try again.");
define("_AM_UPLOAD_DELETE_WARN", "Do you really want to delete this file?");
define("_AM_UPLOAD_LOST", "Your file was uploaded, but could not be moved to a permanent location on the server. Please try again. If this happens again, please inform the webmaster about this error.");
define("_AM_UPLOAD_MOD", "Replace this with a new file:");
define("_AM_UPLOAD_NOLOCATION", "Your file was uploaded, but the location where we need to save it on the server does not exist. Please inform the webmaster about this error.");
define("_AM_UPLOAD_ERROR_MIMETYPES", "The type of file you uploaded is not allowed for '");
define("_AM_UPLOAD_ERR_INI_SIZE", "Your file is larger than the maximum size allowed by the web server.");
define("_AM_UPLOAD_ERR_FORM_SIZE", "Your file is larger than the maximum size allowed for '");
define("_AM_UPLOAD_ERR_PARTIAL", "The file was only partially uploaded.  Please try again.");
define("_AM_UPLOAD_ERR_NO_TMP_DIR", "There is no temporary folder on the server to save your file in. Please inform the webmaster about this error.");
define("_AM_UPLOAD_ERR_CANT_WRITE", "Your file was uploaded, but could not be saved on the web server, maybe because the hard drive is full. Please inform the webmaster about this error.");
define("_AM_UPLOAD_ERR_EXTENSION", "The web server rejected your file (a PHP extension stopped it from being uploaded).");
/* End Upload element translation by François */

define("_AM_GOOGLEFILE_SELECT", "Select");
define("_AM_GOOGLEFILE_DELETE_WARN", "Are you sure you want to remove");
define("_AM_GOOGLEFILE_REQUIRED", "You must select a file for");


define("_formulize_CLOSE_FORM_ELEMENT", "You need to close the form element that is open first before you edit this one");

define("_formulize_FROM", "From:");
define("_formulize_TO", "To:");

define("_formulize_NEGATIVEFILTER", "Not: ");
define("_formulize_COULD_NOT_GENERATE_THUMBNAIL", "Could not generate thumbnail for image");
define("_formulize_IMAGE_NOT_FOUND", "Image not found");
define("_formulize_IMAGE_TOO_LARGE", "Generation would likely exceed the PHP memory limit of ".ini_get('memory_limit'));

define("_formulize_OFFICE_USE_ONLY", "Office Use Only");
define("_formulize_SHOW", "Show");
define("_formulize_HIDE", "Hide");
define("_formulize_ERRORTITLE", "There was an error when preparing this page");
define("_formulize_ERRORLOGGED", "We apologize for the inconvenience. This error has been logged.");
define("_formulize_ERRORMSGONSCREEN", "<blockquote>\n\"%s\"<br>\nOn line <b>%u</b> in %s\n</blockquote>\n");
define("_formulize_ERRORREPORT", "**Error:\n\"%s\"\nOn line %u in %s\n\n**Stacktrace:\n%s\n\n**User reported details:\n");
define("_formulize_ERRORSENT1", "Thank you for the report");
define("_formulize_ERRORSENT2", "A webmaster will review the details shortly.");

define("_formulize_NEWENTRY", "New Entry");
define("_formulize_ENTRY", "Entry");

define("_formulize_USER_ACCOUNT_EN", "User Account");
define("_formulize_USER_ACCOUNT_FR", "Compte utilisateur");
define("_formulize_USERACCOUNTUID", "User ID");
define("_formulize_USERACCOUNTFULLNAME", "Full Name");
define("_formulize_USERACCOUNTFIRSTNAME", "First Name");
define("_formulize_USERACCOUNTLASTNAME", "Last Name");
define("_formulize_USERACCOUNTEMAIL", "Email Address");
define("_formulize_USERACCOUNTUSERNAME", "Username");
define("_formulize_USERACCOUNTPASSWORD_CREATE", "Create a ");
define("_formulize_USERACCOUNTPASSWORD_UPDATE", "Change ");
define("_formulize_USERACCOUNTPASSWORD", "Password");
define("_formulize_USERACCOUNTTIMEZONE", "Timezone");
define("_formulize_USERACCOUNTPHONE", "Phone Number");
define("_formulize_USERACCOUNTNOTIFICATIONMETHOD", "Notification Method");
define("_formulize_USERACCOUNT2FA", "Two-Factor Authentication Settings");
define("_formulize_USERACCOUNTGROUPMEMBERSHIP", "Group Memberships");
define("_formulize_USERACCOUNTSTATUS", "Account Status");
define("_formulize_USERACCOUNTREGISTRATIONDATE", "Registration Date");
define("_formulize_USERACCOUNTLASTLOGIN", "Last Login");
define("_formulize_USERACCOUNTMASQUERADE", "Masquerade");

// Self-service signup (signup.php)
define("_formulize_SIGNUP_TITLE", "Create an Account");
define("_formulize_SIGNUP_ACCOUNT_DETAILS", "Your account details");
define("_formulize_SIGNUP_CREATE_BUTTON", "Create Account");
define("_formulize_SIGNUP_SENDING", "Creating your account…");
define("_formulize_SIGNUP_NO_CONTACT", "We could not find a way to send you a confirmation code. Please contact the site administrator for help activating your account.");
define("_formulize_SIGNUP_TOKEN_PROMPT", "Have an invitation code? Enter it here:");
define("_formulize_SIGNUP_TOKEN_PROMPT_REQUIRED", "An invitation code is required to sign up. Enter it here:");
define("_formulize_SIGNUP_TOKEN_REQUIRED", "You need a valid invitation code to create an account. Enter your code above to continue.");
define("_formulize_SIGNUP_TOKEN_APPLY", "Apply");
define("_formulize_SIGNUP_TOKEN_ACCEPTED", "Invitation code accepted.");
define("_formulize_SIGNUP_TOKEN_GRANTS", "You will be added to: %s.");
define("_formulize_SIGNUP_TOKEN_REMOVE", "Remove");
define("_formulize_SIGNUP_TOKEN_EMPTY", "Please enter an invitation code, or leave it blank to continue without one.");
define("_formulize_SIGNUP_TOKEN_INVALID", "That invitation code is not valid or has expired. You can still create an account without a code.");
define("_formulize_SIGNUP_CONFIRM_TITLE", "Confirm Your Account");
define("_formulize_SIGNUP_CONFIRM_INSTRUCTIONS", "We sent a confirmation code to %s. Enter it below to activate your account.");
define("_formulize_SIGNUP_CONFIRM_BUTTON", "Confirm");
define("_formulize_SIGNUP_BAD_CODE", "That code was not correct. Please try again.");
define("_formulize_SIGNUP_RESEND", "send a new code");
define("_formulize_SIGNUP_RESEND_PROMPT", "Didn't get it? You can %s.");
define("_formulize_SIGNUP_RESENT", "A new code has been sent.");
define("_formulize_SIGNUP_SESSION_LOST", "Your signup session has expired. Please start again.");
define("_formulize_SIGNUP_ALREADY_ACTIVE", "Your account is already active. Please log in.");
define("_formulize_SIGNUP_DUPLICATE", "That %s is already in use. Please use a different one.");
define("_formulize_SIGNUP_THROTTLED", "Too many accounts have been created from your location recently. Please wait a little while and try again.");

define("_formulize_EAGGROUPMEMBERS", "Group Members");
define("_formulize_GMM_SAVE_FIRST", "Save the group first to manage members.");
define("_formulize_GMM_MEMBER", "member");
define("_formulize_GMM_MEMBERS", "members");
define("_formulize_GMM_SHOWING_FIRST", "showing first");
define("_formulize_GMM_MATCHING", "matching");
define("_formulize_GMM_TAB_MEMBERS", "Current Members");
define("_formulize_GMM_TAB_ADD_MEMBERS", "Add Members");
define("_formulize_GMM_SEARCH_PLACEHOLDER", "Search members…");
define("_formulize_GMM_FIND_USER_PLACEHOLDER", "Find user by name or username…");
define("_formulize_GMM_SEARCH_BUTTON", "Search");
define("_formulize_GMM_REMOVE_BUTTON", "Remove");
define("_formulize_GMM_CANCEL_BUTTON", "Cancel");
define("_formulize_GMM_ADD_BUTTON", "Add");
define("_formulize_GMM_SEARCHING", "Searching…");
define("_formulize_GMM_NO_MEMBERS_FOUND", "No members found.");
define("_formulize_GMM_ERROR_LOADING", "Error loading members.");
define("_formulize_GMM_PENDING_REMOVALS", "Pending removals (saved with form):");
define("_formulize_GMM_MIN_CHARS", "Enter at least 2 characters to search.");
define("_formulize_GMM_NO_USERS_FOUND", "No users found.");
define("_formulize_GMM_NO_NEW_USERS", "No new users found (all may already be pending).");
define("_formulize_GMM_ERROR_SEARCHING", "Error searching.");
define("_formulize_GMM_PENDING_ADDITIONS", "Pending additions (saved with form):");
define("_formulize_GMM_REGISTERED_USERS_FIXED", "Every account is always a member of this group, so no one can be added or removed."); // shown instead of Remove and Add Members when the group is Registered Users
define("_formulize_UA_MASQUERADE_BUTTON", "Masquerade");
define("_formulize_UA_MASQUERADE_HELP", "View the site as this user");
define("_formulize_USERACCOUNT_2FAOPTION_EMAIL", "Email a code");
define("_formulize_USERACCOUNT_2FAOPTION_SMS", "Text a code");
define("_formulize_USERACCOUNT_2FAOPTION_AUTHAPP", "Use an authenticator app");
define("_formulize_USERACCOUNT_PWREPEATDESC", "Type the password twice for confirmation");

// An embedded screen the visitor is not allowed to see
// (formulize_embeddedNoPermissionHtml() in modules/formulize/include/functions.php)
define("_formulize_EMBED_SIGNIN_NEEDED", "You need to sign in to use this form.");
define("_formulize_EMBED_SIGNIN_NEWTAB", "Signing in has to happen in its own tab rather than here, so this opens in a new one.");
define("_formulize_EMBED_NOPERM_ACCOUNT", "You are signed in, but this screen is not available to your account. If you think it should be, ask whoever looks after this site.");
define("_formulize_EMBED_OPEN_NEWWINDOW", "Open this in a new window");

// Autocomplete component - removing a selected value (issue #92)
define("_formulize_AUTOCOMPLETE_REMOVE", "Remove");
define("_formulize_AUTOCOMPLETE_REMOVE_ITEM", "Remove %s");
define("_formulize_AUTOCOMPLETE_CONFIRM_MESSAGE", "Remove %s from the selected items?");
define("_formulize_AUTOCOMPLETE_CONFIRM_MESSAGE_GENERIC", "Remove this item from the selected items?");
define("_formulize_AUTOCOMPLETE_NEW_ENTRY_NOT_SELECTED", "The new entry was saved, but it could not be selected here. Try again?\n\nIf you choose Cancel, you can select it once you have saved this form."); // when someone filled in the whole entry for a new value, and the page could not get it afterwards. In a box with OK and Cancel buttons.

// Popover pickers for the checkbox and date range filters in a list's column search cells
define("_formulize_FILTERPOP_ANY_DATE", "Any date");
define("_formulize_FILTERPOP_SELECTED", "%s selected");
define("_formulize_FILTERPOP_FIND", "Find");
define("_formulize_FILTERPOP_NO_MATCHES", "Nothing matches");
define("_formulize_FILTERPOP_CLEAR", "Clear");
define("_formulize_FILTERPOP_CANCEL", "Cancel");
// the date shortcuts: the From ones, then the To ones. %s is where the box for the number of days goes
define("_formulize_FILTERPOP_TODAY", "Today");
define("_formulize_FILTERPOP_LAST_MONDAY", "Last Monday");
define("_formulize_FILTERPOP_FIRST_OF_MONTH", "First of this month");
define("_formulize_FILTERPOP_DAYS_AGO", "%s days ago");
define("_formulize_FILTERPOP_JAN_1", "Jan 1 this year");
define("_formulize_FILTERPOP_NEXT_FRIDAY", "Next Friday");
define("_formulize_FILTERPOP_LAST_OF_MONTH", "Last day of this month");
define("_formulize_FILTERPOP_DAYS_FROM_NOW", "%s days from now");
define("_formulize_FILTERPOP_DEC_31", "Dec 31 this year");
define("_formulize_FILTERPOP_NUMBER_OF_DAYS", "Number of days");
define("_formulize_FILTERPOP_TYPE_SEARCH", "Type a search term");
define("_formulize_FILTERPOP_PICK_INSTEAD", "Pick instead of typing");
define("_formulize_FILTERPOP_FROM_DATE", "From %s");
define("_formulize_FILTERPOP_UNTIL_DATE", "Until %s");
// the Time range filter in a list's search cell
define("_formulize_FILTERPOP_ANY_TIME", "Any time");
define("_formulize_FILTERPOP_FROM_TIME", "From %s"); // %s is a time, ie: From 9:00am
define("_formulize_FILTERPOP_UNTIL_TIME", "Until %s"); // %s is a time, ie: Until 5:00pm
define("_formulize_FILTERPOP_NOW", "Now");
define("_formulize_FILTERPOP_MINUTES_AGO", "%s minutes ago"); // %s is a box for the number of minutes
define("_formulize_FILTERPOP_MINUTES_FROM_NOW", "%s minutes from now"); // %s is a box for the number of minutes
define("_formulize_FILTERPOP_NUMBER_OF_MINUTES", "Number of minutes");
define("_formulize_FILTERPOP_MORNING", "Morning"); // midnight to noon
define("_formulize_FILTERPOP_AFTERNOON", "Afternoon"); // noon to 5pm
define("_formulize_FILTERPOP_EVENING", "Evening"); // 5pm to midnight
define("_formulize_FILTERPOP_LAST_HOUR", "In the last hour");
define("_formulize_FILTERPOP_NEXT_HOUR", "In the next hour");
define("_formulize_FILTERPOP_WHOLE_RANGE", "Parts of the day"); // names the group of shortcuts that set both times, for screen readers
// the Search box at the top of a column: type a search term, or pick from the values that match it
define("_formulize_SEARCHBOX_LABEL", "Search %s");
define("_formulize_SEARCHBOX_LOADING", "Finding matches...");
define("_formulize_SEARCHBOX_MORE", "Showing the first %s. Type more to narrow them down.");
define("_formulize_SEARCHBOX_CLEAR", "Clear the values picked");
define("_formulize_SEARCHBOX_ERROR", "The values could not be found. You can still search for what you typed.");
// a value offered in a list's filters that has the same text as another, followed by the number of the entry it comes from, so they can be told apart
define("_formulize_QSF_DUPLICATE_LABEL", "%1\$s (%2\$s)");

// ---- Map screens (include/mapdisplay.php and include/js/mapscreen.js) ----
// the link in a pin's popup that opens the entry
define("_formulize_MAP_VIEW_ENTRY", "View Entry");
// Every constant starting _formulize_MAP_JS_ goes to the map's script, which knows it by the rest of its name.
// The Add button reads CANCEL while someone is choosing where the new entry goes on the map.
define("_formulize_MAP_JS_CANCEL", "Cancel");
define("_formulize_MAP_JS_PLACE_HINT", "Click the map where the new entry goes. Press Esc to cancel.");
// on a map that shows areas, while someone draws the area of a new entry
define("_formulize_MAP_JS_DRAW_HINT", "Click the map at each corner of the new area. Click the first corner again, or press Enter, to finish. Backspace removes the last corner, and Esc cancels.");
define("_formulize_MAP_JS_FINISH", "Finish the area");
define("_formulize_MAP_JS_UNDO", "Remove the last corner");

// ---- Map Shape elements (class/mapShapeElement.php and include/js/mapshape.js) ----
define("_formulize_MAP_SHAPE_DRAW", "Draw the area");
define("_formulize_MAP_SHAPE_CLEAR", "Clear");
// read only, for an entry with no area
define("_formulize_MAP_SHAPE_NONE", "No area drawn");
// in a list of entries, in place of the coordinates. %s is the number of corners
define("_formulize_MAP_SHAPE_LIST_SUMMARY", "Area with %s corners");
// Every constant starting _formulize_MAP_SHAPE_JS_ goes to the element's script. The Draw button reads CANCEL while someone draws.
define("_formulize_MAP_SHAPE_JS_DRAW_HINT", "Click the map at each corner of the area. Click the first corner again to finish. Press Esc to cancel. Afterwards, drag a corner to move it, drag the point between two corners to add one, or right-click a corner to remove it.");
define("_formulize_MAP_SHAPE_JS_CANCEL", "Cancel");
define("_formulize_MAP_SHAPE_AREA_DEFAULT_CAPTION", "Size of the area"); // the caption of the size element a new Map Shape element comes with
define("_formulize_MAP_SHAPE_AREA_UNIT_HECTARES", "ha");
define("_formulize_MAP_SHAPE_AREA_UNIT_ACRES", "ac");
define("_formulize_MAP_SHAPE_AREA_UNIT_SQUARE_KILOMETRES", "km²");
define("_formulize_MAP_SHAPE_AREA_UNIT_SQUARE_MILES", "sq mi");
define("_formulize_MAP_SHAPE_AREA_UNIT_SQUARE_METRES", "m²");

// activity lists, on the All Applications page and in template screens
define("_formulize_ACTIVITY_NEW", "New");
define("_formulize_ACTIVITY_UPDATED", "Updated");
define("_formulize_ACTIVITY_DELETED", "Deleted");
define("_formulize_ACTIVITY_ENTRY", "Entry %s"); // %s is the entry's number, for an entry that has no name
define("_formulize_ACTIVITY_TOTAL", "entries in total"); // follows a number
define("_formulize_ACTIVITY_UNSEEN", "%s unseen"); // %s is how many entries have changed since the person last looked at them
define("_formulize_ACTIVITY_LINE_UNSEEN", "Changed since you last saw it");
define("_formulize_ACTIVITY_EMPTY", "There is nothing here right now.");
define("_formulize_ACTIVITY_VIEW_ALL", "View all");
define("_formulize_ACTIVITY_MARK_SEEN", "Mark all as seen");
// the menu in a list's corner, for choosing whose entries it shows
define("_formulize_ACTIVITY_SCOPE_SHOWN", "Entries shown: %s"); // %s is one of the three below, or _formulize_ACTIVITY_SCOPE_MIXED
define("_formulize_ACTIVITY_SCOPE_HEADING", "Entries shown");
define("_formulize_ACTIVITY_SCOPE_MINE", "Mine");
define("_formulize_ACTIVITY_SCOPE_GROUP", "My groups'");
define("_formulize_ACTIVITY_SCOPE_ALL", "Everyone's");
define("_formulize_ACTIVITY_SCOPE_MIXED", "Mixed"); // several lists in one card, which don't all show the same entries
