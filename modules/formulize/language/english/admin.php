<?php
/*mod Language for admin side, by François T*/

/*mod Language for applications*/
define("_AM_APP_APPLICATION","Application: ");
define("_AM_APP_SETTINGS","Settings");
define("_AM_APP_FORMS","Forms");
define("_AM_APP_FORM","Form: ");
define("_AM_APP_RELATIONSHIPS_CREATE"," Create a new relationship");
define("_AM_APP_RELATIONSHIPS_MANAGE"," Manage existing relationships");
define("_AM_APP_RELATIONSHIPS_DELETE_CONFIRM","Are you sure you want to delete this relationship, and all its links?");
define("_AM_APP_RELATIONSHIPS","Relationships");
define("_AM_APP_RELATIONSHIP_CREATESUBFORM1", "Embed the <i>");
define("_AM_APP_RELATIONSHIP_CREATESUBFORM2", "</i> form inside the <i>");
define("_AM_APP_RELATIONSHIP_CREATESUBFORM3", "</i> form, so users can interact with them both at once");
define("_AM_APP_RELATIONSHIP_UNIFIEDDELETE", "When the user deletes an entry in one form, delete the linked entries in the other form");
define("_AM_APP_RELATIONSHIP_ONE2ONE_DISPLAYTOGETHER", "When the forms are shown together, and the linking value is changed, change the entry in the other form to match");
define("_AM_APP_RELATIONSHIP_ONE2ONE_SYNCENTRIES", "When the user saves an entry in one form, create a matching entry in the other form if one does not exist already");

define("_AM_APP_FORMWITHNOAPP","Forms that don't belong to an application");
define("_AM_APP_SCREENS","Screens");
define("_AM_APP_ELEMENTS","Elements");
define("_AM_APP_ENTRIES","Entries");
define("_AM_APP_ONE", "One");
define("_AM_APP_USERS","Users");
define("_AM_APP_IN","in");
define("_AM_APP_GROUPS","Groups");
define("_AM_APP_NEWFORM","ie: Museum Exhibits");
define("_AM_APP_NEWSINGULAR","ie: Exhibit");
define("_AM_APP_NEWPLURAL","ie: Exhibits");
define("_AM_APP_USETITLE","Use the form's title");
define("_AM_APP_NAMEQUESTION","What is the name of this Application?");
define("_AM_APP_DESCQUESTION","Description of this application:");
define("_AM_APP_FORMSIN","Forms in this application:");
define("_AM_APP_CONFIGURE","Configure");
define("_AM_APP_VIEW","View");
define("_AM_APP_OPS","Ops");
define("_AM_APP_VIEW_DEFAULT_SCREEN","View (with the Default Screen's options)");
define("_AM_APP_VIEW_OPTIONS_SCREEN","Master List");
define("_AM_APP_CLONE_SIMPLY","Clone");
define("_AM_APP_CLONE_WITHDATA","Clone with data");
define("_AM_APP_LOCKDOWN","Lockdown");
define("_AM_APP_DELETE_FORM","Delete");
define("_AM_APP_CREATE_NEW_SCREEN","Create a new screen");
define("_AM_APP_DEFAULTSCREENS","Default Screens:");
define("_AM_APP_MORESCREENS","...more screens");





/*mod Language for home*/
define("_AM_HOME_PREF"," Formulize Preferences");
define("_AM_HOME_NEWDATATABLE"," Create a new reference to a datatable");
define("_AM_HOME_MANAGEAPP","Manage your applications");
define("_AM_HOME_NEWFORM"," Create a new form");
define("_AM_HOME_CONFIRMDELETEFORM","Are you sure you want to delete this form?  All data associated with this form will be lost.");
define("_AM_HOME_CONFIRMDELETEAPP","Are you sure you want to delete this application?  All the forms will be unaffected, but the application will no longer appear in the application list.");
define("_AM_HOME_CONFIRMLOCKDOWN","Are you sure you want to lockdown this form?  You will be unable to change any of the configuration settings for the form or its elements once the form is locked down.");
define("_AM_HOME_APP_CONFIG","Configure this application and the relationships of its forms");
define("_AM_HOME_APP_DELETE","Delete this application");
define("_AM_HOME_APP_DESC","To assign a form to an application, look on the Settings tab when configuring the form.");
define("_AM_HOME_APP_RELATION","Configure relationships for these forms");
define("_AM_HOME_GOBACKTO","Go Back to ");
define("_AM_HOME_SAVECHANGES","Save your changes");
define("_AM_HOME_WARNING_UNSAVED","You have unsaved changes!");




/*mod Language for elements*/
define("_AM_ELE_NAMEANDSETTINGS","Name & Settings");
define("_AM_ELE_DISPLAYSETTINGS","Display Settings");
define("_AM_ELE_CONVERT_ML", "Convert to multi-line text box");
define("_AM_ELE_CONVERT_SL", "Convert to single-line text box");
define("_AM_ELE_CONVERT_CB", "Convert to check boxes");
define("_AM_ELE_CONVERT_RB", "Convert to radio buttons.");
define("_AM_ELE_ADDINGTOFORM","Add an element to the form");
define("_AM_ELE_MANAGINGELEFORM","Manage the elements in the form");
define("_AM_ELE_CLICKTOADD","Click an element name to add it");
define("_AM_ELE_CLICKDRAGANDDROP","Click and drag the elements to re-order them");
define("_AM_ELE_MLTEXT", "Multi-line text box");
define("_AM_ELE_DROPDORLIST", "(Dropdown box or List box)");
define("_AM_ELE_SELECTEXPLAIN","Dropdowns, autocompletes, list boxes (HTML &lt;select>)");
define("_AM_ELE_DATEBOX","Date box");
define("_AM_ELE_SUBFORMEXPLAIN", "Subform (another form with a relationship to this one)");
define("_AM_ELE_LINKSELECTEDABOVE", "Use the linked field selected above");
define("_AM_ELE_VALUEINLIST", "Use the value displayed in the list");
define("_AM_ELE_LINKFIELD_ITSELF", "Use the linked field itself (alphabetical sort)");
define("_AM_CONVERT_RB_CB", "Convert these radio buttons to checkboxes?");
define("_AM_CONVERT_CB_RB", "Convert these checkboxes to radio buttons?");
define("_AM_CONVERT_SB_CB", "Convert this select box to checkboxes?");

define("_AM_ELE_CATEGORY_CHOOSEATYPE","Choose a Type:");
define("_AM_ELE_CATEGORY_TEXTBOXES","Text Boxes");
define("_AM_ELE_CATEGORY_SELECTORS","Selectors");
define("_AM_ELE_CATEGORY_MISC","Misc");
define("_AM_ELE_CATEGORY_LAYOUT","Layout");

define("_AM_ELE_CATEGORY_LISTS","Lists");
define("_AM_ELE_CATEGORY_TEXTBOX","Text Box");
define("_AM_ELE_CATEGORY_REGULAR","Regular");
define("_AM_ELE_CATEGORY_TEXTBOX_NUMBER","Numbers Only");
define("_AM_ELE_CATEGORY_TEXTBOX_PHONE","Phone Number");
define("_AM_ELE_CATEGORY_TEXTBOX_EMAIL","Email Address");
define("_AM_ELE_CATEGORY_TEXTAREA","Multi-line Text Box");
define("_AM_ELE_ONEOPTION","(user selects one option)");
define("_AM_ELE_ONEORMOREOPTIONS","(user can select one or more options)");
define("_AM_ELE_CATEGORY_DROPDOWNLISTS","Dropdown List");
define("_AM_ELE_CATEGORY_REGULAR_OPTIONS","Regular (you define the options)");
define("_AM_ELE_CATEGORY_LINKED","Options are Linked to Another Form");
define("_AM_ELE_CATEGORY_USERS","Options are Names of Users");
define("_AM_ELE_CATEGORY_PROVINCE","Options are Canadian Provinces");
define("_AM_ELE_CATEGORY_RADIOBUTTONS","Radio Buttons");
define("_AM_ELE_CATEGORY_RADIOBUTTONS_YN","Options are Yes/No");
define("_AM_ELE_CATEGORY_CHECKBOXES","Check Boxes");
define("_AM_ELE_CATEGORY_LISTBOXES","Listbox");
define("_AM_ELE_CATEGORY_AUTOCOMPLETE","Autocomplete List");
define("_AM_ELE_CATEGORY_DATE","Date Selector");
define("_AM_ELE_CATEGORY_TIME","Time Selector");
define("_AM_ELE_CATEGORY_FILEUPLOAD","File Upload Box");
define("_AM_ELE_CATEGORY_COLORPICK","Color Picker");
define("_AM_ELE_CATEGORY_DURATION","Duration");
define("_AM_ELE_CATEGORY_SLIDER","Range Slider");
define("_AM_ELE_CATEGORY_DISPLAY","Text for display");
define("_AM_ELE_MODIF","Separate text on left and right sides");
define("_AM_ELE_MODIF_ONE","Single text spanning the form");
define("_AM_ELE_CATEGORY_DERIVED","Derived value");
define("_AM_ELE_CATEGORY_EMBED","Embed a form");
define("_AM_ELE_CATEGORY_EMBED_FULLFORM","Show the full form");
define("_AM_ELE_CATEGORY_EMBED_ROW","Show rows of elements");
define("_AM_ELE_CATEGORY_EMBED_LISTING","Show rows of values");
define("_AM_ELE_CATEGORY_GOOGLE","Google Widgets");
define("_AM_ELE_CATEGORY_GOOGLE_REQUIREMENTS","(Requires a Google API key, etc)");
define("_AM_ELE_CATEGORY_GOOGLE_ADDRESS","Google Address Selector");
define("_AM_ELE_CATEGORY_GOOGLE_FILEPICKER","Google File Picker");
define("_AM_ELE_CATEGORY_TABLE","Group elements into a table");

/*mod Language for form*/
define("_AM_FORM_CREATE"," Create a new form");
define("_AM_FORM_CREATE_EXPLAIN","To assign a form to an application, look on the Settings tab when configuring the form.");
define("_AM_FORM_SCREEN","Screen: ");
define("_AM_FORM_SCREEN_TEXT","Text");
define("_AM_FORM_SCREEN_PAGES","Pages");
define("_AM_FORM_SCREEN_ENTRIES_DISPLAY","Entries");
define("_AM_FORM_SCREEN_HEADINGS_INTERFACE","Interface");
define("_AM_FORM_SCREEN_ACTION_BUTTONS","Buttons");
define("_AM_FORM_SCREEN_CUSTOM_BUTTONS","Custom buttons");
define("_AM_FORM_SCREEN_TEMPLATES","Templates");
define("_AM_MAP_ELEMENTS_LEGEND","Map Elements");
define("_AM_MAP_LAT_ELEMENT_LABEL","Latitude Element");
define("_AM_MAP_LAT_ELEMENT_DESC","The form element whose value contains the latitude coordinate for each entry.");
define("_AM_MAP_LNG_ELEMENT_LABEL","Longitude Element");
define("_AM_MAP_LNG_ELEMENT_DESC","The form element whose value contains the longitude coordinate for each entry.");
define("_AM_MAP_LABEL_ELEMENT_LABEL","Label Element");
define("_AM_MAP_LABEL_ELEMENT_DESC","The form element whose value is used as the heading in the map popup for each entry.");
define("_AM_MAP_DESC_ELEMENT_LABEL","Description Element (optional)");
define("_AM_MAP_DESC_ELEMENT_DESC","An optional element whose value appears as a paragraph below the label in the popup.");
define("_AM_MAP_SELECT_DEFAULT","-- select --");
define("_AM_MAP_NONE_DEFAULT","-- none --");
define("_AM_MAP_FILTERS_LEGEND","Filters");
define("_AM_MAP_FILTERS_INTRO","Specify which elements users can filter by above the map. The search term column pre-fills the filter with a default value.");
define("_AM_MAP_ADD_FILTER_COLUMN","Add Filter Column");
define("_AM_MAP_COLUMN_HEADING","Column");
define("_AM_MAP_DEFAULT_SEARCH_TERM_HEADING","Default Search Term");
define("_AM_MAP_FILTER_TYPE_HEADING","Filter Type");
define("_AM_MAP_FUNDAMENTAL_FILTERS_HEADING","Fundamental Filters");
define("_AM_MAP_FUNDAMENTAL_FILTERS_DESC","These filters are always applied and are never shown to end users. New entries created through this screen will have values set based on any 'Match all' filters using the equals operator.");
define("_AM_MAP_ENTRY_SCREEN_LEGEND","Entry Screen");
define("_AM_MAP_VIEW_ENTRY_SCREEN_LABEL","View Entry Screen");
define("_AM_MAP_VIEW_ENTRY_SCREEN_DESC","When a user clicks &quot;View Entry&quot; in a popup, this screen is used to display the entry. Leave blank to hide the View Entry link.");
define("_AM_MAP_SHOW_VIEW_ENTRY_LINK_LABEL","Show 'View Entry' link in popups");
define("_AM_MAP_SHOW_VIEW_ENTRY_LINK_DESC","When checked, a 'View Entry' link is displayed in the map popup for each entry. Requires a View Entry Screen to be configured above.");
define("_AM_MAP_FILTER_BUTTON_LEGEND","Filter Button");
define("_AM_MAP_FILTER_BUTTON_TEXT","Filter button text");
define("_AM_MAP_FILTER_BUTTON_TEXT_DESC","Label for the filter submit button. Leave blank to hide the button.");
define("_AM_MAP_FILTER_BUTTON_DEFAULT","Filter");
define("_AM_MAP_TILES_LEGEND","Map Tiles");
define("_AM_MAP_TILESET_LABEL","Tile Layer");
define("_AM_MAP_TILESET_OSM","OpenStreetMap (roads)");
define("_AM_MAP_TILESET_TOPO","OpenTopoMap (terrain)");
define("_AM_MAP_TILESET_ESRI","Esri World Imagery (satellite)");
define("_AM_MAP_TILESET_CUSTOM","Custom...");
define("_AM_MAP_TILESET_URL_LABEL","Tile URL template");
define("_AM_MAP_TILESET_URL_DESC","Leaflet URL template, e.g. https://tiles.example.com/{z}/{x}/{y}.png?key={key}. Use {key} where your API key should appear.");
define("_AM_MAP_TILESET_KEY_LABEL","API key / access token");
define("_AM_MAP_TILESET_KEY_DESC","Leave blank if no key is required. Will be substituted for {key} in the URL above.");
define("_AM_MAP_TILESET_ATTRIBUTION_LABEL","Attribution");
define("_AM_MAP_TILESET_ATTRIBUTION_DESC","Attribution HTML shown on the map (required by most providers).");
define("_AM_MAP_TEMPLATES_THEME_LABEL","Showing templates for use with this theme:");
define("_AM_MAP_TEMPLATES_TOP_LEGEND","Top Template");
define("_AM_MAP_TEMPLATES_MAP_LEGEND","Map Template");
define("_AM_MAP_TEMPLATES_BOTTOM_LEGEND","Bottom Template");
// Why a screen could not be saved, for any kind of screen. Returned by the MCP tools, and shown in the admin
define("_AM_SCREEN_ERROR_FORM_NOT_LOADED","Could not load form %s, which this screen belongs to.");
define("_AM_SCREEN_ERROR_FORM_LOCKED","The form is locked, so its screens cannot be changed.");
define("_AM_SCREEN_ERROR_PERMISSION","Permission denied: you don't have permission to change this form's screens.");
define("_AM_SCREEN_ERROR_DATABASE","The database refused the change: %s"); // %s is the database's own message
define("_AM_SCREEN_ERROR_COLUMN_NO_ELEMENT","Every column must name an element."); // a list screen's column, or a map screen's search filter
define("_AM_SCREEN_ERROR_SEARCH_TYPE","'%1\$s' is not a valid search_type. Use one of: %2\$s."); // keep search_type as it is, it is the setting's name in the MCP tools
define("_AM_SCREEN_ERROR_SEARCH_VALUE","A column's default_search_value must be text, but %s was given."); // keep default_search_value as it is. %s is a kind of value, such as array
define("_AM_SCREEN_ERROR_NOT_SAVED","The screen could not be saved: %s"); // %s is one of these messages, in the admin's alert
// Why a form screen could not be saved. Returned by the MCP tools, and shown in the admin
define("_AM_FORM_SCREEN_ERROR_NOT_FORM","Screen %s is not a form screen, so it cannot be saved as one.");
define("_AM_FORM_SCREEN_ERROR_NO_FORM","A form screen can only be made for a form that exists.");
// Why a list screen could not be saved. Returned by the MCP tools
define("_AM_LIST_SCREEN_ERROR_NOT_LIST","Screen %s is not a list screen, so it cannot be saved as one.");
define("_AM_LIST_SCREEN_ERROR_SORT","'%s' is not a valid sort_direction. Use ASC, DESC or off."); // keep sort_direction, ASC, DESC and off as they are
define("_AM_LIST_SCREEN_ERROR_NO_FORM","A list screen can only be made for a form that exists.");
// Why a map screen could not be saved. Shown in the admin when Map Options are saved, and returned by the MCP tools
define("_AM_MAP_SCREEN_ERROR_NOT_MAP","Screen %s is not a map screen, so it cannot be saved as one.");
define("_AM_MAP_SCREEN_ERROR_NO_FORM","A map screen can only be made for a form that exists.");
define("_AM_MAP_SCREEN_ERROR_FILTER_NO_ELEMENT","Every search filter must name an element.");
define("_AM_MAP_SCREEN_ERROR_ELEMENT_NOT_FOUND","Element '%1\$s', given for '%2\$s', could not be found."); // %2$s is the setting, such as Latitude Element
define("_AM_MAP_SCREEN_ERROR_ELEMENT_OTHER_FORM","Element '%1\$s', given for '%2\$s', is not in this screen's form. A map screen can only use the elements of its own form.");
define("_AM_MAP_SCREEN_ERROR_FILTER_ELEMENT_NOT_FOUND","Element '%s', given for a search filter, could not be found.");
define("_AM_MAP_SCREEN_ERROR_FILTER_ELEMENT_OTHER_FORM","Element '%s', given for a search filter, is not in this screen's form. A map screen can only use the elements of its own form.");
define("_AM_MAP_SCREEN_ERROR_TILESET","'%1\$s' is not a valid tile set. Use one of: %2\$s.");
define("_AM_MAP_SCREEN_ERROR_TILE_URL","'%s' is not a tile address a map can use. It must start with https:// or http://, and contain {z}, {x} and {y} (or {-y}) where the zoom level and tile position go, for example https://tiles.example.com/{z}/{x}/{y}.png"); // keep {z}, {x}, {y} and {-y} as they are
define("_AM_MAP_SCREEN_ERROR_EDITDESTINATION","'%s' is not a valid place for entries to open. Use drawer or screen."); // keep drawer and screen as they are
define("_AM_MAP_SCREEN_ERROR_PLOT_BY","'%s' is not a valid way to show entries on a map. Use points or shapes."); // keep points and shapes as they are
define("_AM_MAP_SCREEN_ERROR_NOT_SHAPE_ELEMENT","Element '%s' is not a Map Shape element, so it cannot hold the areas on a map. Use a Map Shape element of this screen's form.");
define("_AM_MAP_OPTIONS_TAB","Map Options");
define("_AM_MAP_EDITDESTINATION_LABEL","Where should entries open?");
define("_AM_MAP_EDITDESTINATION_DESC","This is where the View Entry link in each popup opens the entry, and where the Add button opens a new one.");
define("_AM_MAP_ADD_BUTTON_LEGEND","Adding Entries");
define("_AM_MAP_ADD_BUTTON_TEXT","Add button text");
define("_AM_MAP_ADD_BUTTON_TEXT_DESC","The text on the button that adds an entry. People click the button, then click the map where the new entry goes, or the corners of its area, and the form opens with that point or area filled in. Leave blank for no button. The button only appears for people who can add entries to this form.");
define("_AM_MAP_ADD_BUTTON_DEFAULT","Add to the map");
define("_AM_MAP_PLOT_BY_LABEL","Show entries as");
define("_AM_MAP_PLOT_BY_POINTS","Points, placed by a latitude and a longitude element");
define("_AM_MAP_PLOT_BY_SHAPES","Areas, drawn by a Map Shape element");
define("_AM_MAP_SHAPE_ELEMENT_LABEL","Map Shape Element");
define("_AM_MAP_SHAPE_ELEMENT_DESC","The element that holds the area of each entry. Only this form's Map Shape elements are listed. If the form has none, you can add one here, and it's added when you save, with the caption Area.");
define("_AM_MAP_SHAPE_ADD_NEW_OPTION","Add a new Map Shape element to the form");
define("_AM_MAP_SHAPE_ADD_CAPTION_DEFAULT","Area"); // the caption of the Map Shape element that option adds
define("_AM_MAP_SHAPE_ADD_FAILED","Error: could not add the Map Shape element: %s");
define("_AM_ELE_MAPSHAPE_HEIGHT","Height of the map, in pixels");
define("_AM_ELE_MAPSHAPE_START","Where the map starts, for an entry with no area yet");
define("_AM_ELE_MAPSHAPE_START_DESC","The latitude and longitude of the middle of the map, in decimal degrees, and how close it starts, from 1 for the whole world to 19 for a single building. Leave them blank to start with the whole world.");
define("_AM_ELE_MAPSHAPE_LAT","Latitude");
define("_AM_ELE_MAPSHAPE_LNG","Longitude");
define("_AM_ELE_MAPSHAPE_ZOOM","Zoom");
define("_AM_ELE_MAPSHAPE_ERROR_NO_TILE_URL","A 'custom' tileset needs customTileUrl, the address of the tile service."); // keep custom and customTileUrl as they are
define("_AM_ELE_MAPSHAPEAREA_SHAPE_ELEMENT","Map Shape element it measures");
define("_AM_ELE_MAPSHAPEAREA_SHAPE_ELEMENT_DESC","The size of this element's area is worked out whenever an entry is saved.");
define("_AM_ELE_MAPSHAPEAREA_NO_SHAPE_ELEMENTS","This form has no Map Shape elements");
define("_AM_ELE_MAPSHAPEAREA_NEEDS_SHAPE","Error: the size of an area needs a Map Shape element on the same form to measure.");
define("_AM_ELE_MAPSHAPEAREA_UNIT","Unit");
define("_AM_ELE_MAPSHAPEAREA_UNIT_HECTARES","Hectares");
define("_AM_ELE_MAPSHAPEAREA_UNIT_ACRES","Acres");
define("_AM_ELE_MAPSHAPEAREA_UNIT_SQUARE_KILOMETRES","Square kilometres");
define("_AM_ELE_MAPSHAPEAREA_UNIT_SQUARE_MILES","Square miles");
define("_AM_ELE_MAPSHAPEAREA_UNIT_SQUARE_METRES","Square metres");
define("_AM_ELE_MAPSHAPEAREA_DECIMALS","Decimal places");
define("_AM_ELE_MAPSHAPEAREA_UPDATE_LEGEND","The sizes of the entries' areas");
define("_AM_ELE_MAPSHAPEAREA_UPDATE","Update the sizes");
define("_AM_ELE_MAPSHAPEAREA_UPDATING","Updating the sizes...");
define("_AM_ELE_MAPSHAPEAREA_UPDATED","The sizes are up to date.");
define("_AM_ELE_MAPSHAPEAREA_UPDATE_DESC","Each entry's size is worked out when the entry is saved. After you change the unit or the decimal places, or add this element to a form that already has areas, click Update the sizes to work them all out again. On a form with many entries this can take a while.");
define("_AM_SETTINGS_FORM_TITLE_QUESTION","What is the name of the form?");
define("_AM_SETTINGS_FORM_TITLE","Form title: ");
define("_AM_SETTINGS_FORM_SINGULAR","Singular: ");
define("_AM_SETTINGS_FORM_PLURAL","Plural: ");
define("_AM_SETTINGS_FORM_TITLE_EXPLAIN","The official title of the form, ie: Museum Exhibits");
define("_AM_SETTINGS_FORM_SINGULAR_EXPLAIN","How you refer to a single entry in the form, ie: Exhibit");
define("_AM_SETTINGS_FORM_PLURAL_EXPLAIN","How you refer to multiple entries in the form, ie: Exhibits");
define("_AM_SETTINGS_MENU_ENTRY","Menu entry: ");
define("_AM_SETTINGS_MENU_LEAVE","Leave the 'menu entry' blank to remove this form from the default menu block");
define("_AM_SETTINGS_FORM_HANDLE","Form handle");
define("_AM_EOG_Repair","Repair entry ownership table");
define("_AM_SETTINGS_FORM_HANDLE_EXPLAIN","Optional. The name will you use to refer to this form in programming code and in the database.");
define("_AM_SETTINGS_FORM_DATABASE","Which database table should this 'form' point to?");
define("_AM_SETTINGS_FORM_DATABASE_EXPLAIN","Type the name of the table, such as groups. You don't need to include the prefix, but you can.");
define("_AM_SETTINGS_FORM_DATABASE_NOT_FOUND","There's no table called %s in the database, or it has no columns. Check the name and try again."); // shown in an alert, %s is the table name with the prefix
define("_AM_SETTINGS_FORM_DATABASE_ELEMENTS_FAILED","The form was made, but some of the elements for the table's columns could not be created.");
define("_AM_SETTINGS_FORM_ENTRIES_ALLOWED","How many entries are allowed in this form?");
define("_AM_SETTINGS_FORM_ENTRIES_ALLOWED_PERGROUP_DESC","You can set different entry rules for different groups. The Registered Users setting is the default for all users. Settings for specific groups override the default. When a user belongs to multiple groups with overrides, the least restrictive setting applies.");
define("_AM_SETTINGS_FORM_ENTRIES_ONEPERGROUP","One entry per <b>group</b>");
define("_AM_SETTINGS_FORM_ENTRIES_ONEPERUSER","One entry per <b>user</b>");
define("_AM_SETTINGS_FORM_ENTRIES_MORETHANONE","<b>More than one entry</b> per user");
define("_AM_SETTINGS_FORM_SHOWING_LIST_TITLE","Default Columns");
define("_AM_SETTINGS_FORM_SHOWING_LIST","If a List Screen has no columns specified and no active Saved View, which columns should be displayed by default?");
define("_AM_SETTINGS_FORM_APP_PART","Which applications is this form part of?");
define("_AM_SETTINGS_FORM_APPNEW","Create a new application for this form to be part of?");
define("_AM_SETTINGS_FORM_DEFAULT_GROUP_PERM","Which groups of users should have permission to alter this form's settings?");
define("_AM_SETTINGS_FORM_PI1","Which element in");
define("_AM_SETTINGS_FORM_PI2","is the principal identifier?");
define("_AM_SETTINGS_FORM_PI_NONE","No principal identifer");
define("_AM_SETTINGS_FORM_PI_NEW","Create a textbox in the form to use as the principal identifier?");
define("_AM_SETTINGS_FORM_PI_NEW_YES","Yes. Use the caption: ");
define("_AM_SETTINGS_FORM_PI_DESC","The principal identifer is the thing that you use to tell the entries apart, usually a name or id number, etc.");
define("_AM_SETTINGS_FORM_TYPE","What does each entry in this form represent?");
define("_AM_SETTINGS_FORM_TYPE_DATA","Data records");
define("_AM_SETTINGS_FORM_TYPE_DATA_DESC","entries are people, places, things, events, or any other kind of information your organization tracks");
define("_AM_SETTINGS_FORM_TYPE_USERS","People with accounts");
define("_AM_SETTINGS_FORM_TYPE_USERS_DESC","each entry corresponds to a person who can log in to the system; saving an entry creates or updates their account, password, and profile");
define("_AM_SETTINGS_FORM_TYPE_GROUPS","Groups of people");
define("_AM_SETTINGS_FORM_TYPE_GROUPS_DESC","each entry defines a group, such as a team or department, whose members share the same level of access to forms and data");
define("_AM_SETTINGS_FORM_TYPE_USERS_SETTINGS","User Account Settings");
define("_AM_SETTINGS_FORM_TYPE_GROUPS_SETTINGS","User Categories for each entry in this form");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS","This form represents users");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_EXPLAIN","For each entry in this form, a user account will be created in Formulize.");
	define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_USER_IS_OWNER","Should each entry be owned by the user it represents?");
	define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_USER_IS_OWNER_EXPLAIN","For example, if you have a Referral form that contains names, email addresses, phone numbers, etc, you might want the users arising from each entry to be the owners of their data, so they can edit it, etc.");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_CONDITIONS_TITLE","Conditions for Creating User Accounts (optional)");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_CREATION_SCOPE","Create a user account for:");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_CREATION_ALL","All entries");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_CREATION_CONDITIONAL","Only entries matching conditions...");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_CONDITIONS_DESC","By default, every entry in the form can have a user account associated with it. Optionally, set conditions here to restrict which entries can be associated with user accounts. For example, if you have a Referrals form, and the form has a dropdown list with the options \"Pending,\" \"Approved,\" and \"Rejected,\" you could set a condition here so that only entries with the \"Approved\" status can have user accounts created for them.");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TITLE","Group Memberships");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_DESC","User accounts created from entries in this form will always be assigned to these groups:");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_ELEMENT_DESC","Users in the %s form will always be members of certain groups: %s");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_ELEMENT_DESC_SHOW","show details");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_ELEMENT_DESC_HIDE","hide details");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_ELEMENT_DESC_CONDITIONAL",' if %s');
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_ELEMENT_DESC_CONDITION_ITEM",'<i>%s</i> %s <i>%s</i>');
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_ELEMENT_DESC_BASED_ON_IN_FORM",'based on the <i>%s</i> selected in <i>%s</i> (in the <i>%s form</i>)');
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_ELEMENT_DESC_BASED_ON",'based on the <i>%s</i> selected in <i>%s</i>');
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_ELEMENT_DESC_ONLY_IF",'Only if %s');
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_DESC","Which element(s) determine the %s that users will be assigned to?");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_DESC_FALLBACK","Warning: there are no associations between this form and the %s form, so users cannot be automatically assigned to these groups.");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_ELEMENT_IN_FORM","%s (in %s form)");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_FORM_LABEL","The %s form");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_TEMPLATE_VALIDATION","Each template group must have at least one element selected.");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_REMOVE","remove group");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_CONDITIONS_SHOW","show");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_CONDITIONS_CONDITIONS","conditions");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_CONDITIONS_CONDITION","condition");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_CONDITIONS_HIDE","hide conditions");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DEFAULT_GROUPS_CONDITIONS_DESC","Optionally, set conditions to control when a user is assigned to this group. If no conditions are set, users are always assigned to this group.");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DISABLE_WARNING","Warning: this form has entries that are already linked to user accounts. Disabling 'People with accounts' will remove the user account fields from this form. The user ID values will be preserved in the database, so if you re-enable this feature later the existing links will be restored. Are you sure you want to continue?");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_GROUPS","This form represents groups");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_GROUPS_EXPLAIN","For each entry in this form, a group will be created in Formulize.");
define("_AM_SETTINGS_FORM_GROUP_CATEGORIES_TITLE","User Categories for each entry in this form");
define("_AM_SETTINGS_FORM_GROUP_CATEGORIES_ALL_USERS","All Users");
define("_AM_SETTINGS_FORM_GROUP_CATEGORIES_ADD","Add Category");
define("_AM_SETTINGS_FORM_GROUP_CATEGORIES_PLACEHOLDER","Category name");
define("_AM_SETTINGS_FORM_GROUP_CATEGORIES_REMOVE","Remove this category");
define("_AM_SETTINGS_FORM_GROUP_CATEGORIES_NOTE","Example: you could create categories like \"Managers\" and \"Staff,\" in addition to the basic \"All Users\" category. If the form is for projects, and you create an entry called \"Annual Budget,\" you would automatically have groups for each category. ie: <ul style='margin-top: 1em;'><li style='list-style: disc; padding: 0;'>Annual Budget - All Users</li><li style='list-style: disc; padding: 0;'>Annual Budget - Managers</li><li style='list-style: disc; padding: 0;'>Annual Budget - Staff</li></ul>");
define("_AM_SETTINGS_FORM_USER_MAPPING_TITLE","Associate Existing Entries with Existing Users");
define("_AM_SETTINGS_FORM_USER_MAPPING_EXPLAIN","To associate existing entries with existing users, one of the elements in this form needs to contain the usernames, email addresses, or user ID numbers of existing users.");
define("_AM_SETTINGS_FORM_USER_MAPPING_ELEMENT_LABEL","This element:");
define("_AM_SETTINGS_FORM_USER_MAPPING_ELEMENT_SELECT","-- Select an element --");
define("_AM_SETTINGS_FORM_USER_MAPPING_CONTAINS_LABEL","Contains:");
define("_AM_SETTINGS_FORM_USER_MAPPING_TYPE_USERNAME","Usernames");
define("_AM_SETTINGS_FORM_USER_MAPPING_TYPE_EMAIL","Email addresses");
define("_AM_SETTINGS_FORM_USER_MAPPING_TYPE_UID","User IDs");
define("_AM_SETTINGS_FORM_CREATE_ENTRIES_TITLE","Create New Entries for Existing Users");
define("_AM_SETTINGS_FORM_CREATE_ENTRIES_INCLUDE_GROUPS","Create entries for users who are members of all of these groups:");
define("_AM_SETTINGS_FORM_CREATE_ENTRIES_EXCLUDE_GROUPS","Exclude users who are members of any of these groups (optional):");
define("_AM_SETTINGS_FORM_CREATE_ENTRIES_PROXY_LABEL","Record new entries as created by:");
define("_AM_SETTINGS_FORM_CREATE_ENTRIES_PROXY_ME","Me");
define("_AM_SETTINGS_FORM_CREATE_ENTRIES_PROXY_SELF","The users themselves");
define("_AM_SETTINGS_FORM_CREATE_ENTRIES_PROXY_SPECIFIC","A specific user");
define("_AM_SETTINGS_FORM_NOTES","Notes");
define("_AM_SETTINGS_FORM_NOTES_DESC","Private notes for you and other webmasters. Not shown to users, and not given to AI assistants.");
// "How this form works" - the answers to these questions are given to AI assistants through the MCP get_form_details tool
define("_AM_SETTINGS_FORM_AI_TITLE","How this form works &mdash; details for AI");
define("_AM_SETTINGS_FORM_AI_DESC","These three questions describe what the form <i>means</i>, which is not always obvious from the elements alone. The answers you write are given to AI assistants working with this form, so that they can better understand how to work with the form and its entries. They are also a useful record for whoever else maintains this system.");
define("_AM_SETTINGS_FORM_AI_EXAMPLE_INTRO","An example, for a Workshop Booking form:");
define("_AM_SETTINGS_FORM_AI_ENTRY_DESCRIPTION","What does one entry in this form represent?");
define("_AM_SETTINGS_FORM_AI_ENTRY_DESCRIPTION_EXAMPLE","\"One booking, by one person, for one workshop on a given date (the workshops are entries in the Workshops form).\"");
define("_AM_SETTINGS_FORM_AI_USAGE_NOTES","Who uses this form, when, and for what purpose?");
define("_AM_SETTINGS_FORM_AI_USAGE_NOTES_EXAMPLE","\"Public users visit the form and select a workshop to book. Managers look at the bookings to make decisions about workshop scheduling and room assignments.\"");
define("_AM_SETTINGS_FORM_AI_DATA_CONVENTIONS","What rules or expectations apply to the data, that the form itself might not show?");
define("_AM_SETTINGS_FORM_AI_DATA_CONVENTIONS_EXAMPLE","\"There are a limited number of spaces in a workshop, and new bookings trigger an update of the 'available spaces' value for the selected workshop in the Workshops form. Once a workshop has no available spaces it does not show up in the bookings form anymore.\"");
define("_AM_SETTINGS_NEW_CONNECTION_COMMON", "A new element, common value with<br>%s");
define("_AM_SETTINGS_NEW_CONNECTION_COMMON_PARALLEL", "A new element, same settings as<br>%s");
define("_AM_SETTINGS_NEW_CONNECTION_REGULAR", "A new element, linked to<br>%s");
define("_AM_SETTINGS_SELECT_CONNECTION_ELEMENTS", "Which elements connect these forms?");
define("_AM_SETTINGS_SELECT_CONNECTION_ELEMENTS_DESC", "Select the elements in the two forms that have corresponding values. For example, an Activity Log and a Municipalities List might be connected by a dropdown list in the Activity Log, in which users can choose the name of the Municipality where the Activity happened. Or a Teacher Profile and a Class List might both have a Teacher Name element.");
define("CREATE_CONNECTION_PI_LABEL", " &mdash; (PI)");
define("CREATE_CONNECTION_COMMON_VALUE_TEXTBOX", "New element: create a textbox");
define("CREATE_CONNECTION_COMMON_VALUE_PARALLEL", "New element: copy element from other form");
define("CREATE_CONNECTION_LINKED_DROPDOWN", "New element: link a dropdown list");
define("CREATE_CONNECTION_LINKED_AUTOCOMPLETE", "New element: link an autocomplete box");
define("CREATE_CONNECTION_LINKED_MULTI_AUTOCOMPLETE", "New element: link a multi-autocomplete box");
define("CREATE_CONNECTION_LINKED_CHECKBOXES", "New element: link checkboxes");
define("_AM_SETTINGS_SELECT_CONNECTION_OPTION", "Option");

define("_AM_CAL_SCREEN_TEMPLATES","Templates");
define("_AM_CAL_SCREEN_DATA","Datasets");

/*mod Language for permissions*/
define("_AM_PERMISSIONS_CHOOSE_GROUPS","Which groups do you want to set permissions for?");
define("_AM_PERMISSIONS_SHOW_PERMS_FOR_GROUPS", "Show permissions for these groups");
define("_AM_PERMISSIONS_LIST_GROUPS","List groups alphabetically or in creation order?");
define("_AM_PERMISSIONS_LIST_ALPHA","Alphabetical");
define("_AM_PERMISSIONS_LIST_CREATION","Creation order");
define("_AM_PERMISSIONS_LIST_ONCE","Select a list of groups at once");
define("_AM_PERMISSIONS_LIST_SAVE","Save these groups as a list");
define("_AM_PERMISSIONS_LIST_REMOVE","Remove the selected list");
define("_AM_PERMISSIONS_SAME_CHECKBOX","Set the same checkboxes for all groups?");
define("_AM_PERMISSIONS_SAME_CHECKBOX_YES","Yes, when I check a box for one group, check it for all groups");
define("_AM_PERMISSIONS_SAME_CHECKBOX_NO","No, I will set each group individually");
define("_AM_PERMISSIONS_SAME_CHECKBOX_EXPLAIN","You can change this setting at any time while you are adjusting the checkboxes.  Set it to <b>Yes</b>, to quickly set some checkboxes the same for all groups.  Change it to <b>No</b> when you need to set specific checkboxes for only certain groups.");
define("_AM_PERMISSIONS_SELECT_GROUP","Select some groups to see their permissions");
define("_AM_PERMISSIONS_DEFINE_ACCESS","Access:");
define("_AM_PERMISSIONS_DEFINE_BASIC","Operations:");
define("_AM_PERMISSIONS_DEFINE_VIEWFORM","View the form and entries");
define("_AM_PERMISSIONS_DEFINE_VIEWFORM_EXPLAIN","Gives group members access to this form, and makes this group one of <b>their groups</b> for updating, deleting, and viewing entries.");
define("_AM_PERMISSIONS_GROUPSCOPE_USE_DEFAULT","[Use default]");
define("_AM_PERMISSIONS_DEFINE_CREATEOWNENTRIES","Create their own entries");
define("_AM_PERMISSIONS_DEFINE_UPDATE_ENTRIES_HEADER","Update entries belonging to:");
define("_AM_PERMISSIONS_DEFINE_UPDATEOWNENTRIES","Update entries <i>made by themselves</i>");
define("_AM_PERMISSIONS_DEFINE_UPDATE_GROUP_ENTRIES","Update entries <i>made by their group(s)</i>");
define("_AM_PERMISSIONS_DEFINE_UPDATEOTHERENTRIES","Update entries <i>made by anyone</i>");
define("_AM_PERMISSIONS_DEFINE_DELETE_ENTRIES_HEADER","Delete entries belonging to:");
define("_AM_PERMISSIONS_DEFINE_DELETEOWNENTRIES","Delete entries <i>made by themselves</i>");
define("_AM_PERMISSIONS_DEFINE_DELETE_GROUP_ENTRIES","Delete entries <i>made by their group(s)</i>");
define("_AM_PERMISSIONS_DEFINE_DELETEOTHERENTRIES","Delete entries <i>made by anyone</i>");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY","Visibility:");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_HEADER","View entries belonging to:");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_PRIVATE","View elements in the form that are marked as 'private'");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_THEIROWN","View entries <i>made by themselves</i> <span style=\"font-size:.85em\"><em>(always on)</em></span>");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWALL","View entries <i>made by anyone</i>");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWOTHERGROUPONLY","View entries <i>made by their group(s)</i>:");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWOTHERGROUPISAMEMEBER","all the user's groups that can view the form");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_DISABLED","disabled");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_CONDITIONS","Restrict visibility to entries that meet these conditions:");
define("_AM_PERMISSIONS_DEFINE_VIEW_CONDITIONS","Saved Views:");
define("_AM_PERMISSIONS_DEFINE_VIEW_THEIROWN","Create, update, delete their own 'saved views' (always on)");
define("_AM_PERMISSIONS_DEFINE_VIEW_INTHEIR","Publish 'saved views' for other users <i>in their group(s)</i>");
define("_AM_PERMISSIONS_DEFINE_VIEW_FOROTHER","Publish 'saved views' for other users <i>in any group</i>");
define("_AM_PERMISSIONS_DEFINE_VIEW_UPDATE","Update 'saved views' that other people have published");
define("_AM_PERMISSIONS_DEFINE_VIEW_DELETE","Delete 'saved views' that other people have published");
define("_AM_PERMISSIONS_ADVANCED","Advanced:");
define("_AM_PERMISSIONS_ADVANCED_IMPORT","Import data from a spreadsheet");
define("_AM_PERMISSIONS_ADVANCED_NOTIFICATIONS","Create notifications that get sent to other users");
define("_AM_PERMISSIONS_ADVANCED_CREATEFOROTHER","Create entries on behalf of other users");
define("_AM_PERMISSIONS_ADVANCED_CHANGEOWNER","Change the owner/creator of an existing entry");
define("_AM_PERMISSIONS_ADVANCED_ALTER","Alter this form's configuration settings");
define("_AM_PERMISSIONS_ADVANCED_DELETEFORM","Delete this form");
define("_AM_PERMISSIONS_REVIEW_PERMISSIONS","Review permissions for a user");
define("_AM_PERMISSIONS_INHERIT_QUESTION","Inherit permissions from another form?");
define("_AM_PERMISSIONS_INHERIT_NO","No &mdash; manage permissions directly on this form");
define("_AM_PERMISSIONS_INHERIT_YES","Yes &mdash; copy permissions from another form to this one");
define("_AM_PERMISSIONS_PARENT_FORM","Parent Form");
define("_AM_PERMISSIONS_PARENT_FORM_EXPLAIN","This form will use the same permissions as the form you select here.");
define("_AM_PERMISSIONS_SELECT_A_FORM","-- Select a form --");
define("_AM_PERMISSIONS_VISIBILITY_FILTERS","Visibility filters");
define("_AM_PERMISSIONS_VISIBILITY_FILTERS_EXPLAIN","Configure which entries each group can see on this form. These filters are specific to this form and are not inherited from the parent form.");
define("_AM_PERMISSIONS_SHOW_FOR_USER","Show permissions for the user");
define("_AM_PERMISSIONS_INHERIT_CHILDREN","Forms that inherit permissions from this form");
define("_AM_PERMISSIONS_INHERIT_CHILDREN_EXPLAIN","Select the forms that should use the same permissions as this form. Shift-click to select a range.");
define("_AM_PERMISSIONS_USER_PERMS_FOR","User Permissions for");
define("_AM_PERMISSIONS_GROUPS_HEADING","Groups");
define("_AM_PERMISSIONS_MATCH_ALL","Match all of these:");
define("_AM_PERMISSIONS_MATCH_ONE_OR_MORE","Match one or more of these:");
define("_AM_PERMISSIONS_ADVANCED_IGNORELOCK","Save entries even when they are locked while being edited elsewhere (saving cancels existing locks)");
define("_AM_PERMISSIONS_GROUPLIST_NAME_PROMPT","Name of this group list");
define("_AM_PERMISSIONS_GROUPLIST_CONFIRM_PREFIX","Are you sure you want to delete the group list '");

/*mod Language for procedures*/
define("_AM_CALC_EXPLAIN","let you create a series of queries and logical steps, that get carried out on the data that users have submitted in the form.  You can use Procedures for advanced, multi-step calculations, or any other situation where a single query or single operation is not enough to get to the outcome you want.");
define("_AM_FORM_ON_BEFORE_SAVE_OTHER_VALUES", 'For radio buttons and checkboxes with an Other option, the element\'s variable holds the Other option, such as {OTHER|30}, and what was typed in its box is in $otherValues[\'handle_name\']. What was saved before is in $currentValues[\'otherValues\'][\'handle_name\']. Set $otherValues[\'handle_name\'] to change or clear the text that gets saved.');
define("_AM_FORM_ON_AFTER_SAVE_OTHER_VALUES", 'For radio buttons and checkboxes with an Other option, what was typed in its box is in $otherValues[\'handle_name\'], and what was saved before is in $currentValues[\'otherValues\'][\'handle_name\'].');
define("_AM_CALC_CLONE"," Clone");
define("_AM_CALC_DELETE"," Delete");
define("_AM_CALC_REMOVE"," Remove");
define("_AM_CALC_CONFIRM_DELETE","Are you sure you want to delete this procedure?  All settings for this procedure will be lost!");
define("_AM_CALC_PROCEDURE_NAME","Name of the Procedure");
define("_AM_CALC_PROCEDURE_DESCR","Description of the Procedure:");
define("_AM_CALC_PROCEDURE_SETTINGS","Settings for the Procedure: ");
define("_AM_CALC_PROCEDURE_FILTER_CLONE"," Clone this filter and grouping option");
define("_AM_CALC_PROCEDURE_FILTER_DELETE"," Delete this filter and grouping option");
define("_AM_CALC_CREATE_NEW", "Create a new Procedure");

/*mod Language for screens*/
define("_AM_SCREEN_EXPLAIN","<p><i>Screens</i> let you show users different versions of the form, and the entries people have made in the form.  One screen might be a list of entries, another might be a control panel for administrators to edit and delete entries, another might be a multi-page version of a form.  You can have as many different screens as you want, all based on the same underlying form.</p>
	<p>Each screen has its own URL, and can be included in any navigation structure you wish to use.  Screens can also be embedded in any PHP web page, anywhere on your web server, even inside other software like Wordpress or Drupal.  See the <i>Settings</i> page of each screen for details.</p>
	<p>When someone visits a Formulize form, but no specific screen has been requested in the URL, then the user will get either the default list of entries screen, or the default form screen.  Formulize will figure out what the user should see, based on the configuration and permission settings for the form.</p><br>");
define("_AM_SCREEN_CREATE"," Create a new Screen");
define("_AM_SCREEN_FORMSCREENS","Form Screens");
define("_AM_SCREEN_LISTSCREENS","List Screens");
define("_AM_SCREEN_TEMPLATESCREENS","Template Screens");
define("_AM_SCREEN_CALENDARSCREENS","Calendar Screens");
define("_AM_SCREEN_DELETESCREENS","Are you sure you want to delete this screen? All configuration settings for this screen will be lost!");
define("_AM_SCREEN_RELATIONWARNING", "Note: This screen uses a different relationship setting than one or more list screens.");

/*End mod Language for admin side, by François T*/

// Admin
define("_FORM_RENAME_TEXT", "Rename this form");
define("_FORM_EDIT_ELEMENTS_TEXT", "Edit this form's elements");
define("_FORM_EDIT_SETTINGS_TEXT", "Edit this form's settings");
define("_FORM_CLONE_TEXT", "Clone this form");
define("_FORM_CLONEDATA_TEXT", "Clone this form and its data");
define("_FORM_DELETE_TEXT", "Delete this form");
define("_FORM_LOCK_TEXT", "Lockdown this form");
define("_FORM_LOCK", "Prevent anyone from editing this form again");
define("_AM_CONFIRM_LOCK", "If you lockdown this form, then no one, not even you, will be able to make any changes to the form or its elements.  Are you sure you want to lockdown this form?");
define("_formulize_FORMLOCK", "This form has now been locked.  No further changes to this form will be possible.");
define("_formulize_FORMLOCK_FAILED", "There was an error and Formulize could not lock this form.");
define("_FORM_NUM_ENTRIES_ANON_HELP", "<b>About Anonymous Users:</b> Formulize determines entry ownership based on a user's id number, and all Anonymous Users are viewed as \"User Number 0\".  Therefore, \"One entry per user\" does not really work for anonymous users in most cases, since everyone who is not logged in will share the same entry, because they all share the same id number, 0.<br><br>Also, \"More than one entry per user\" will behave differently for Anonymous Users, since all the entries created by anyone who isn't logged in, will all belong to \"user 0\", so everyone who is not logged in, will be treated as the same person.<br><br>Formulize is designed primarily for use in a website with a strict set of usernames and groups of users, but there are ways around these issues, in some cases using the API.  Contact <a href=\"mailto:info@formulize.org\">info@formulize.org</a> for more information.");

define("_AM_FORCE_GROUPSCOPE_HELP", "If view_groupscope is selected, you can pick specific groups it should apply to.  If none are selected, then when a list of entries is shown to a user, groupscope will apply to the groups they are a member of, which also have view_form permission.");
define("_AM_FORCE_GROUPSCOPE_INTRO", "Use specific groups for groupscope?");

define("_AM_PER_GROUP_FILTER_INTRO", "Filter the entries this group can see in this form?");

define("_AM_SAVE","Save");
define("_AM_COPIED","%s - copied");
define("_AM_DBUPDATED","Database Updated Successfully!");
define("_AM_ELE_CREATE","Create form elements");
define("_AM_ELE_EDIT","Edit form element: %s");
define("_AM_REQ","Results of the form module : ");
define("_AM_SEPAR",'{SEPAR}');
define("_AM_ELE_FORM","Form elements");
define("_AM_PARA_FORM","Form parameters");

define("_AM_ELE_CAPTION","Caption");
define("_AM_ELE_CAPTION_DESC","<br /></b>{SEPAR} permit you to not display the element name");
define("_AM_ELE_DEFAULT","Default value");
define("_AM_ELE_LEFTRIGHT_TEXT","Contents of the right side");
define("_AM_ELE_TEXTFORDISPLAY_DESC","You can type plain text, HTML, or PHP.<br><br>In text and HTML, you can include the values from other elements in this form using {element_handle}, ie: by putting the element handle inside curly brackets. Basic HTML styling is supported for these tags: &lt;h1> through &lt;h4>, &lt;p>, &lt;ol>, &lt;ul>, &lt;li>, and &lt;blockquote>.<br><br>You can use PHP code instead of text or HTML by putting a PHP open tag at the top (ie: &lt;?php ) and including '&#36;value = &#36;something;' in the code. You can use getValue(\$entry, \$dataHandle) to access information saved in the active entry. You can use \$entry_id to get the entry id number of the active entry in the database.");
define("_AM_ELE_DESC","Descriptive text");
define("_AM_ELE_DESC_HELP","Whatever you type in this box will appear below the caption, just like this text does.");
define("_AM_ELE_COLHEAD","Column Heading (optional)");
define("_AM_ELE_COLHEAD_HELP","If you specify a column heading, then this text will be used instead of the caption, on the <b>List of Entries</b> screen.  This is useful if the caption is very long, or if you want the captions written from a user point of view, and the column headings written from a report-consumer point of view.");
define("_AM_ELE_HANDLE","Element handle (optional)");
define("_AM_ELE_HANDLE_HELP","You can specify a short name for this element.  The short name will be used by the database when storing information.  If you leave this blank, the element ID number will be used.");
define("_AM_ELE_DETAIL","Detail");
define("_AM_ELE_REQ","Required");
define("_AM_ELE_ORDER","Order");
define("_AM_ELE_DISPLAY","Display this element to these groups");
//define("_AM_ELE_DISPLAYLIST","Display this element to these groups, in the list of entries");
define("_AM_ELE_ELEMENTCONDITIONS","Only include this element in the form if the entry being edited meets these conditions:");
define("_AM_ELE_PRIVATE","Private");
define("_AM_ELE_HANDLE_HEADING","Element handle/ID");
define("_AM_ELE_TYPE_HEADING","Type");
define("_AM_ELE_DISPLAY_HEADING","Display");




define("_AM_ELE_TEXT","Text box");
define("_AM_ELE_TEXT_DESC","{NAME} will print full name;<br />{UNAME} will print user name;<br />{EMAIL} will print user email;<br />{ID} will cause the entry ID number of the entry to be inserted into the textbox, when the entry is first saved.<br />{SEQUENCE} will cause the values in the box to be a series of consecutive numbers.<br />PHP Code (ending with the line '&#36;default = &#36;something;') will be interpreted to generate the default value.");
define("_AM_ELE_TEXT_DESC2","<br />PHP Code is the only situation where more than one line of this box will be read.  In your PHP code, you can use \$form_id to get the ID number of the form, and \$entry_id to get the ID number of the particular entry that the user is editing.");
define("_AM_ELE_TAREA","Text area");
define("_AM_ELE_INSERTBREAK","HTML content for this line:");
define("_AM_ELE_IB_DESC","The caption will not display.  Only the text in this box will appear on screen, in a single row spanning both columns of the form.");
define("_AM_ELE_IB_CLASS","CSS class for the row:");
define("_AM_ELE_SELECT","Select box");
define("_AM_ELE_CHECK","Check boxes");
define("_AM_ELE_RADIO","Radio buttons");
define("_AM_ELE_RANKORDERLIST","Ranked list of options (ie: order from highest to lowest)");
define("_AM_ELE_YN","Simple yes/no radio buttons");
define("_AM_ELE_DATE","Date");
define("_AM_ELE_DATE_DEFAULT_DESC", "Leave blank for no default date. Use {TODAY} for the current date, or {TODAY+7} for one week in the future, {TODAY-14} for two weeks in the past, etc.");
define("_AM_ELE_DATE_DEFAULT_REFERENCE_DESC", "Use {element_handle} to start with the same date as another date element in this form. Whenever someone changes that date, this one changes to match, and replaces any date already chosen here. This date can still be changed on its own. Use {element_handle+7} for one week after that date, {element_handle-14} for two weeks before it, etc.");
define("_AM_ELE_DATE_LIMITS_DESC", "You can use a date: 2021-05-09, or a date relative to the current date: {TODAY+7}, or a reference to another date element in this form: {element_handle}, or a number of days after or before it: {element_handle+7}, {element_handle-14}. With a reference, the limit changes whenever that date does, and is checked again when the form is saved. If that element is blank, there is no limit.");
define("_AM_ELE_REQ_USELESS","Not usable for select box, check boxes nor radio buttons");
define("_AM_ELE_SEP","Break up line");
define("_AM_ELE_NOM_SEP","Break up name");
define("_AM_ELE_UPLOAD","Join a file");
define("_AM_ELE_CLR","with the color");
define("_AM_ELE_PLACEHOLDER_DESC","How do you want to use the default value?");
define("_AM_ELE_NO_PLACEHOLDER","Add it to the text box when the form loads, it will be saved as-is if the user leaves it alone");
define("_AM_ELE_PLACEHOLDER_OPTION","Show it as an example in the text box, but don't save it if the form is submitted");

// number options for textboxes
define("_AM_ELE_NUMBER_OPTS","How should numbers be formatted?");
define("_AM_ELE_NUMBER_OPTS_DESC","You can set these options to control how decimals are handled, and how numbers are formatted on screen.");
define("_AM_ELE_NUMBER_OPTS_DEC","Number of decimal places:");
define("_AM_ELE_NUMBER_OPTS_PREFIX","Display numbers with this prefix (ie: '$'):");
define("_AM_ELE_NUMBER_OPTS_DECSEP","Separate decimals with this character (ie: '.'):");
define("_AM_ELE_NUMBER_OPTS_SUFFIX","Display numbers with this suffix (ie: '%'):");
define("_AM_ELE_NUMBER_OPTS_SEP","Separate thousands with this character (ie: ','):");
define("_AM_ELE_DERIVED_NUMBER_OPTS","If this formula produces a number ...");

// require unique option for textboxes
define("_AM_ELE_REQUIREUNIQUE", "Users must enter a unique value into this box (no duplicates allowed)");
// trim input for textboxes
define("_AM_ELE_TRIMINPUT", "Remove extra spaces from within the user's text, and before and after");
// values are HTML, for textboxes
define("_AM_ELE_HOLDSHTML", "Values contain HTML formatting. Show it in lists and read-only views");
define("_AM_ELE_HOLDSHTML_DESC", "Use this for settings an administrator types, such as a status with its own colour, which other forms show. The formatting is filtered for safety, so scripts, buttons and form fields are removed, and values aren't shortened in lists. Lists in forms that link to this box show the formatting too, and dropdowns show the text without it. Turn this on only if the people who can type in this box should be able to format what others see.");

// added - start - August 227 2005 - jpc
define("_AM_ELE_TYPE","What should people type in this box?");
define("_AM_ELE_TYPE_DESC","Choose 'Numbers Only' to strip non-numeric characters from the box when an entry is saved.  This ensures mathematical operations can be performed on the contents of the box.");
define("_AM_ELE_TYPE_STRING","Anything");
define("_AM_ELE_TYPE_NUMBER","Numbers Only");
// added - end - August 22 2005 - jpc


define("_AM_ELE_SIZE","Size");
define("_AM_ELE_SIZE_DESC", "The maximum number of characters that the user can type in the box, including a decimal point and a negative sign (ie: -123.45 is 7 characters).");
define("_AM_ELE_MAX_LENGTH","Maximum length");
define("_AM_ELE_MAX_VALUE","Maximum value");
define("_AM_ELE_MIN_VALUE","Minimum value");
define("_AM_ELE_STEPSIZE","Slider step size");
define("_AM_ELE_SLIDER_ZERO_DESC","If you set no default value then the slider will start with no value selected. The user will have to interact with the slider to set a value; once set, it cannot go below the minimum value.");
define("_AM_ELE_ROWS","Rows");
define("_AM_ELE_COLS","Columns");
define("_AM_ELE_USERICHTEXT","Display this element using a Rich Text Editor");
define("_AM_ELE_RICHTEXT_DESC","This option provides a full editor interface in the textbox, with font sizes and bold, etc, instead of just a simple box. You can control which editor is used on <a href='../../system/admin.php?fct=preferences&op=show&confcat_id=1' target='_blank'>the General Settings page</a>");
define("_AM_ELE_TEXTAREA_LIMIT_QUESTION","Show a word or character counter below this box?");
define("_AM_ELE_TEXTAREA_LIMIT_NONE","No");
define("_AM_ELE_TEXTAREA_LIMIT_CHARS","Character counter");
define("_AM_ELE_TEXTAREA_LIMIT_WORDS","Word counter");
define("_AM_ELE_TEXTAREA_LIMIT_NUMBER","Is there a limit on how many the user can type? (0 for no limit)");
define("_AM_ELE_OPT","Options");
define("_AM_ELE_OPT_DESC","Tick the check boxes for selecting default values");
define("_AM_ELE_OPT_DESC_CHECKBOXES","Tick the check boxes for selecting default values<br>Boxes with no text in them will be ignored when you click <i>Save</i>");
define("_AM_ELE_OPT_DESC_RANKORDERLISTS","Boxes with no text in them will be ignored when you click <i>Save</i>");
define("_AM_ELE_OPT_DESC1","<br />Only the first check is used if multiple selection is not allowed");
define("_AM_ELE_OPT_DESC2","Select the default value by checking the radio buttons<br>Boxes with no text in them will be ignored when you click <i>Save</i>");
define("_AM_ELE_OPT_UITEXT", "The text visible to the user can be different from what is stored in the database.  This is useful if you want to have numbers saved in the database, but text visible to the user so they can make their selection.  To do this, use the \"pipe\" character (usually above the Enter key) like this:  \"10|It has been 10 days since I visited this website\"");
define("_AM_ELE_ADD_OPT","Add %s options");
define("_AM_ELE_ADD_OPT_SUBMIT","Add");
define("_AM_ELE_OPT_CHANGEUSERVALUES", "When saving changes to these options, also change the values users have made in the form to match the new options (ie: where users had selected the old first option, replace their selection with the new first option instead)");
define("_AM_ELE_APPLY_DEFAULT", "Apply the default value to existing entries");
define("_AM_ELE_APPLY_DEFAULT_MODE_BLANKS", "Update all entries where this element has no value");
define("_AM_ELE_APPLY_DEFAULT_MODE_FILTER", "Choose which entries to update by building a filter");
define("_AM_ELE_APPLY_DEFAULT_ENTRIES", "entries");
define("_AM_ELE_RECOMPUTE_DERIVED", "Update Derived Values");
define("_AM_ELE_RECOMPUTE_DERIVED_BUTTON", "Update Derived Values in these forms");
define("_AM_ELE_RECOMPUTE_DERIVED_DESC", "These forms have derived values that depend on this element:");
define("_AM_ELE_RECOMPUTE_DERIVED_WORKING", "Recomputing derived values, please wait...");
define("_AM_ELE_RECOMPUTE_DERIVED_PROGRESS", "(%s updated so far)");
define("_AM_ELE_RECOMPUTE_DERIVED_DONE", "Derived values recomputed.");
define("_AM_ELE_SELECTED","Selected");
define("_AM_ELE_CHECKED","Checked");
define("_AM_ELE_MULTIPLE","Allow multiple selections");
define("_AM_ELE_GRAS","Gras");
define("_AM_ELE_RGE","Red");
define("_AM_ELE_CTRE","Center");
define("_AM_ELE_ITALIQ","Italic");
define("_AM_ELE_SOUL","Underlined");
define("_AM_ELE_BLEU","Blue");
define("_AM_ELE_FICH",'File');
define("_AM_ELE_TAILLEFICH","Max size on the file");
define("_AM_ELE_PDS","poids");
define("_AM_ELE_DELIM_CHOICE",'Delimiter between each option');
if(!defined("_MI_formulize_DELIMETER_SPACE")) { define("_MI_formulize_DELIMETER_SPACE","White space"); }
if(!defined("_MI_formulize_DELIMETER_BR")) { define("_MI_formulize_DELIMETER_BR","Line break"); }
if(!defined("_MI_formulize_DELIMETER_BR_COLUMNS")) { define("_MI_formulize_DELIMETER_BR_COLUMNS","Line breaks, split into columns if there are more than 10 options"); }
if(!defined("_MI_formulize_DELIMETER_BR_ONE_COLUMN")) { define("_MI_formulize_DELIMETER_BR_ONE_COLUMN","Line breaks, with all options in one column"); }
define("_MI_formulize_DELIMETER_CUSTOM","Custom HTML");
define("_MI_formulize_DELIMETER_SPACE_NUMSPACES","Number of spaces");

//added to handle the formlink part of the selectbox element -- jwe 7/29/04
define("_AM_ELE_FORMLINK", "Options linked from another form");
define("_AM_ELE_FORMLINK_DESC","Select a field in another form and use those entries for the options in this Select Box. (This setting overrides any options specified above.)");
define("_AM_FORMLINK_NONE", "Select the source element");
define("_AM_ELE_FORMLINK_TEXTBOX", "Associate values with another form element");
define("_AM_ELE_FORMLINK_DESC_TEXTBOX","If you select another form element here, then text that users type into this element will be compared with values entered in the other element.  If a match is found then the text users type into this element will be clickable in the \"List of Entries\" screen, and will take users to the matching entry in the other form.");
define("_AM_FORMLINK_NONE_TEXTBOX", "No association in effect");
define("_AM_ELE_FORMLINK_SCOPE", "If the options are linked -- or are {FULLNAMES} or {USERNAMES} -- limit them to values from the groups selected here.");
define("_AM_ELE_FORMLINK_SCOPE_DESC", "<p>This option causes the active user's group memberships to further limit the options.  In that case, groups you select will be ignored if the active user is not also a member of the group.</p>");
define("_AM_ELE_FORMLINK_SCOPE_ALL", "Use all groups");
define("_AM_ELE_FORMLINK_SCOPE_NONE", "No groups (nothing is included)");
define("_AM_ELE_FORMLINK_SCOPELIMIT_INTRO", "Limit the scope to groups the active user is a member of?");
define("_AM_ELE_FORMLINK_SCOPELIMIT_NO", "No. Use all selected groups.");
define("_AM_ELE_FORMLINK_SCOPELIMIT_YES", "Yes. Only use groups that the current user is a member of");
define("_AM_ELE_FORMLINK_ANYALL_INTRO", "Include data as long as it belongs to:");
define("_AM_ELE_FORMLINK_ANYALL_ANY", "Any one of the selected groups");
define("_AM_ELE_FORMLINK_ANYALL_ALL", "All of the selected groups");
define("_AM_ELE_FORMLINK_ANYALL_ADDON", " <i>that the active user is a member of</i>");

// formlink scope filters -- feb 6 2008
define("_AM_ELE_FORMLINK_SCOPEFILTER", "If the options are linked -- or are {FULLNAMES} OR {USERNAMES} -- filter them based on these properties of their entry in the source form.");
define("_AM_ELE_FORMLINK_SCOPEFILTER_DESC", "When you link to values in another form, you may wish to limit the values included in the list based on certain properties of the entries in the other form.  For example, if you are linking to the names of tasks in a task form, you might want to list only tasks that are incomplete.  If there's a question in the task form that asks if the task is complete, you could specify a filter like: \"Task is complete = No\".<br><br>You can use {elementhandle} to refer to the value of an element in the current entry.  Just use the correct element handle surrounded by curly brackets.<br><br>You can also use { } values to refer to values in the URL, ie: if you use {checkpoint} and the URL contains \"&checkpoint=Start\" then the value \"Start\" will be used.  <b>Note that the URL is checked first for { } matches, and then the element handles, so a URL property with the same name as a element handle may cause problems for you!</b><br><br>If the options are {FULLNAMES} or {USERNAMES}, and you are using a custom profile form in conjunction with the Registration Codes module, you can filter the names based on the profile form.");
define("_AM_ELE_FORMLINK_SCOPEFILTER_ALL", "No filter in effect (select this to clear existing filters).");
define("_AM_ELE_FORMLINK_SCOPEFILTER_CON", "Filter the options based on this/these conditions:");
define("_AM_ELE_FORMLINK_SCOPEFILTER_ADDCON", "Add another condition");
define("_AM_ELE_FORMLINK_SCOPEFILTER_REFRESHHINT", "(If the first list here is empty, click the 'Add another condition' button to refresh it.)");

// the source of a linked element's options, on its Options tab
define("_AM_ELE_LINKSRC_LEGEND", "What is the source of the options the user can choose from?");
define("_AM_ELE_LINKSRC_FORM", "Source form");
define("_AM_ELE_LINKSRC_FORM_PLACEHOLDER", "Type to find a form");
define("_AM_ELE_LINKSRC_DISPLAY", "Source element(s)");
define("_AM_ELE_LINKSRC_DISPLAY_DESC", "The options are the values of these elements in each entry in the form. If you tick more than one, they are shown together. To tick or untick several in a row, click the first, then hold Shift and click the last.");
define("_AM_ELE_LINKSRC_LIST_ALTERNATE", "Show alternate element(s) in lists of entries");
define("_AM_ELE_LINKSRC_LIST_DESC", "Lists of entries can show different elements from the form. For example, you might link to a form called \"Master List of Workshops\", which has the name of each workshop and a code number for it. People choose a workshop by its name, but in lists of entries you want the code number to be shown. This setting also applies when this element is included in a dataset with the API.");
define("_AM_ELE_LINKSRC_EXPORT_ALTERNATE", "Show alternate element(s) in exported spreadsheets");
define("_AM_ELE_LINKSRC_EXPORT_DESC", "The spreadsheet will contain the values of all these elements in the cell for this element.");
define("_AM_ELE_LINKSRC_NO_ELEMENTS", "The link was not saved, because no elements were chosen. Tick at least one element under \"Source element(s)\" on the Options tab.");
define("_AM_ELE_LINKSRC_OVERRIDE", "Link to an alternate element instead of the chosen display elements");
define("_AM_ELE_LINKSRC_OVERRIDE_NONE", "No, link to the first element shown");
define("_AM_ELE_LINKSRC_OVERRIDE_DESC", "The link is normally made to the first element ticked under \"Source element(s)\" on the Options tab. Choose another element here only if the link has to be made to an element that is not shown first. The element the link is made to decides how this form connects to the other one, what a snapshot saves, where new values typed into an autocomplete box are written, and what the default options and their default order are based on.");
define("_AM_ELE_LINKSRC_OVERRIDE_NO_FORM", "Choose the form the options come from on the Options tab first.");
// words for the script on the Options tab
define("_AM_ELE_LINKSRC_JS_LOADING", "Loading the form's elements...");
define("_AM_ELE_LINKSRC_JS_LOAD_FAILED", "The form's elements could not be loaded. Save your changes and reload the page to try again.");
define("_AM_ELE_LINKSRC_JS_NO_ELEMENTS", "This form has no elements that hold data.");
define("_AM_ELE_LINKSRC_JS_OVERRIDE_NOTE", "The link is made to %s, which was chosen on the Advanced tab.");

// what an autocomplete list does with something that isn't one of its options (element_autocomplete_allownew.html)
define("_AM_ELE_NEWVALUES", "When users type something that doesn't match any of the choices:");
define("_AM_ELE_NEWVALUES_NO", "Say \"No Match Found\"");
define("_AM_ELE_NEWVALUES_YES", "Allow new values to be saved");
define("_AM_ELE_NEWVALUES_FORM", "Allow new values, and let users fill in the whole entry for each one"); // for a linked list, where each new value is an entry in the source form
define("_AM_ELE_NEWVALUES_SCREEN", "Which form screen should users fill in the new entry with?");
define("_AM_ELE_NEWVALUES_DEFAULT_SCREEN", "The default screen");
define("_AM_ELE_NEWVALUES_SCREEN_DESC", "The form opens in a panel at the side of the page, with what the user typed already filled in, and any values you map below. When they save it and close the panel, the new entry is selected. Users who don't have permission to add entries to the source form can still save the value they typed, without filling in the rest.");




// subforms
define("_AM_ELE_SUBFORM_FORM", "Which form do you want to include as a subform?");
define("_AM_ELE_SUBFORM_IFFORM", "Screen for displaying each entry:");
define("_AM_ELE_SUBFORM_SCREEN", "Which screen should be used to display each entry?");
define("_AM_ELE_SUBFORM_SCREEN_HELP", "The screen will be used for subform entries displayed as a form, or for displaying the entry in a row when its view button is clicked.");
define("_AM_ELE_SUBFORM", "Subform (from a Relationship)");
define("_AM_ELE_SUBFORM_DESC", "A subform interface allows users to create and modify entries in a related subform without leaving the main form.");
define("_AM_ELE_SUBFORM_NONE", "No subforms available - define a Relationship first");
define("_AM_ELE_SUBFORM_NEW", "Add a new form");
define("_AM_ELE_SUBFORM_ELEMENTS", "Element options");
define("_AM_ELE_SUBFORM_ELEMENT_LIST_ROW", "Which elements are shown in the row?");
define("_AM_ELE_SUBFORM_ELEMENT_LIST_FORM", "Which elements are the headings for each entry?");
define("_AM_ELE_SUBFORM_ELEMENTS_DESC", "When displayed in a row, about three or four elements from the subform can be displayed comfortably as part of the main form.  More than four elements starts to make the interface cluttered.  You can choose which elements you want to display by selecting them from this list.  Users can always modify all elements by clicking a button next to each subform entry that it listed in the main form. <b>You do not need to choose the element that joins the subform to the mainform; Formulize will automatically populate that element with the correct values for you.</b>");
define("_AM_ELE_SUBFORM_VIEW", "Include <i>View</i> buttons beside each entry?");
define("_AM_ELE_SUBFORM_VIEW_DESC", "The <i>View</i> buttons let users click through to the complete entry in the subform.  This may be useful when only some elements in the subform are visible in the main interface.");
define("_AM_ELE_SUBFORM_REFRESH", "Refresh elements list to match selected form");
define("_AM_ELE_SUBFORM_IFROW", "If the subform entries are shown as a row:");
define("_AM_ELE_SUBFORM_HEADINGSORCAPTIONS", "Should each element be labeled with its column heading or caption?");
define("_AM_ELE_SUBFORM_HEADINGSORCAPTIONS_HEADINGS", "Column heading (captions will be used for elements with no column heading)");
define("_AM_ELE_SUBFORM_HEADINGSORCAPTIONS_CAPTIONS", "Caption");
define("_AM_ELE_SUBFORM_START", "When the page first loads, what should be shown in the subform interface?");
define("_AM_ELE_SUBFORM_START_EMPTY", "Show nothing. The user can add the entries they need.");
define("_AM_ELE_SUBFORM_START_BLANKS1", "Show");
define("_AM_ELE_SUBFORM_START_BLANKS2", "blank entries");
define("_AM_ELE_SUBFORM_START_PREPOPULATE", "Create one entry per option in this form element: ");
define("_AM_ELE_SUBFORM_START_HELP", "<b>If showing more than one blank row</b>: do not use file upload elements in your subform.  File upload elements only work effectively with one blank subform row at a time.<br /><b>'Create one entry per option' example</b>: your subform has radio buttons called 'Fruit' and the options are Apples, Pears and Bananas. If you select this option, then three subform entries will be created when the page loads, one with Apples selected as the fruit, one with Pears and one with Bananas. This feature will NOT work with linked autocomplete boxes!");
define("_AM_ELE_SUBFORM_UITYPE_ROW", "Display each subform entry as a row with only the elements selected below showing");
define("_AM_ELE_SUBFORM_BLANKS", "How many blank spaces should be shown for this subform when the page first loads?");
define("_AM_ELE_SUBFORM_BLANKS_HELP", "If you put an exclamation mark after the number (ie: 1!), then blank entries will show up whenever the form loads, as long as no subform entries have been saved yet.<br>Note: if you have more than one blank space, do not use file upload elements in your subform.  File upload elements only work effectively with one blank subform row at a time.");
define("_AM_ELE_SUBFORM_UITYPE_FORM", "Display each subform entry inside a collapsable area that the user can open and close");
define("_AM_ELE_SUBFORM_UITYPE_FLATFORM", "Display each subform entry separated by headings, not inside collapsable areas");
define("_AM_ELE_SUBFORM_ADD_NONE", "No");
define("_AM_ELE_SUBFORM_ADD_SUBFORM", "Yes, only if the user can add entries in the subform");
define("_AM_ELE_SUBFORM_ADD_PARENT", "Yes, only if the user can add entries in the main form");
define("_AM_ELE_SUBFORM_EDITICONSTYLE", "Which icon should the <i>View</i> button use?");
define("_AM_ELE_SUBFORM_EDITICONSTYLE_PEN", "Pen icon");
define("_AM_ELE_SUBFORM_EDITICONSTYLE_MAGNIFIER", "Magnifying glass icon");
define("_AM_ELE_SUBFORM_VIEWENTRIES", "When users click <i>View</i>, open the entry:");
define("_AM_ELE_SUBFORM_VIEWENTRIES_FULLSCREEN", "Full screen");
define("_AM_ELE_SUBFORM_VIEWENTRIES_DRAWER", "In a drawer");
define("_AM_ELE_SUBFORM_NEWENTRIES", "When users add an entry:");
define("_AM_ELE_SUBFORM_NEWENTRIES_OPEN", "Open it, the same way as <i>View</i>");
define("_AM_ELE_SUBFORM_NEWENTRIES_FULLSCREEN", "Open it full screen");
define("_AM_ELE_SUBFORM_NEWENTRIES_DRAWER", "Open it in a drawer");
define("_AM_ELE_SUBFORM_NEWENTRIES_ROW", "Add it as a new row");
define("_AM_ELE_SUBFORM_INDRAWER_HELP", "When the main form is shown in a drawer, entries open in that drawer.");


// grids
define("_AM_ELE_GRID", "Table of elements");
define("_AM_ELE_GRID_HEADING", "What text should appear as the heading for this table?");
define("_AM_ELE_GRID_HEADING_USE_CAPTION", "The caption typed above");
define("_AM_ELE_GRID_HEADING_USE_FORM", "The title of this form");
define("_AM_ELE_GRID_HEADING_NONE", "No heading");
define("_AM_ELE_GRID_HEADING_SIDEORTOP", "If there is a heading, where should it appear?");
define("_AM_ELE_GRID_HEADING_SIDE", "Heading should be at the side like a regular element");
define("_AM_ELE_GRID_HEADING_TOP", "Heading should be above the grid, and the grid will span both columns of the form");
define("_AM_ELE_GRID_ROW_CAPTIONS", "Enter the captions for the rows of this table");
define("_AM_ELE_GRID_ROW_CAPTIONS_DESC", "Each table is a grid of colums and rows.  The left side of the table has one caption in each cell to start each row.  Type in the text you want to use for the captions, separated by commas.  If your captions are long, it may work best visually to put each caption on its own line.");
define("_AM_ELE_GRID_COL_CAPTIONS", "Enter the captions for the columns of this table");
define("_AM_ELE_GRID_COL_CAPTIONS_DESC", "Each table is a grid of colums and rows.  The top side of the table has one caption in each cell to head each column.  Type in the text you want to use for the captions, separated by commas.  If your captions are long, it may work best visually to put each caption on its own line.");
define("_AM_ELE_GRID_BACKGROUND", "Background shading");
define("_AM_ELE_GRID_BACKGROUND_HOR", "Alternate the shading of each row in the table");
define("_AM_ELE_GRID_BACKGROUND_VER", "Alternate the shading of each column in the table");
define("_AM_ELE_GRID_START", "Choose the first element, which will appear in the upper left corner of the table");
define("_AM_ELE_GRID_START_DESC", "Each table will have a number of elements in it, equal to the rows times the columns.  ie: if you have three rows and four columns, you will have 12 elements in your table.  The first element appears in the upper left corner, and the next element after that appears in the next cell to the right.  Once the end of a row has been reached, the next element appears in the first cell of the next row.  Elements are drawn from the form according to the order currently assigned to them; if you have 12 elements in your table, then the next 11 elements after the first element will be used in your table.  Therefore, make sure all the elements you want to use in tables are consecutively ordered in your form.");
define("_AM_ELE_GRID_CONDITIONS_NOT_APPLIED", "Could not apply the table's display conditions to the element %s");
define("_AM_ELE_GRID_CONDITIONS_NOT_UPDATED", "Could not update the table's display conditions on the element %s");

// derived columns
define("_AM_ELE_DERIVED", "Value derived from other elements");
define("_AM_ELE_DERIVED_CAP", "Formula for generating values in this element");
define("_AM_ELE_DERIVED_DESC", "Examples:<br />\$value = \$profile_first_name . ' ' . \$profile_last_name; // for a Full Name<br>\$value = \$inventory_value * \$inventory_count; // for a Total Value<br><br>The formula is written in PHP code, and the element will use the value assigned to <b>\$value</b> in the code. As PHP code, you can use everything in <a href='https://formulize.org/developers/API/' target='_blank'>the Formulize API</a>, however for complex operations, the <b>On Before Save</b> and <b>On After Save Procedures</b> are recommended instead of derived values.<br><br>Available variables are:<br><b>\$form_id</b> - the id number of the main form in the current dataset, usually the form that the active screen belongs to<br><b>\$entry_id</b> - the entry id of the record in the database that this value belongs to in this particular form<br><b>\$relationship_id</b> - the id number of the active relationship, if any. By default, the Primary Relationship is the active relationship, unless the active screen is specifically set to use something else.<br><b>\$entry</b> - the entry that this value belongs to, as gathered by the gatherDataset function from the active dataset. Suitable for passing to the display function, but referencing elements by their handle variables is recommended instead:<br><br>You can gather any value from the active dataset, by referring to element handles as variables, ie: \$activities_name. This will get you the human readable value of that element in the currently active dataset. Note that the same element handle may return different things to you depending on how this form is included in the current dataset when the entry is saved. For example you might refer to an element in another form, and that form is the main form of the dataset in some contexts, but other times that form is used as a subform. The derived value will receive different data at different times, if it is computed in different circumstances. When there are multiple entries from a form in the dataset, element handles on that form will return an array of values from all the entries.");
define("_AM_ELE_DERIVED_ADD", "Add to Formula");
define("_AM_ELE_DERIVED_DONE","Finished updating values!");
define("_AM_ELE_DERIVED_UPDATE", "Update Derived Values");
define("_AM_ELE_DERIVED_UPDATE_CAP", "Calculate values for this element");
define("_AM_ELE_DERIVED_UPDATE_DESC", "This may take a while depending on how many records are contained within your form.");

define("_AM_ELE_SELECT_NONE","No element selected");
define("_AM_ELE_CONFIRM_DELETE","Are you sure you want to delete this form element? All data anyone has ever entered into this form element will be deleted as well.");
define("_AM_ELE_CONFIRM_DELETE_INLINK","THIS FORM ELEMENT IS PART OF RELATIONSHIPS WITH OTHER FORMS! Are you sure you want to delete this form element? The relationships will break, and all data anyone has ever entered into this form element will be deleted as well.");

// Element usage report (the Usage link, and the dialog shown before deleting)
define("_AM_ELE_USAGE_LINK","Usage");
define("_AM_ELE_USAGE_TITLE","Where this element is used");
define("_AM_ELE_USAGE_DELETE_TITLE","Delete this element?");
define("_AM_ELE_USAGE_LOADING","Checking where this element is used...");
define("_AM_ELE_USAGE_FAILED","Could not work out where this element is used.");
define("_AM_ELE_USAGE_ERROR_LOGIN","You are not logged in.");
define("_AM_ELE_USAGE_ERROR_NOELEMENT","No such element.");
define("_AM_ELE_USAGE_ERROR_PERMISSION","You do not have permission to see this form's elements.");
define("_AM_ELE_USAGE_NOTHING","Nothing else in the system refers to this element.");
define("_AM_ELE_USAGE_HOLDS_DATA","%s entries have a value in this element. Deleting it deletes those values.");
define("_AM_ELE_USAGE_NO_DATA","No entries have a value in this element.");
define("_AM_ELE_USAGE_NO_DATA_COLUMN","This element does not store data of its own.");
define("_AM_ELE_USAGE_IS_PI","This is the form's principal identifier. Deleting it leaves the form without one.");
define("_AM_ELE_USAGE_HANDLED","These are updated automatically if you delete the element.");

// Headings for the sections of the usage report. These are read by the report in PHP and travel to the
// dialog inside the JSON, rather than being written into the dialog's Javascript, so that an apostrophe in
// one of them cannot break the script it would otherwise have been pasted into.
define("_AM_ELE_USAGE_SECTION_FORM_SCREENS","On these form screens");
define("_AM_ELE_USAGE_SECTION_LIST_SCREENS","On these list screens");
define("_AM_ELE_USAGE_SECTION_MAP_SCREENS","On these map screens");
define("_AM_ELE_USAGE_SECTION_CALENDAR_SCREENS","On these calendar screens");
define("_AM_ELE_USAGE_SECTION_SCREEN_ADDRESSES","Used to identify entries in the address of these screens");
define("_AM_ELE_USAGE_SECTION_OTHER_ELEMENTS","Other elements set up to depend on this one");
define("_AM_ELE_USAGE_SECTION_GROUP_FILTERS","Used in what these groups are allowed to see");
define("_AM_ELE_USAGE_SECTION_SAVED_VIEWS","In these saved views");
define("_AM_ELE_USAGE_SECTION_FORM_SETTINGS","In these form settings");
define("_AM_ELE_USAGE_SECTION_RELATIONSHIPS","Connects these forms together");
define("_AM_ELE_USAGE_SECTION_NOTIFICATIONS","In these notifications");
define("_AM_ELE_USAGE_CODE","Named in code, which you would need to fix yourself");
define("_AM_ELE_USAGE_CODE_INTRO","Deleting the element clears it out of every setting above. It cannot change code somebody wrote, so these are left as they are:");
define("_AM_ELE_USAGE_CLOSE","Close");
define("_AM_ELE_RENAME_NOTICE_TITLE","About the new handle");
define("_AM_ELE_RENAME_NOTICE_OK","OK");
define("_AM_ELE_RENAME_LEFT_INTRO","Wherever %1\$s was used in code and templates to refer to this element, it has been changed to %2\$s. There are some places where it might refer to this element or it might refer to something else. Since we can't be sure, these places still have %1\$s in them. Check each one, and change it to %2\$s where necessary:");
define("_AM_ELE_HANDLE_RESERVED","%1\$s is a name Formulize uses for its own purposes in code, so the handle is %2\$s instead.");
define("_AM_ELE_USAGE_DELETE_BUTTON","Delete this element");
define("_AM_ELE_USAGE_CANCEL","Cancel");

// Duration
define("_AM_ELE_DURATION", "Duration");
define("_AM_ELE_DURATION_SHOW_UNITS", "Show units");
define("_AM_ELE_DURATION_LIMITS", "Duration limits");
define("_AM_ELE_DURATION_LIMITS_MIN", "Minimum duration (in minutes)");
define("_AM_ELE_DURATION_LIMITS_MAX", "Maximum duration (in minutes)");
define("_AM_ELE_DURATION_LIMITS_NOMAX", "no maximum");

define("_AM_TITLE","Menu administration");
define("_AM_ID","ID");
define("_AM_POS","Position");
define("_AM_POS_SHORT","Pos.");
define("_AM_INDENT","Left indent");
define("_AM_INDENT_SHORT","Ind.");
define("_AM_ITEMNAME","Name");
define("_AM_ITEMURL","URL");
define("_AM_STATUS","Status");
define("_AM_FUNCTION","Function");
define("_AM_ACTIVE","active");
define("_AM_INACTIVE","inactive");
define("_AM_BOLD","bold");
define("_AM_NORMAL","normal");
define("_AM_MARGINBOTTOM","Bottom margin");
define("_AM_MARGIN_BOTTOMSHORT","mrg. bott.");
define("_AM_MARGINTOP","Top margin");
define("_AM_MARGIN_TOPSHORT","mrg. top");
define("_AM_EDIT","Edit");
define("_AM_DELETE","Delete");
define("_AM_ADDMENUITEM","Add menu item");
define("_AM_CHANGEMENUITEM","Modify menu item");
define("_AM_SITENAMET","Site Name:");
define("_AM_URLT","URL:");
define("_AM_FONT","Font:");
define("_AM_STATUST","Status:");
define("_AM_MEMBERSONLY","Authorized users");
define("_AM_MEMBERSONLY_SHORT","Reg.<br>only");
define("_AM_MEMBERS","members only");
define("_AM_ALL","all users");
define("_AM_ADD","Add");
define("_AM_EDITMENUITEM","Edit menu item");
define("_AM_DELETEMENUITEM","Delete menu item");
define("_AM_SAVECHANG","Save changes");
define("_AM_WANTDEL","Do you really want to delete this menu item?");
define("_AM_YES","Yes");
define("_AM_NO","No");
define("_AM_formulizeMENUSTYLE","MyMenu-Style");
define("_AM_MAINMENUSTYLE","MainMenu-Style");

define("_AM_VERSION","1.0");
define("_AM_REORD","New sort");
define("_AM_SAVE_CHANGES","Save Changes");

define("_formulize_CAPTION_MATCH", "The caption you entered is already in use. A '2' has been appended to it.");

define("_AM_formulize_TIME_DEFAULT_TIME", "Default Time");
define("_AM_formulize_TIME_DEFAULT_DESC", "Specify the time in 24 hour format, ie: <b>13:25</b><br>Leave blank for no default time. Use {NOW} for the current time, or {NOW+60} for one hour in the future, {NOW-15} for fifteen minutes in the past, etc.<br>You can also use {elementHandle} to reference another element in this form and base the default time on the value saved in that element.");
define("_AM_formulize_TIME_DISPLAY_FORMAT", "Display Format");
define("_AM_formulize_TIME_FORMAT_12", "12-hour (e.g. %s)"); // %s is an example time in the site's 12-hour format, ie: 1:30pm
define("_AM_formulize_TIME_FORMAT_24", "24-hour (e.g. %s)"); // %s is an example time in the site's 24-hour format, ie: 13:30
define("_formulize_CAPTION_QUOTES", "Captions cannot have quotes. They have been removed.");
define("_formulize_CAPTION_SLASH", "Captions cannot have backslashes. They have been removed.");
define("_formulize_CAPTION_LT", "Captions cannot have < signs. They have been removed.");
define("_formulize_CAPTION_GT", "Captions cannot have > signs. They have been removed.");

define("_AM_VIEW_FORM", "View this form");
define("_AM_GOTO_PARAMS", "Edit the form's settings");
define("_AM_PARAMS_EXTRA", "(Specify what elements appear<br>on the <i>View Entries</i> page)");
define("_AM_GOTO_MAIN", "Return to main page");
define("_AM_GOTO_MODFRAME", "Back to first<br>Relationships page");

define("_AM_CLEAR_DEFAULT", "Clear Default");

define("_AM_SAVING_CHANGES", "Saving Changes");
define("_AM_EDIT_ELEMENTS", "Edit the form's elements");

define("_AM_CONFIRM_DELCAT", "You are about to delete a Menu Category!  Please confirm.");
define("_AM_MENUCATEGORIES", "Menu Categories");
define("_AM_MENUCATNAME", "Name:");
define("_AM_MENUSAVEADD", "Add/Save");
define("_AM_MENUNOCATS", "No Categories");
define("_AM_MENUEDIT", "Edit");
define("_AM_MENUDEL", "Delete");
define("_AM_MENUCATLIST", "Categories:");
define("_AM_CATSHORT", "Category");

define("_AM_CANCEL", "Cancel");

define("_AM_CONVERTTEXT", "Convert to text area");
define("_AM_CONVERTTEXTAREA", "Convert to text box");
define("_AM_CONVERTRADIO", "Convert to check boxes");
define("_AM_CONVERTCHECKBOX", "Convert to radio buttons");
define("_AM_CONVERTTEXT_HELP", "Convert this text box to a multi-line text area box");
define("_AM_CONVERTTEXTAREA_HELP", "Convert this text area box to a single-line text box");
define("_AM_CONVERTRADIO_HELP", "Convert these radio buttons to check boxes");
define("_AM_CONVERTCHECKBOX_HELP", "Convert these check boxes to radio buttons");
define("_AM_ELE_CANNOT_CONVERT", "There are no conversion options for this type of element");
define("_AM_CONVERTTEXT_CONFIRM", "Do you want to convert this text box to a multi-line text area box?");
define("_AM_CONVERTTEXTAREA_CONFIRM", "Do you want to convert this text area box to a single-line text box?");
define("_AM_CONVERTRADIO_CONFIRM", "Do you want to convert these radio buttons to check boxes?");
define("_AM_CONVERTCHECKBOX_CONFIRM", "Do you want to convert these check boxes to radio buttons?");
define("_AM_ELE_CONVERTED_TO_TEXTBOX", "This multi-line textbox has been converted to a single-line textbox.");
define("_AM_ELE_CONVERTED_TO_TEXTAREA", "This single-line textbox has been converted to a multi-line textbox.");
define("_AM_ELE_CONVERTED_TO_RADIO", "These check boxes have been coverted to radio buttons.");
define("_AM_ELE_CONVERTED_TO_CHECKBOX", "These radio buttons have been converted to check boxes.");
define("_AM_ELE_CHECKBOX_DATA_NOT_READY", "These radio buttons were converted, but the data people have submitted was not updated for use in the check boxes.  Contact <a href=\"mailto:info@formulize.org\">info@formulize.org</a> for assistance.");
define("_AM_ELE_RADIO_DATA_NOT_READY", "These check boxes were converted, but the data people have submitted was not updated for use in the radio buttons.  Contact <a href=\"mailto:info@formulize.org\">info@formulize.org</a> for assistance.");


// added - start - August 25 2005 - jpc
define("_AM_FORM_DISPLAY_MULTIPLE","Custom");
// added - end - August 25 2005 - jpc
define("_AM_FORM_DISPLAY_EXTRA", "Use this list to display certain elements to only certain groups when the form is shown.  Meant for situations where users in different groups should see different parts of the same form.  Normally, you can leave this on 'All groups'.");
//define("_AM_FORM_DISPLAYLIST_EXTRA", "Use this list to display certain elements to only certain groups when the list of entries is shown.  Meant for situations where users in different groups should see different data from the same form.  Normally, you can leave this on 'All groups'.");
define("_AM_FORM_DISPLAY_ALLGROUPS", "All groups with permission for this form");
define("_AM_FORM_DISPLAY_NOGROUPS", "No groups");
define("_AM_FORM_FORCEHIDDEN", "Include as a hidden element for users who cannot see it");
define("_AM_FORM_FORCEHIDDEN_DESC", "Currently only affects radio buttons and textboxes.  This option will cause a hidden form element to be created instead of the radio button series or textbox, and the value of the hidden element will be the default value specified above.  Useful when you always need a default value set in every form entry, but not all groups normally see this element.");

define("_AM_ELE_DISABLED", "Disable this element for any groups?");
define("_AM_FORM_DISABLED_EXTRA", "Use this option to make this element inactive for certain groups.  The element will still be shown to users according to the display option above, but you can use this option to disable the element so users cannot change its value.  This option currently works only for textboxes and textarea boxes.");
define("_AM_FORM_DISABLED_ALLGROUPS", "Disable for all groups");
define("_AM_FORM_DISABLED_NOGROUPS", "Disable for no groups");


define("_AM_ELE_OTHER", 'For an option of "Other", put {OTHER|*number*} in one of the text boxes. e.g. {OTHER|30} generates a text box with 30 chars width.');

define("_AM_FORM_PRIVATE", "The information that users enter in this element is private");
define("_AM_FORM_PRIVATE_DESC", "If this box is checked, the information that users enter in this element will only be visible to other users who have the view_private_elements permission.  This option is useful for making personal information only available to the appropriate managers.");

define("_AM_FORM_ENCRYPT","Encrypt this information");
define("_AM_FORM_ENCRYPT_DESC", "If this is very sensitive information, Formulize can encrypt it before it is stored in the database.  Most features of Formulize work with encrypted information, but some unusual operations, like grouping calculation results by an encrypted field, don't work.<br><br>Also, encrypting information does slow down the form a bit.<br><br>The encryption is dependent on the current database password; if you change the database password, Formulize will not be able to read any information that was saved previously!");

//added by felix <INBOX International> for sedonde (colorpicker feature)
define("_AM_ELE_COLORPICK","Colorpicker");

//datatype controls
define("_AM_FORM_DATATYPE_CONTROLS","How should the data for this element by stored in the database?");
define("_AM_FORM_DATATYPE_CONTROLS_DESC","<b>Elements that will only contain numbers should use a numeric type, so that sorting and calculations work optimally.</b><br><br>This is an advanced option that you can use to control the MySQL datatype that is used in the underlying database field for this element.  The value in ( ) shows which datatype will be used.<br><br>If you don't know what all this means, then just accept the defaults.  Formulize can intelligently select appropriate values for regular text boxes based on the 'numbers only' setting, and the number formatting options.");
define("_AM_FORM_DATATYPE_OTHER","Continue using this datatype: ");
define("_AM_FORM_DATATYPE_TEXT","It doesn't matter (text)");
define("_AM_FORM_DATATYPE_TEXT_NEWTEXT","Let Formulize figure it out, based on the 'numbers only' setting, and the number formatting options");
define("_AM_FORM_DATATYPE_INT","Store as a number with <b>no</b> decimal places (int)");
define("_AM_FORM_DATATYPE_DECIMAL1","Store as a number with ");
define("_AM_FORM_DATATYPE_DECIMAL2"," decimal places (decimal)");
define("_AM_FORM_DATATYPE_VARCHAR1","Store as text, up to a maximum of ");
define("_AM_FORM_DATATYPE_VARCHAR2"," characters (varchar)");
define("_AM_FORM_DATATYPE_CHAR1","Store as text, exactly ");
define("_AM_FORM_DATATYPE_CHAR2"," characters in length (char)");
define("_AM_FORM_DATATYPE_DATE"," Store as a date");
define("_AM_FORM_DATATYPE_DATETIME"," Store as a date and time");


// SCREENS...including multipage

define("_AM_FORMULIZE_SCREEN_TYPE", "Type: ");

define("_AM_FORMULIZE_DEFINED_SCREENS", "Defined Screens for This Form");
define("_AM_FORMULIZE_DELETE_SCREEN", "Delete");
define("_AM_FORMULIZE_ADD_NEW_SCREEN_OF_TYPE", "Add a new screen of this type:");
define("_AM_FORMULIZE_SCREENTYPE_MULTIPAGE", "Multi Page Version of Form");
define("_AM_FORMULIZE_SCREENTYPE_LISTOFENTRIES", "List of Entries in this Form");
define("_AM_FORMULIZE_ADD_SCREEN_NOW", "Add it Now!");
define("_AM_FORMULIZE_SCREEN_FORM", "Create or Modify a Screen");
define("_AM_FORMULIZE_SCREEN_TITLE", "Title of this screen");
define("_AM_FORMULIZE_USE_NO_FRAMEWORK", "Use this form only, no Relationship");
define("_AM_FORMULIZE_SELECT_FRAMEWORK", "Relationship to use on this screen, if any");
define("_AM_FORMULIZE_SCREEN_SECURITY", "Use the XOOPS security token on this screen?");
define("_AM_FORMULIZE_SCREEN_SECURITY_DESC", "The XOOPS security token is a defense against cross-site scripting attacks.  However, it can cause problems if you are using an advanced Ajax-based UI in a List of Entries screen, and possibly other screen types.");


define("_AM_FORMULIZE_SCREEN_PARAENTRYFORM", "Should answers from a previous entry be shown as part of this form?  If so, choose the form.");
define("_AM_FORMULIZE_SCREEN_PARAENTRYFORM_FALSE", "No, don't show previous answers.");
define("_AM_FORMULIZE_SCREEN_PARAENTRYRELATIONSHIP", "If previous answers are shown, what is the relationship of this form to the other form with the previous entries?");
define("_AM_FORMULIZE_SCREEN_PARAENTRYREL_BYGROUP", "Entries belong to the same group");

define("_AM_FORMULIZE_SCREEN_INTRO", "Introductory text for the first page of this form");
define("_AM_FORMULIZE_SCREEN_THANKS", "Text for the Thank You page at the end of this form");
// help under the two boxes on the Text tab of a form screen. Shown as text, so the <?php is shown as typed.
define("_AM_FORMULIZE_SCREEN_INTRO_DESC", "HTML shown above the questions on the first page. To use PHP instead, start with <?php on the first line, and print what should appear. In PHP, \$entry_id is the entry's id number.");
define("_AM_FORMULIZE_SCREEN_THANKS_DESC", "HTML shown on the Thank You page. Put {thankYouNav} where the link to the done destination should go. Without it, the link goes below the text, centred. To use PHP instead, start with <?php on the first line, and print what should appear. In PHP, \$entry_id is the entry's id number, and \$thankYouNav is the link. If your code doesn't use \$thankYouNav, the link goes below what it prints. While there is text here, the form always shows the Thank You page. Leave it empty for a simple Thank You page with the link.");
define("_AM_FORMULIZE_SCREEN_MULTIPAGE_TEMPLATES", "Templates for Multi page form:");
define("_AM_FORMULIZE_SCREEN_MULTIPAGE_TEMPLATES_HELP", "<p>The following variables can be used in these templates to render certain text or UI elements:</p>
<ul>
<li>\$currentPage</li>
<li>\$totalPages</li>
<li>\$nextPageButton</li>
<li>\$previousPageButton</li>
<li>\$savePageButton &mdash; does not change the current page when clicked</li>
<li>\$pageSelectionList &mdash; draws in the dropdown list for jumping to another page</li>
<li>\$skippedPagesMessage &mdash; the message saying one or more pages were skipped, it will be an empty string is no pages were skipped</li>
</ul>
<p>In addition, in the element template, the following variables are also available.  The element template will be used multiple times, once for each element on the page.  In each case, these variables will refer to the element that is currently being rendered.</p>
<ul>
<li>\$elementCaption &mdash; the actual question text</li>
<li>\$elementDescription &mdash; any help or descriptive text for the question</li>
<li>\$elementMarkup &mdash; the HTML for rendering the question on the page</li>
<li>\$element_id &mdash; the ID number of the element that is being rendered</li>
<li>\$elementObjectForRendering &mdash; the object that has been prepared, based on the element settings, and has been used to generate the markup.  This is not the same as the Element Object in the Formulize API, which simply contains all those settings.  Use this object if you need to get the caption, as prepared in the actual element as it is rendered, if, for example, you are using a custom element that changes the caption text at render time.</li>
</ul>");
define("_AM_FORMULIZE_SCREEN_MULTIPAGE_TEMPLATES_INTRO", "Leave these blank to use the default layout.  Currently, not all features are supported for rendering elements in custom templates.  Element conditions will be ignored, as well as elements being required or any other validation conditions.");
define("_AM_FORMULIZE_SCREEN_TOPTEMPLATE", "Template for the top part of the page, above the form");
define("_AM_FORMULIZE_SCREEN_ELEMENTTEMPLATE", "This template will be used once for drawing each element on the page");
define("_AM_FORMULIZE_SCREEN_BOTTOMTEMPLATE", "Template for the bottom part of the page, below the form");
// the Options tab of a form screen
define("_AM_FORMULIZE_SCREEN_MP_APPEARANCE", "Appearance");
define("_AM_FORMULIZE_SCREEN_MP_SHOWTABS", "Show navigation tabs at the top of the form");
define("_AM_FORMULIZE_SCREEN_MP_BUTTONS", "Show these buttons at the bottom of the form:");
define("_AM_FORMULIZE_SCREEN_MP_SHOWPREVBUTTON", "Save and Go Back");
define("_AM_FORMULIZE_SCREEN_MP_SHOWSAVEBUTTON", "Save");
define("_AM_FORMULIZE_SCREEN_MP_SHOWCLOSEBUTTON", "Close");
define("_AM_FORMULIZE_SCREEN_MP_SHOWNEXTBUTTON", "Save and Continue");
define("_AM_FORMULIZE_SCREEN_MP_BUTTONS_DESC", "On the first page, Save and Go Back is called Save and Close, and leaves the form. On the last page, Save and Continue is called Save and Finish.");
define("_AM_FORMULIZE_SCREEN_MP_NEXT_FORCED", "A form with a Thank You page always has the Save and Continue button, because that is how users reach the Thank You page.");
define("_AM_FORMULIZE_SCREEN_MP_SHOWPAGEINDICATOR", "Show 'page 1 of X'");
define("_AM_FORMULIZE_SCREEN_MP_SHOWPAGESELECTOR", "Show the page selection dropdown list");
define("_AM_FORMULIZE_SCREEN_MP_SHOWPAGETITLES", "Show the page title at the top of the form");
define("_AM_FORMULIZE_SCREEN_MP_SHOWTHANKSPAGE", "Show a Thank You page at the end of the form");
define("_AM_FORMULIZE_SCREEN_MP_THANKSPAGE_FORCED", "This form has text for its Thank You page, on the Text tab, so it always shows the Thank You page. To turn it off, empty that text.");
define("_AM_FORMULIZE_SCREEN_MP_BUTTONSTEXT", "Buttons, text and behaviour");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD_LEGEND", "After saving a new entry");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD", "How should the form reload, after the user has saved a new entry?");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD_ENTRY", "Reload showing the entry the user has just created");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD_BLANK", "Reload blank, so another new entry can be created");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD_DESC", "Only applies to forms with one page. When a user arrives from a list of entries, this setting is ignored, and the button the user clicked takes precedence (either the Add one entry button or the Add multiple entries button).");
define("_AM_FORMULIZE_SCREEN_DONEDEST", "Where do users go when leaving this form?");
define("_AM_FORMULIZE_SCREEN_DONEDEST_BACK", "Back to the previous page");
define("_AM_FORMULIZE_SCREEN_DONEDEST_URL", "A specific URL");
define("_AM_FORMULIZE_SCREEN_DONEDEST_URL_DESC", "If the last page of the form has questions, use the URL of a Formulize page, or the answers on that page won't be saved.");
define("_AM_FORMULIZE_SCREEN_THANKYOULINKTEXT", "What is the clickable text for the done destination link on the Thank You page?");
define("_AM_FORMULIZE_SCREEN_LEAVEBUTTONTEXT", "Text for the Save and Close button");
define("_AM_FORMULIZE_SCREEN_PREVBUTTONTEXT", "Text for the Save and Go Back button");
define("_AM_FORMULIZE_SCREEN_SAVEBUTTONTEXT", "Text for the Save button");
define("_AM_FORMULIZE_SCREEN_CLOSEBUTTONTEXT", "Text for the Close button");
define("_AM_FORMULIZE_SCREEN_NEXTBUTTONTEXT", "Text for the Save and Continue button");
define("_AM_FORMULIZE_SCREEN_FINISHBUTTONTEXT", "Text for the Save and Finish button");
define("_AM_FORMULIZE_SCREEN_PRINTALL", "Make the 'Printable Version - All Pages' button available at the bottom of each page"); //nmc 2007.03.24 //jwe 2025.06.05
define("_AM_FORMULIZE_SCREEN_PRINTALL_Y", "Yes"); //nmc 2007.03.24
define("_AM_FORMULIZE_SCREEN_PRINTALL_N", "No"); //nmc 2007.03.24
define("_AM_FORMULIZE_SCREEN_PRINTALL_NONE", "No, and not the regular 'Printable Version' button either");
define("_AM_FORMULIZE_SCREEN_FORMORDER", "Order of forms");
define("_AM_FORMULIZE_SCREEN_FORMORDER_INTRO", "Click and drag the form names below to set the order in which the forms should be appear in the screen.");
define("_AM_FORMULIZE_SCREEN_FORMORDER_DESC", "This setting only takes effect if you show elements from multiple forms on the same page. All the elements from one form will appear first, followed by the elements from the next, etc. The precise order of the elements within each form is controled in the form's own settings.");
define("_AM_FORMULIZE_DELETE_THIS_PAGE", "Delete this page");
define("_AM_FORMULIZE_CONFIRM_SCREEN_DELETE", "Are you sure you want to delete this screen?  Please confirm!");
define("_AM_FORMULIZE_CONFIRM_SCREEN_DELETE_PAGE", "Are you sure you want to delete this page?  Please confirm!");
define("_AM_FORMULIZE_SCREEN_A_PAGE", "Form elements to display on page");
define("_AM_FORMULIZE_SCREEN_ADDPAGE", "Add another page");
define("_AM_FORMULIZE_SCREEN_INSERTPAGE", "Insert a new page here");
define("_AM_FORMULIZE_SCREEN_SAVE", "Save this screen");
define("_AM_FORMULIZE_SCREEN_SAVED", "The details for this screen have been saved in the database");
define("_AM_FORMULIZE_SCREEN_PAGETITLE", "Title for page number");
define("_AM_FORMULIZE_SCREEN_CONS_PAGE", "Conditions in which to display page");
define("_AM_FORMULIZE_SCREEN_CONS_NONE", "Always display this page");
define("_AM_FORMULIZE_SCREEN_CONS_YES", "Only display when the following conditions are true:");
define("_AM_FORMULIZE_SCREEN_CONS_ADDCON", "Add an another condition");
define("_AM_FORMULIZE_SCREEN_CONS_HELP", "Conditions are useful if a page should only appear based on answers to questions in a previous page.  Select the questions from the previous page and specify the answers that should result in this page being displayed.");
define("_AM_FORMULIZE_SCREEN_DISABLE_ELEMENTS", "Disable all elements on this page");
define("_AM_FORMULIZE_SCREEN_DISABLE_ELEMENTS_DESC", "Useful for a confirmation page at the end of a form: include elements from earlier pages so the person can review what they have entered, shown as read-only text that cannot be changed.");

// LIST OF ENTRIES SCREEN
define("_AM_FORMULIZE_SCREEN_LOE_BUTTONINTRO", "Specify which buttons you want included on this screen:");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTON1", "What text should be on the '");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTON2", "' button?");
define("_AM_FORMULIZE_SCREEN_LOE_CONFIGINTRO", "Specify which configuration options you want to use:");
define("_AM_FORMULIZE_SCREEN_LOE_CURRENTVIEWLIST", "What text should introduce the 'Current View' list?");
define("_AM_FORMULIZE_SCREEN_LOE_DEFAULTVIEW", "Which published view should be used as the default view?");
define("_AM_FORMULIZE_SCREEN_LOE_EDIT_VIEW", "Configure the available views for this screen");
define("_AM_FORMULIZE_SCREEN_LOE_EDIT_VIEW_DETAILS", "This link will open a new page that shows the master version of the list of entries, where you can manage the views.  If a relationship is in effect for this screen, then it will be active on the page that opens.");
define("_AM_FORMULIZE_SCREEN_LOE_BLANK_DEFAULTVIEW", "Use a blank default view (ie: display no entries)");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_DEFAULTVIEW", "If you are customizing the list item template, the default view will still be used to control which entries are initially included in the list. NOTE: In the case of a user belonging to multiple groups with different default views, the view displayed to the user will be in order of priority.");
define("_AM_FORMULIZE_SCREEN_LOE_LIMITVIEWS", "If the 'Current View' list is in use, include these views:");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_LIMITVIEWS", "If you include the basic views (\"Entries by...\"), then the selected view will switch to a basic view when the user makes a change, such as a sort or Quicksearch.");
define("_AM_FORMULIZE_SCREEN_LOE_DEFAULTVIEWLIMIT", "Include all views");
define("_AM_FORMULIZE_SCREEN_LOE_VIEW_ONLY_IN_FRAME", "only avail. in Relationship: ");
define("_AM_FORMULIZE_SCREEN_LOE_VIEW_ONLY_NO_FRAME", "only avail. with no Relationship");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_LEAVEBLANK", "Leave blank to turn this button off");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_LEAVEBLANK_LIST", "Leave blank to turn off the list");
define("_AM_FORMULIZE_SCREEN_LOE_NOPUBDVIEWS", "There are no published views for this form");
define("_AM_FORMULIZE_SCREEN_LOE_NOVIEWSAVAIL", "There are no views available");
define("_AM_FORMULIZE_SCREEN_LOE_USEWORKING", "Should the 'Working' message appear when the page is reloading?");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_USEWORKING", "If the user is likely to click the back button in your interface, turning off this message may improve usability.");
define("_AM_FORMULIZE_SCREEN_LOE_USESCROLLBOX", "Should the list of entries be contained inside a scrolling box? (Deprecated &mdash; No effect in Formulize 7+)");
define("_AM_FORMULIZE_SCREEN_LOE_USESEARCHCALCMSGS", "Should the Modify/Cancel/View Entries buttons appear at the top of the list when 'Calculations' are active?");
define("_AM_FORMULIZE_SCREEN_LOE_USEHEADINGS", "Should headings appear at the top of each column?");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_USEHEADINGS", "Without headings at the top of columns, no one will be able to sort the entries in the view.");
define("_AM_FORMULIZE_SCREEN_LOE_USENUMBEROFENTRIES", "Show the entry count at the bottom of the list (e.g. 'Showing entries 1 to 10 of 55')");
define("_AM_FORMULIZE_SCREEN_LOE_USETOGGLEREPEATDATA", "Show the 'Hide repeating data' switch?");
define("_AM_FORMULIZE_SCREEN_LOE_REPEATHEADERS", "If you are using headings, how often should they repeat within the list of entries?");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_REPEATHEADERS", "Repeating the headings makes it easier for users to know what column they are looking at when they scroll through the list.  Set to '0' to have headings only at the top of the list.");
define("_AM_FORMULIZE_SCREEN_LOE_ENTRIESPERPAGE", "How many entries should appear on each page of the list?");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_ENTRIESPERPAGE", "Set to '0' to have all entries appear on one page.");
define("_AM_FORMULIZE_SCREEN_LOE_EDITDESTINATION", "Where should the edit icon open the entry form?");
define("_AM_FORMULIZE_SCREEN_LOE_EDITDESTINATION_DRAWER", "In the right-side drawer");
define("_AM_FORMULIZE_SCREEN_LOE_EDITDESTINATION_SCREEN", "On the full form screen");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_EDITDESTINATION", "The drawer slides out from the right, over the list, so people can edit an entry without leaving the list. The Add button opens new entries there too.");
define("_AM_FORMULIZE_SCREEN_LOE_VIEWENTRYSCREEN", "What screen should be used to display individual entries when users click on them?");
define("_AM_FORMULIZE_SCREEN_LOE_VIEWENTRYSCREEN_DEFAULT", "Use the default version of this form");
define("_AM_FORMULIZE_SCREEN_LOE_VIEWENTRYPAGEWORKS", "Pageworks page");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE", "How should the width of the columns in the list be determined?");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE_NATURAL", "Natural sizing - each column is sized to fit its content<br>");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE_FULL", "Full width - the table expands to fill the available space<br>");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE_FIT", "Fit to the screen - the columns share the space available, and text wraps so the list fits without scrolling sideways<br>");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE_FIXED", "Fixed pixel width - every column is the same width, in pixels");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_COLUMNWIDTHMODE", "With natural sizing or a fixed pixel width, if the resulting table is narrower than the space available, it will still appear to extend to the end of that space. Fit to the screen suits lists that people read on their phones. A web address or email that is too long for its column wraps as well.");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTH", "How many pixels wide should each column be?");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_COLUMNWIDTH", "Only applies when 'Fixed pixel width' is selected above.");
define("_AM_FORMULIZE_SCREEN_LOE_TEXTWIDTH", "How many characters of text should be displayed in any cell?");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_TEXTWIDTH", "Set to '0' for no limit.");
define("_AM_FORMULIZE_SCREEN_LOE_USESEARCH", "Should the 'Quicksearch' boxes appear at the top of each column?");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_USESEARCH", "If the 'Quicksearch' boxes are turned off, they will still be available in the Top and Bottom Templates (see below).");
define("_AM_FORMULIZE_SCREEN_LOE_USECHECKBOXES", "Should checkboxes appear to the left of each entry, so that they can be selected by the user?");
define("_AM_FORMULIZE_SCREEN_LOE_UCHDEFAULT", "Yes, show the checkboxes based on the user's permission to delete entries<br>");
define("_AM_FORMULIZE_SCREEN_LOE_UCHALL", "Yes, show the checkboxes on all entries<br>");
define("_AM_FORMULIZE_SCREEN_LOE_UCHNONE", "No, do not show the checkboxes");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_USECHECKBOXES", "If you use a custom List Item Template, this option will control whether the <i>\$selectionCheckbox</i> variable is set for each row in the list.");
define("_AM_FORMULIZE_SCREEN_LOE_USEVIEWENTRYLINKS", "Should the icon to click through to the full entry details appear to the left of each entry?");
define("_AM_FORMULIZE_SCREEN_LOE_USEVIEWENTRYLINKS_PEN", "Yes - use the pen icon");
define("_AM_FORMULIZE_SCREEN_LOE_USEVIEWENTRYLINKS_MAGNIFIER", "Yes - use the magnifying glass icon");
define("_AM_FORMULIZE_SCREEN_LOE_DEDISPLAY_PEN", "Display them when the user clicks a pen icon to activate them");
define("_AM_FORMULIZE_SCREEN_LOE_DEDISPLAY_MAGNIFIER", "Display them when the user clicks a magnifying glass icon to activate them");
define("_AM_FORMULIZE_SCREEN_LOE_HIDDENCOLUMNS", "Select any columns where you would like the current value from each entry to be included in the list as a hidden form element.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_HIDDENCOLUMNS", "This option is useful if you need some text on the screen to be sent back in <i>\$_POST</i> as part of the next page load.  You can use <i>gatherHiddenValue('</i>handle<i>');</i> in a custom button access the values you receive.  Any columns you choose will still be displayed normally in the list, in addition to having the hidden form elements created.");
define("_AM_FORMULIZE_SCREEN_LOE_DECOLUMNS", "Select any columns where you would like the data displayed as a form element, rather than as text:");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_DECOLUMNS", "<b>WARNING:</b> if you are displaying any checkbox elements in the list, then disable the checkboxes to the left of each entry!");
define("_AM_FORMULIZE_SCREEN_LOE_DESAVETEXT", "If you have selected any columns to display as form elements, what text should be used on a 'Submit' button below the list of entries?");
define("_AM_FORMULIZE_SCREEN_LOE_DVMINE", "Entries by the current user");
define("_AM_FORMULIZE_SCREEN_LOE_DVGROUP", "Entries by the current user's group(s)");
define("_AM_FORMULIZE_SCREEN_LOE_DVALL", "Entries by all groups");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTON_SECTION1", "You can change the text on the buttons below.  Also, if you use a custom Top or Bottom Template, these buttons will be available there.");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTON_SECTION2", "You can change the text on the buttons below.  If you use a custom List Item Template, these buttons will not appear on the screen by default, but you can use a custom Top or Bottom Template to specifically include them.");
define("_AM_FORMULIZE_SCREEN_LOE_CONFIG_SECTION1", "The configuration options below have an effect regardless of whether you use a custom List Item Template.");
define("_AM_FORMULIZE_SCREEN_LOE_CONFIG_SECTION2", "Most configuration options below have NO effect if you use a custom List Item Template, except as noted.");
define("_AM_FORMULIZE_SCREEN_LOE_TEMPLATEINTRO", "OPTIONAL - Specify any custom template options for this screen:");
define("_AM_FORMULIZE_SCREEN_LOE_TEMPLATEINTRO2", "<span style=\"font-weight: normal\"><p><b>Top and Bottom Templates</b></p>\n<p>If you specify any PHP code in the Top, Bottom, Open List or Close List Templates, it will be used to control the appearance of the space either above or below the list of entries.</p>\n<p><b>WARNING:</b> if you include any checkbox elements in your templates, turn off the checkboxes that appear on the left side of the list!</p>\n<p>Use this PHP code to setup your preferred layout of buttons, or include custom instructions, etc.</p>\n<p>To include buttons and controls, use these variables:</p>
<table cellpadding=5 border=0>
<tr>
<td>
<ul>
<li>\$addButton</li>
<li>\$addMultiButton</li>
<li>\$addProxyButton</li>
<li>\$exportButton</li>
<li>\$importButton</li>
<li>\$notifButton</li>
<li>\$currentViewList</li>
<li>\$changeColsButton</li>
<li>\$calcButton</li>
<li>\$saveButton (if any columns are displayed as form elements)</li>
</ul>
</td><td>
<ul>
<li>\$advSearchButton</li>
<li>\$cloneButton</li>
<li>\$deleteButton</li>
<li>\$selectAllButton</li>
<li>\$clearSelectButton</li>
<li>\$resetViewButton</li>
<li>\$saveViewButton</li>
<li>\$deleteViewButton</li>
<li>\$pageNavControls (if there is more than one page of entries)</li>
<li>\$globalQuickSearch (to show a search box that looks in all displayed fields at once)</li>
</ul>
</td>
</tr>
</table>
<p>Formulize provides 'Quick Search Boxes' and 'Quick Search Filters', as variables, that you can include however you want in your Top Templates.</p>\n
<ul>
<li>Use quickSearchBox_<i>handle</i> for a box to type a search in, ie: \$quickSearchBox_profile_dept</li>
<li>Use quickSearchFilter_<i>handle</i> for a dropdown filter, ie: \$quickSearchFilter_profile_dept</li>
<li>Use quickSearchNegativeFilter_<i>handle</i> for a dropdown filter that excludes values, ie: \$quickSearchNegativeFilter_profile_dept</li>
<li>Use quickSearchMultiFilter_<i>handle</i> for a search box where the user can type a search term, or pick any number of the values that match it, ie: \$quickSearchMultiFilter_profile_dept</li>
<li>Use quickSearchDateRange_<i>handle</i> for a date range filter (only on Date elements), ie: \$quickSearchDateRange_profile_dept</li>
<li>Use quickSearchMonthCurrentYear_<i>handle</i> for a dropdown of the months of the current year (only on Date elements), ie: \$quickSearchMonthCurrentYear_startdate</li>
<li>Use quickSearchMonthLast12Months_<i>handle</i> for a dropdown of the last twelve months (only on Date elements), ie: \$quickSearchMonthLast12Months_startdate</li>
</ul>
<p><b>Note:</b> you must turn off the Quick Search Boxes at the top of the columns, in the settings for this list, before you can use them in a top template.</p>\n
<p><b>Note:</b> Quick Searches will only work for columns you have included in this screen. If a column would not be visible if the screen loaded normally (without a custom template), then the quicksearch box will not function.</p>\n
<p>For Custom Buttons, use \"\$handle\" where <i>handle</i> is the handle you specified for that button.  You can use \"\$messageText\" to control where the clicked button's message will appear on the screen.  By default, the message appears centred at the top.</p>\n<p>If the current view list is available, you can determine which view was last selected from the list, by checking whether <i>\$The_view_name</i> is true or not.  You can also check <i>\$viewX</i> where X is a number corresponding to the position of the view in the list, 1 through n.  You can use this to put if..else clauses into your template, so it changes depending what view is selected.</p>\n<p><b>List Item Template</b></p>\n<p>If you specify any PHP code for the List Item Template, it will be used to draw in each row of the list.</p>\n<p>You do not need to create a foreach loop or any other loop structure in this template.  The PHP code you specify will be executed inside a loop that runs once for each entry.</p>\n<p>You have full access to Formulize objects, functions, variables and constants in this template, including <i>\$fid</i> for the form ID.  Use \$entry to refer to the current entry in the list.  For example:</p>\n<p style=\"font-family: courier\">&nbsp;&nbsp;&nbsp;getValue(\$entry, \"phonenumber\");</p>\n<p>That code will display the phone number recorded in that entry (assuming \"phonenumber\" is a valid element handle).</p><p>You can use \"\$selectionCheckbox\" to display the special checkbox used to select an entry.</p><p>You can use a special function called \"viewEntryLink\" to create a link to the entry so users can edit it.  This function takes up to three parameters.  The first is the text that will be clickable.  Examples:</p><p style=\"font-family: courier\">&nbsp;&nbsp;&nbsp;print viewEntryLink(\"Click to view this entry\");<br>&nbsp;&nbsp;&nbsp;print viewEntryLink(getValue(\$entry, \"taskname\"));<br>&nbsp;&nbsp;&nbsp;print viewEntryLink(\"&lt;img src='images/button.jpg'&gt;\");</p>
<p>Optionally, you can also specify a specific entry to edit, and also which screen to edit it in.  This is often useful when the dataset contains more than one form (from a relationship), and you are using the <i>internalRecordIds</i> function to identify which entries in the other forms are being included.  Examples:</p><p style=\"font-family: courier\">&nbsp;&nbsp;&nbsp;print viewEntryLink(\"Click to view this entry\", 123); // takes the user to entry 123 in this form<br><br>
&nbsp;&nbsp;&nbsp;\$ids = getEntryIds(\$entry, 12); <br>
&nbsp;&nbsp;&nbsp;foreach(\$ids as \$id) { <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;\$taskname = getValue(\$entry, \"taskname\", \"\", \$id);<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;print viewEntryLink(\$taskname, \$id, 45); <br>
&nbsp;&nbsp;&nbsp;}<br><br>
&nbsp;&nbsp;&nbsp;/*<br>
&nbsp;&nbsp;&nbsp;The above example gets all the ids of the records from form 12<br>
&nbsp;&nbsp;&nbsp;that are part of the current entry (ie: this row).  Form 12 is presumably<br>
&nbsp;&nbsp;&nbsp;a subform in a relationship to the form that this screen belongs to.<br>
&nbsp;&nbsp;&nbsp;Then the code loops through all the ids of the subform entries,<br>
&nbsp;&nbsp;&nbsp;and for each one it gets the value of the task name element in that entry.<br>
&nbsp;&nbsp;&nbsp;Then it makes a clickable link out of the task name, that will send the user<br>
&nbsp;&nbsp;&nbsp;to that subform entry, and will use screen 45 to display the entry (presumably<br>
&nbsp;&nbsp;&nbsp;screen 45 is a regular form screen for form 12).<br>
&nbsp;&nbsp;&nbsp;*/</p>
<p>You can also use <i>viewEntryButton</i> instead of <i>viewEntryLink</i> if you want a clickable button instead of a link.</p>
<p>You can use a special function called \"clickableSortLink\" to create a clickable element on the page, so users can control the sorting order of entries in the list.  This function takes two parameters.  The first is the element handle of the element you want to sort by.  The second is the text or HTML that you want to be clickable.  When the sort is active, a black triangle will appear next to the clickable element.  Examples:</p><p style=\"font-family: courier\">&nbsp;&nbsp;&nbsp;print clickableSortLink(\"last_name\", \"Sort by last name\");<br>&nbsp;&nbsp;&nbsp;print clickableSortLink(\"creation_datetime\", \"&lt;img src='images/clock.jpg'&gt;\");</p>
</span>\n");
define("_AM_FORMULIZE_SCREEN_LOE_TOPTEMPLATE", "Template for the top portion of the page, above the list:");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_TOPTEMPLATE", "You can type PHP code into any or all of the template boxes below.  Code in the <i>Top Template</i> box will replace the default user interface above the list.  Code in the <i>Open List Template</i> box can be used to start a container for the list items. Code in the <i>List Item Template</i> box will be used to draw each entry onto the page. Code in the <i>Close List Template</i> box will be used after the list to close anything you started in the Open List Template. Code in the <i>Bottom Template</i> box will be rendered below the list.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_TOPTEMPLATE3", "You can create different sets of templates for each theme in this installation. The themes correspond to the folders inside the 'themes' folder at the root of the site. The different template sets will be used in conjunction with different themes.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_SEEDTEMPLATES1", "For this theme, this screen is using the default templates found at '");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_SEEDTEMPLATES2", "'.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_SEEDTEMPLATES3", "Customize the Templates");
define("_AM_FORMULIZE_SCREEN_LOE_BOTTOMTEMPLATE", "Template for the bottom portion of the page, below the list:");
define("_AM_FORMULIZE_SCREEN_LOE_LISTTEMPLATE", "Template for each entry in the list portion of the page:");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_LISTTEMPLATE", "If you specify a List Item Template, certain buttons and configuration options mentioned above may be unavailable.");
define("_AM_FORMULIZE_SCREEN_LOE_LISTTEMPLATE_HELPINTRO_FRAMEWORK", "Below is a list of handles for all the form elements in this Relationship.  Use them with the <i>display</i> function.<br><br>Use \"<i>\$entry_id</i>\" to refer to the main form's entry id number.<br><br>Use \"<i>\$form_id</i>\" to refer to the id number of the main form.");
define("_AM_FORMULIZE_SCREEN_LOE_LISTTEMPLATE_HELPINTRO_FORM", "Below is a list of element data handles for all the elements in this form. Use them with the <i>display</i> function.<br><br>Use \"<i>\$entry_id</i>\" to refer to the entry id number.<br><br>Use \"<i>\$form_id</i>\" to refer to the form id number.");

define("_AM_FORMULIZE_SCREEN_LOE_DISPLAY_ONLY_COLUMNS", "Display only these columns");
define("_AM_FORMULIZE_SCREEN_LOE_ADVANCE_VIEW_COLUMNS", "Column");
define("_AM_FORMULIZE_SCREEN_LOE_ADVANCE_VIEW_SEARCH_BY", "Search by this");
define("_AM_FORMULIZE_SCREEN_LOE_ADVANCE_VIEW_SEARCH_TYPE", "Search Interface");
// the search interfaces a column in a list or map screen can have, also offered as the default for each element
define("_AM_FORMULIZE_SEARCH_TYPE_SEARCHBOX", "Search box - type or pick values");
define("_AM_FORMULIZE_SEARCH_TYPE_BOX", "Search box - type only");
define("_AM_FORMULIZE_SEARCH_TYPE_FILTER", "Dropdown list - select value");
define("_AM_FORMULIZE_SEARCH_TYPE_NEGATIVEFILTER", "Dropdown list - exclude value");
define("_AM_FORMULIZE_SEARCH_TYPE_DATERANGE", "Date range");
define("_AM_FORMULIZE_SEARCH_TYPE_TIMERANGE", "Time range");
define("_AM_FORMULIZE_SEARCH_TYPE_MONTHCURRENTYEAR", "Month selection - current year");
define("_AM_FORMULIZE_SEARCH_TYPE_MONTHLAST12MONTHS", "Month selection - last 12 months");
define("_AM_ELE_SEARCHTYPE", "The search interface to use in lists:");
// what each search interface is, shown for the ones an element can have, and in the help beside the choice on list and map screens; the two dropdowns, and the two month selections, share one
define("_AM_ELE_SEARCHTYPE_DESC_SEARCHBOX", "<b>Search box - type or pick values:</b> a box to type a search in, plus checkboxes for the entries that match.");
define("_AM_ELE_SEARCHTYPE_DESC_BOX", "<b>Search box - type only:</b> a box to type a search in, without the list of checkboxes.");
define("_AM_ELE_SEARCHTYPE_DESC_DROPDOWN", "<b>Dropdown List:</b> a list of all available values, choosing one will show (or hide) entries that match.");
define("_AM_ELE_SEARCHTYPE_DESC_DATERANGE", "<b>Date range:</b> a start and an end date, with shortcuts for today, this month, year, etc.");
define("_AM_ELE_SEARCHTYPE_DESC_TIMERANGE", "<b>Time range:</b> a start and an end time, with shortcuts for parts of the day and for times around now.");
define("_AM_ELE_SEARCHTYPE_DESC_MONTH", "<b>Month Selection:</b> a dropdown list of months to show.");
define("_AM_FORMULIZE_SCREEN_LOE_ADVANCE_VIEW_SORT_BY", "Sort by this");
define("_AM_FORMULIZE_SCREEN_LOE_ADVANCE_VIEW_DELETE_COLUMN", "Remove column");
define("_AM_FORMULIZE_SCREEN_LOE_ADVANCE_VIEW_DESCRIPTION", "If you add columns here this will become the default view. The 'search by this' and 'sort by this' are optional fields");
define("_AM_FORMULIZE_SCREEN_LOE_VIEW_DATA_TO_DISPLAY_HEADER", "How entries should be displayed?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_ADVANCE_VIEW_ADD_COLUMN", "Add Column");

// CUSTOM BUTTONS
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTONINTRO", "Specify any custom buttons for this screen:");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTONINTRO2", "Custom buttons can be added above, below, or inside a list, using the templates (see below).  You must specify what effects each custom button should have.  For instance, a custom button labelled 'Cancel Subscription' might update a form element called 'Subscription end date', and use today's date as the value to put there.");
define("_AM_FORMULIZE_SCREEN_LOE_ADDCUSTOMBUTTON", "Add a new custom button");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON", "Custom button");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_HANDLE", "What handle is used to refer to this button?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_NEW", "New Custom Button");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_BUTTONTEXT", "What text should appear on this button?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_MESSAGETEXT", "What text should appear at the top of the screen after this button is clicked? (Leave blank for no message)");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_POPUPTEXT", "What text should appear in a popup to confirm that the user wants to activate this button? (Leave blank for no popup)");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_GROUPS", "For which groups should this custom button appear?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_INLINE", "Should this button appear once on every line of the list of entries?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_INLINE_DESC", "If no, then the button will be available in the Top and Bottom Templates.  If yes, the button will appear in the list, or will be available in the List Item Template if you use one.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO", "Which entries should be modified when this button is clicked?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_INLINE", "Only the entry on the line where the button is (only works if this button appears on every line)");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_SELECTED", "Only the selected entries (only works if checkboxes are enabled above)");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_ALL", "All entries in this form");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_CODE", "None.  Run custom PHP code for each entry when this button is clicked.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_CODE_ONCE", "None.  Run custom PHP code once for all entries when this button is clicked.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_HTML", "None.  Use PHP to render some HTML wherever this button would appear.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEW", "The button should create a new entry in this form");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEWPERSELECTED", "The button should create a new entry in this form for each checkbox that's checked");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEW_OTHER", "The button should create a new entry in the form '");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEWPERSELECTED_OTHER", "' for each checkbox that's checked");
define("_AM_FORMULIZE_SCREEN_LOE_ADDCUSTOMBUTTON_EFFECT", "Add an effect for this button");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_DELETE", "Delete this button");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT", "Effect number");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_DESC", "Specify the element that should be affected, the action that should be performed on that element, and the value to use.  The value can contain PHP code, including <i>gatherHiddenValue('</i>handle<i>');</i> to retrieve the value of a specific field from a selected entry.  Use hidden elements above to send those values.  To use PHP code, the last line of the value should be <i>\$value = \$something;</i>");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_CODE_DESC", "Enter the PHP code that should be executed when this button is clicked.  You can use the global variable \$formulize_thisEntryId to access the entry ID number of the line on which the button was clicked, of if the button does not appear on each line of the list this PHP code will be run once for each checkbox that was checked, and \$formulize_thisEntryId will contain the ID of a different checkbox each time.  If the button is not inline and no checkboxes were checked, then the code will be run once and \$formulize_thisEntryId will be blank.  You can use <i>gatherHiddenValue('</i>handle<i>');</i> to retrieve the value of a specific field from a selected entry.  Use hidden elements above to send those values.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_CODE_ONCE_DESC", "Enter the PHP code that should be executed when this button is clicked.  You can use the global variable \$formulize_entryIds to access the entry ID numbers that were selected.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_HTML_DESC", "Enter the PHP code that should be executed to render this \"button\".  This is useful in conjunction with the \"appear on every line\" setting, so you can insert some HTML into a column of the list.  Use <i>getValue(\$entry, \$handle);</i> to include the value of any field form the current entry.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_DELETE", "Delete this effect");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ELEMENT", "Affect which element?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION", "Perform what action?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_VALUE", "Use what value?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_REPLACE", "Replace the current value with the specified value");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_REMOVE", "Remove the specified value from the current value");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_APPEND", "Append the specified value to the end of the current value");

define("_AM_FORMULIZE_SCREEN_TEMPLATE_DESC_TEMPLATE", "Enter Smarty html template code here. Use the <{ }> for the Smarty tags (not { } like normal). Important: while editing template code, enable the option to bypass the template cache in <a href='".XOOPS_URL."/modules/formulize/admin/ui.php?page=settings&view=advanced' target='_blank'>Advanced site settings</a> so changes take effect immediately.");
define("_AM_FORMULIZE_SCREEN_TEMPLATE_DESC_CUSTOM_CODE", "Enter PHP code here. Any variables defined in this code will be available in the Smarty template.");


define("_AM_FORMULIZE_CLONING_TITLE", "Cloning options");
define("_AM_FORMULIZE_CLONING_FOUND_ELEMENTS", "After cloning, the following linked selectboxes in this form can be relinked to source elements in these other recently cloned forms:");
define("_AM_FORMULIZE_CLONING_CANBELINKEDTO", "can be linked to:");
define("_AM_FORMULIZE_CLONING_NOCHANGE", "keep it linked to its current source");

define("_AM_FORMULIZE_USE_DEFAULT_WHEN_BLANK", "Show the default value for this element:");
define("_AM_FORMULIZE_USE_DEFAULT_WHEN_BLANK_DESC", "For example, showing defaults when the saved value is blank can be useful on multipage forms, if later pages have elements which should still use the default value, even though the user has saved the entry after the first page.<br><b>Note</b> that required elements are always treated as if this option is turned on regardless, since required elements should never have empty/blank values.");
define("_AM_FORMULIZE_USE_DEFAULT_WHEN_BLANK_ONLY_NEW", "Only for new entries");
define("_AM_FORMULIZE_USE_DEFAULT_WHEN_BLANK_ALL_WHEN_BLANK", "For any entry, when the saved value is blank");

define("_AM_FORMULIZE_USE_DYNAMIC_DEFAULT", "The default value for this element should be dynamic, based on a value in another form:");
define("_AM_FORMULIZE_DYNAMIC_DEFAULT_LABEL", "The element to get the default value from:");
define("_AM_FORMULIZE_USE_DYNAMIC_DEFAULT_DESC", "Use the filter options to isolate a specific entry in the other form. Dynamic { } references are possible for referring to the values of elements in this form. ie: <i>Type = {form_typeelement}</i> will cause the default value for this element, to be the value of the selected source element in the entry in the source form, where the <i>Type</i> element matches the value of the <i>form_typeelement</i> element in this form.");
define("_AM_FORMULIZE_USE_DYNAMIC_DEFAULT_BLANK", "Select an element and then save, to get filter options for isolating a single entry in the selected form.");


define("_AM_FORMULIZE_SCREEN_CAL_DESC_TOPTEMPLATE", "You can type PHP code into either or both of the template boxes below.  Code in the <i>top template</i> box will be rendered above the calendar.  Code in the <i>bottom template</i> box will be rendered below the calendar.");
define("_AM_FORMULIZE_SCREEN_CAL_DESC_TOPTEMPLATE2", "You can use <i>\$quickSearch</i> and <i>\$quickFilter</i> variables in the template to display search boxes and filters, ie: \$quickSearchelement_handle. The list of available element handles is available below the top template.");
//template screen
define("_AM_FORM_SCREEN_TEMPLATES_OPTIONS","Options");
define("_AM_FORMULIZE_SCREEN_TEMPLATE_SAVEBUTTONTEXT", "Text for the 'Save' button: ");
define("_AM_FORMULIZE_SCREEN_TEMPLATE_DONEBUTTONTEXT", "Text for the 'Close' button: ");
define("_AM_FORMULIZE_SCREEN_TEMPLATE_DONEDEST", "The URL that users should be directed to when leaving the page (Optional, Formulize will set this automatically when the page is displayed, based on where the user came from, and will return them to that page after. Form submissions are saved when leaving the page.)");
define("_AM_FORMULIZE_SCREEN_TEMPLATE_HELP", "All variables defined in the custom code below will be available in the template by using <{\$variableName}>, and you can also use <{\$saveButton}> to position the a button that triggers saving of any form elements, and <{\$doneButton}> to position a button that triggers saving and will redirect the user to the done destination. Button text and the done destination can be set in the 'Options' tab.");
define("_AM_FORMULIZE_SCREEN_TEMPLATE_VIEWENTRYSCREEN", "If you use the <i>viewEntryLink</i> or <i>viewEntryButton</i> functions, which screen should be used to display the entries?");

define("_AM_FORMULIZE_EXPLODE_COLUMNS_ON_EXPORT", "How should values in this element be handled when exporting to spreadsheet?");
define("_AM_FORMULIZE_EXPLODE_COLUMNS_ON_EXPORT_OFF", "Show as a comma separated list inside one cell");
define("_AM_FORMULIZE_EXPLODE_COLUMNS_ON_EXPORT_ON", "Show one column per option in this element, and use the following values in the cells:");
define("_AM_FORMULIZE_EXPORTOPTIONS_HASVALUE", "Value to show if an option is selected:");
define("_AM_FORMULIZE_EXPORTOPTIONS_DOESNOTEHAVEVALUE", "Value to show if an option is NOT selected:");

define("_AM_FORMULIZE_FORM_SCREEN_TITLE", "%s Form");
define("_AM_FORMULIZE_LIST_SCREEN_TITLE", "%s List");

define("_AM_FORMULIZE_ADMINISTRATION", "Administration");

define("_AM_FORMULIZE_SUBFORM_SORTDEFAULT", "Creation order");
define("_AM_FORMULIZE_SUBFORM_FILTERDEFAULT", "No filter");

define("_AM_ELE_CLONE_TO_FORM", "Clone this element into which form?");
define("_AM_ELE_CLONE_TO_FORM_THISFORM", "This form");
define("_AM_ELE_CLONE_TO_FORM_BUTTON", "Clone");

define("_AM_FORMULIZE_ADD_USER", "Add User");
define("_AM_FORMULIZE_ADD_GROUP", "Add Group");

// Entry group selector widget (EGS) and entry group permission panel
define('_AM_EGS_NO_GROUPS_FOUND', 'No groups found');
define('_AM_EGS_SHOW_SELECTED', 'Show these groups');
define('_AM_EGS_SEARCH_PLACEHOLDER', 'Search by name...');
define('_AM_ENTRY_GROUP_NOTICE', 'Disabled permissions are inherited from the template for all %s. You cannot change them, but you can set additional permissions.');
define('_AM_ENTRY_GROUP_CONDITIONS_LABEL', 'Visibility conditions:');

define("_AM_FORMULIZE_SELFREF_SUBFORM", "%s (this form - self reference - experimental)"); // %s is the title of the form

// Screen settings page (templates/admin/screen_settings.html)
define("_AM_SCREEN_SETTINGS_LEGEND", "Settings for the Screen:");
define("_AM_SCREEN_SETTINGS_NAME", "Name of the screen:");
define("_AM_SCREEN_SETTINGS_HANDLE", "Handle for the screen:");
define("_AM_SCREEN_SETTINGS_HANDLE_DESC", "Handles are a way to refer to the screen in any code you write.");
define("_AM_SCREEN_SETTINGS_KIND", "What kind of screen is this:");
define("_AM_SCREEN_SETTINGS_KIND_LIST", "List");
define("_AM_SCREEN_SETTINGS_KIND_FORM", "Form");
define("_AM_SCREEN_SETTINGS_KIND_TEMPLATE", "Template");
define("_AM_SCREEN_SETTINGS_KIND_CALENDAR", "Calendar");
define("_AM_SCREEN_SETTINGS_KIND_MAP", "Map");
define("_AM_SCREEN_SETTINGS_KIND_LEGACYFORM", "Legacy form");
define("_AM_SCREEN_APPEARANCE", "Appearance");
define("_AM_SCREEN_APPEARANCE_OPTIONS", "Options");
define("_AM_SCREEN_APPEARANCE_LOOK_LEGEND", "Look and page width");
define("_AM_SCREEN_APPEARANCE_LOOK", "Look");
define("_AM_SCREEN_APPEARANCE_LOOK_SITE", "%s (active Look for site)");
define("_AM_SCREEN_APPEARANCE_LOOK_DESC", "The logo, colours, fonts and sizes this screen is shown with. Looks are made and managed on the Looks tab of the Appearance page.");
define("_AM_SCREEN_APPEARANCE_LOOK_EDIT", "Edit this Look (it changes everywhere the Look is used, not just this screen)");
define("_AM_SCREEN_APPEARANCE_WIDTH", "Page width");
define("_AM_SCREEN_APPEARANCE_WIDTH_LOOK", "Defined by the Look");
define("_AM_SCREEN_APPEARANCE_WIDTH_FULL", "Use full screen width");
define("_AM_SCREEN_APPEARANCE_WIDTH_DESC", "How wide this screen can get on a large screen. A list often needs the full width for its columns.");
define("_AM_SCREEN_APPEARANCE_NOTHEME", "The site's theme doesn't use Looks or a page width, so there is nothing to choose here.");
define("_AM_SCREEN_APPEARANCE_INTRO", "Introductory text");
define("_AM_SCREEN_APPEARANCE_INTRO_DESC", "Shown above the screen's content: instructions, or anything else people should read first. Leave it empty for none. If you have changed this screen's templates, put <code>\$introductoryText</code> in a template where you want it to appear. To lay it out with <a href='".XOOPS_URL."/modules/formulize/styleguide.php' target='_blank'>Formulize UI</a> classes, such as a callout, choose Edit as code at the end of the editor's toolbar: the rich text editor keeps its own formatting, not classes.");
define("_AM_SCREEN_APPEARANCE_INTRO_CODE", "Edit as code");
define("_AM_SCREEN_APPEARANCE_INTRO_RICH", "Edit as rich text");
define("_AM_SCREEN_APPEARANCE_INTRO_TORICH_CONFIRM", "The rich text editor may change or remove some of the code, such as classes, styles and some tags. Switch to rich text anyway?");

define("_AM_SCREEN_SETTINGS_URLS_LEGEND", "URL for this screen");
define("_AM_SCREEN_SETTINGS_URL_ALT", "Page address:");
define("_AM_SCREEN_SETTINGS_URL_ALTERNATE_ELEMENT", "Identify entries based on their value in this element:");
// %s is the number that was typed
define("_AM_SCREEN_SETTINGS_URL_ALTERNATE_NUMERIC", "The alternate URL was not changed to \"%s\". It can't be only a number, because screens can already be reached at their id number.");

define("_AM_SCREEN_SETTINGS_PHP_LEGEND", "PHP code for including this screen elsewhere on this server");
define("_AM_SCREEN_SETTINGS_PHP_DESC", "You can embed this screen in any PHP application or web page that is running on the same web server.");
define("_AM_SCREEN_SETTINGS_PHP_DESC2", "Use this snippet of PHP code to include it:");

define("_AM_SCREEN_SETTINGS_TOKEN_LEGEND", "Should this screen use an anti-CSRF security token");
define("_AM_SCREEN_SETTINGS_TOKEN_DESC", "The security token is a defense against cross-site request forgery attacks.");

define("_AM_SCREEN_SETTINGS_PASSCODE_LEGEND", "Do Anonymous Users need a passcode to access this screen?");
define("_AM_SCREEN_SETTINGS_PASSCODE_NO", "No, only permission to view the form");
define("_AM_SCREEN_SETTINGS_PASSCODE_YES", "Yes, plus permission to view the form");
define("_AM_SCREEN_SETTINGS_PASSCODE_DESC", "Passcodes are saved with any data a user enters into a form, and are used as a filter when viewing data. This allows anonymous users to interact with only certain data, and if passcodes are given out per-user, then having a passcode is like having a 'throwaway' account.");
define("_AM_SCREEN_SETTINGS_PASSCODE_VALIDCODES", "Valid Codes");
define("_AM_SCREEN_SETTINGS_PASSCODE_ACTIVE", "Active");
define("_AM_SCREEN_SETTINGS_PASSCODE_EXPIRED", "Expired");
define("_AM_SCREEN_SETTINGS_PASSCODE_AUTOEXPIRE", "Auto-expire on:");
define("_AM_SCREEN_SETTINGS_PASSCODE_DELETE", "delete");
define("_AM_SCREEN_SETTINGS_PASSCODE_ADDEXISTING", "Add a passcode from another screen:");
define("_AM_SCREEN_SETTINGS_PASSCODE_ADDNEW", "Add a new passcode:");
define("_AM_SCREEN_SETTINGS_PASSCODE_NOTE", "Optional Note");
define("_AM_SCREEN_SETTINGS_PASSCODE_ADD", "Add");

define("_AM_SCREEN_SETTINGS_EMBED_LEGEND", "Embedding this screen in another website");
define("_AM_SCREEN_SETTINGS_EMBED_OFF", "Embedding is turned off for this site, so no website can show this screen in a frame. Turn it on under Settings &rarr; Advanced &rarr; Embedding in other websites, and this setting becomes available.");
define("_AM_SCREEN_SETTINGS_EMBED_ORIGINS", "Websites that can embed this screen");
define("_AM_SCREEN_SETTINGS_EMBED_ORIGINS_DESC", "One website per line. Site-wide websites are always allowed. See <a href='https://formulize.org/developers/embedding_screens/' target='_blank'>formulize.org/developers/embedding_screens</a> for the details.");
define("_AM_SCREEN_SETTINGS_EMBED_CODE", "Code for the other website's page");
define("_AM_SCREEN_SETTINGS_EMBED_CODE_ADDRESS_DESC", "Replace <code>%1\$s</code> in both places. Use <code>%2\$s</code> if you only need anonymous users to access the screen. Use a proxy address for Formulize to support logged in users, see <a href='https://formulize.org/documentation/embedding_screens/' target='_blank'>embedding screens documentation on formulize.org</a>.");
define("_AM_SCREEN_SETTINGS_CODE_COPY", "Copy");
define("_AM_SCREEN_SETTINGS_CODE_COPIED", "Copied");

// Website address lists, and the embedding settings that use them
// (formulize_originSettingWarningHtml() in modules/formulize/include/functions.php)
define("_AM_ORIGINS_UNREADABLE_ONE", "This entry is being ignored, because it cannot be read as a website address:");
define("_AM_ORIGINS_UNREADABLE_MANY", "These entries are being ignored, because they cannot be read as website addresses:");
define("_AM_ORIGINS_UNREADABLE_HELP", "Write each website on its own line, as a domain such as <i>www.example.com</i>, or with a scheme, <i>https://www.example.com</i>.");
define("_AM_ORIGINS_UNUSABLE_ONE", "This entry is a website address, but it cannot be used here:");
define("_AM_ORIGINS_UNUSABLE_MANY", "These entries are website addresses, but they cannot be used here:");
define("_AM_ORIGINS_UNUSABLE_HELP", "A single <code>*</code> means every website, which embedding does not accept: leaving the list empty already means no website may embed this. Only <i>http</i> and <i>https</i> addresses can be used, because those are the only ones a page can be framed over.");
define("_AM_ORIGINS_KEPT", "Everything has been kept exactly as you wrote it, so you can correct it. Everything else in the list is in use.");

define("_AM_EMBED_CODE_DEFAULT_TITLE", "Form");

// The Menu tab: the order of the top level of the menu, and the links beside the applications
// (admin/site_menu.php, templates/admin/site_menu.html and admin/save/site_menu_save.php)
define("_AM_SITEMENU_TAB", "Menu");
define("_AM_SITEMENU_TITLE", "The menu");
define("_AM_SITEMENU_INTRO", "Put the applications in the order you want them in the menu, and add links of their own beside them. Drag an item by its handle, or press Tab to reach the handle and use the arrow keys. Then save your changes.");
define("_AM_SITEMENU_ADD_TITLE", "Add a link to the menu");
define("_AM_SITEMENU_ADD_HELP", "The link goes at the end of the menu. Once it's added, drag it to where you want it.");
define("_AM_SITEMENU_ADD_BUTTON", "Add the link");
define("_AM_SITEMENU_FIELD_TEXT", "Text for this link");
define("_AM_SITEMENU_FIELD_TEXT_HELP", "Leave it blank to use the name of the form or screen.");
define("_AM_SITEMENU_FIELD_TARGET", "This link goes to");
define("_AM_SITEMENU_TARGET_CHOOSE", "Choose a form or screen");
define("_AM_SITEMENU_KIND_SCREEN", "A form or screen");
define("_AM_SITEMENU_KIND_URL", "A URL");
define("_AM_SITEMENU_FIELD_SCREEN", "Form or screen");
define("_AM_SITEMENU_FIELD_URL", "URL");
define("_AM_SITEMENU_FIELD_URL_HELP", "A full address, such as https://www.example.com. For a screen or form on this site, you can write sid= or fid= and its number.");
define("_AM_SITEMENU_FIELD_NOTE", "A note for this link");
define("_AM_SITEMENU_FIELD_NOTE_HELP", "For admins. It isn't shown in the menu.");
define("_AM_SITEMENU_FIELD_GROUPS", "Show this link to these groups");
define("_AM_SITEMENU_FIELD_LANDING", "Send these groups to this link right after they log in");
define("_AM_SITEMENU_FIELD_LANDING_HELP", "Only groups that can see the link are sent to it, and only if Formulize is their start page, under <a href='%s' target='_blank'>General Settings</a>. When a group is sent to more than one link, it goes to the first one in the menu.");
define("_AM_SITEMENU_FORM_BASED", "Form-based group");
define("_AM_GROUPS_REGULAR", "Regular groups");
define("_AM_GROUPS_FORM_BASED", "Form-based groups");
define("_AM_PERMISSIONS_GROUPSCOPE_TEMPLATE_GROUP", "%s (%s groups)");
define("_AM_PERMISSIONS_GROUPSCOPE_TEMPLATE_GROUP_ONE", "%s (1 group)");
define("_AM_SITEMENU_LIST_TITLE", "What's in the menu");
define("_AM_SITEMENU_HOME_DESC", "The link at the top of the menu. It can go to the page that shows the Activity Lists and all the menu links for each application, or to a form or screen of your choice.");
define("_AM_SITEMENU_HOME_ALL_APPLICATIONS", "All Applications (with activity lists)"); // the page the link goes to unless another is chosen, in a list of forms and screens
define("_AM_SITEMENU_HOME_TARGET_HELP", "People also start here when they log in, unless one of their groups has a start page. Anyone who can't see the form or screen you choose goes to All Applications. While the link is hidden, this doesn't apply, and people start on All Applications.");
define("_AM_SITEMENU_HOME_SHOW", "Show this link in the menu");
define("_AM_SITEMENU_HOME_HIDDEN", "Hidden, so it isn't in the menu");
define("_AM_SITEMENU_HOME_NOT_SAVED", "The changes to the first link in the menu couldn't be saved.");
define("_AM_SITEMENU_MOVE", "Move %s"); // %s is the name of an application or link
define("_AM_SITEMENU_MOVED", "Moved %1\$s to position %2\$s of %3\$s"); // %1$s is its name, %2$s its new position, %3$s how many items there are
define("_AM_SITEMENU_KIND_APP", "Application");
define("_AM_SITEMENU_KIND_LINK", "Link");
define("_AM_SITEMENU_LINK_COUNT_ONE", "1 link");
define("_AM_SITEMENU_LINK_COUNT", "%s links");
define("_AM_SITEMENU_NO_LINKS", "No links, so it isn't in the menu");
define("_AM_SITEMENU_GOES_TO", "Goes to %s");
define("_AM_SITEMENU_SEEN_BY", "Shown to %s"); // %s is a list of group names
define("_AM_SITEMENU_SEEN_BY_NOBODY", "Not shown to any group");
define("_AM_SITEMENU_APP_LINKS_ELSEWHERE", "The links in it are added, changed and put in order on its Menu Entries tab.");
define("_AM_SITEMENU_MANAGE", "Manage this application's menu entries");
define("_AM_SITEMENU_MANAGE_NOAPP", "Manage these menu entries");
define("_AM_SITEMENU_DELETE", "Delete this link");
define("_AM_SITEMENU_EMPTY", "There are no applications or links yet.");
define("_AM_SITEMENU_ORDER_NOT_SAVED", "The menu changed since this page was loaded, so the new order wasn't saved. The page will show the menu as it is now. Put it in order again, and save your changes.");
// Saving the menu, on the Menu tab or an application's Menu Entries tab, when the database could not store every change, so none was kept
define("_AM_MENU_NOT_SAVED", "The menu couldn't be saved, so nothing in it was changed. The page will show the menu as it is now. Make your changes again, and save them.");
define("_AM_SITEMENU_JS_NEEDS_TARGET", "Choose the form or screen that %s goes to, then save your changes."); // %s is the link's name
define("_AM_SITEMENU_JS_NEEDS_URL", "Type the URL that %s goes to, then save your changes."); // %s is the link's name
define("_AM_SITEMENU_JS_NEW_LINK", "the new link");
define("_AM_SITEMENU_JS_DELETE_CONFIRM", "Delete the link \"%s\" from the menu?");
// Changing the site's theme, and the Templates tab for each theme
define("_AM_FORMULIZE_SITE_THEME_NOT_INSTALLED", "The %s theme isn't installed, so the site can't use it.");
define("_AM_FORMULIZE_SITE_THEME_NOT_SAVED", "The theme settings could not be saved. Try again on Admin > Appearance > Settings.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_COPY_FROM", "Copy this screen's templates from %s");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_COPY_DESC", "This screen has templates of its own in another theme. You can start from a copy of them. They keep that theme's markup, which this theme may not style completely.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_COPY_FAILED", "The screen's templates could not be copied from the %s theme. Check that the web server can write to the modules/formulize/templates/screens folder.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_NOT_SITE_THEME", "Your site uses %1\$s. These are this screen's %2\$s templates, which are only used where %2\$s is the theme.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_ONLY_VARIABLES", "This screen still has variable templates of its own, on the Variables tab. Once you've emptied them all and saved, you can customize the templates again.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_NOT_ALLOWED", "You don't have permission to change this screen's templates, or its form is locked, so nothing was changed.");
// The Variables tab, for a screen's own variable templates
define("_AM_FORMULIZE_SCREEN_VARIABLES", "Variables");
define("_AM_FORMULIZE_SCREEN_VARIABLES_THEME", "These are this screen's variable templates in the %s theme. They draw parts of the screen, such as the page numbers. You choose the theme on the Templates tab.");
define("_AM_FORMULIZE_SCREEN_VARIABLES_EMPTY", "Empty a box and save, and that part of the screen goes back to the default.");
define("_AM_FORMULIZE_SCREEN_VARIABLES_SAVE_FAILED", "These variable templates could not be saved: %s. Check that the web server can write to the modules/formulize/templates/screens folder.");

// The update page
define("_AM_FORMULIZE_UPDATE_TOKEN_FAILED", "The update didn't run, because the page had expired. Nothing has changed.");
define("_AM_FORMULIZE_UPDATE_TOKEN_RETRY", "Go back to the update page");
define("_AM_FORMULIZE_CODE_FILES_MISSING_TITLE", "Code files are missing");
// followed by a list of element handles, then _AM_FORMULIZE_CODE_FILES_MISSING_FIX
define("_AM_FORMULIZE_CODE_FILES_MISSING", "These elements keep their content in files in the modules/formulize/code folder, but none of their files is there:");
define("_AM_FORMULIZE_CODE_FILES_MISSING_FIX", "The folder may have been emptied, or not copied when the site was moved or restored. Updating Formulize won't bring the files back. Restore the folder from a backup, or enter the content again on each element's admin page. Until then, these elements have no content, and the code of forms and screens may be missing too.");

// The 8.30 update's questions about Lyris
define("_AM_FORMULIZE_LYRIS_TITLE", "Update Formulize");
define("_AM_FORMULIZE_LYRIS_UPDATE_BUTTON", "Start the theme update");
define("_AM_FORMULIZE_LYRIS_INTRO", "Formulize now comes with a new theme, Lyris. Before the update runs, you can choose whether your site switches to it. Nothing changes until you click <b>Update Formulize now</b> at the end.");
define("_AM_FORMULIZE_LYRIS_STEP_THEME", "Formulize has a new theme");
define("_AM_FORMULIZE_LYRIS_STEP_THEME_INTRO", "Lyris is the new standard theme. It works well on phones, opens entries in a drawer beside the list, and its colours, fonts and logo can all be set in Appearance. %s will still work, and you can switch at any time.");
define("_AM_FORMULIZE_LYRIS_PREVIEW_CURRENT", "%s, the theme your site uses now");
define("_AM_FORMULIZE_LYRIS_PREVIEW_NONE", "Your site's theme, %s, has no sample screens to show beside Lyris's.");
define("_AM_FORMULIZE_LYRIS_PREVIEW_LYRIS", "Lyris, the new theme");
define("_AM_FORMULIZE_LYRIS_PREVIEW_SHOW", "Show:");
define("_AM_FORMULIZE_LYRIS_CHOICE_LEGEND", "What would you like to do?");
define("_AM_FORMULIZE_LYRIS_CHOICE_SWITCH", "Switch my site to Lyris");
define("_AM_FORMULIZE_LYRIS_CHOICE_SWITCH_DESC", "Everyone sees the site in Lyris.");
define("_AM_FORMULIZE_LYRIS_CHOICE_TRY", "Try Lyris myself first");
define("_AM_FORMULIZE_LYRIS_CHOICE_TRY_DESC", "Webmasters see the site in Lyris, and everyone else still sees %s, until you switch the site.");
define("_AM_FORMULIZE_LYRIS_CHOICE_KEEP", "Keep %s for now");
define("_AM_FORMULIZE_LYRIS_CHOICE_KEEP_DESC", "The site stays as it is. You can switch later.");
define("_AM_FORMULIZE_LYRIS_CHOICE_REQUIRED", "Choose one of these to go on.");
define("_AM_FORMULIZE_LYRIS_STEP_LOOK", "How Lyris looks");
define("_AM_FORMULIZE_LYRIS_STEP_LOOK_INTRO", "Choose the look Lyris starts with: its colours and fonts.");
define("_AM_FORMULIZE_LYRIS_LOOK_LEGEND", "Looks");
define("_AM_FORMULIZE_LYRIS_LOOK_PREVIOUS", "Previous look");
define("_AM_FORMULIZE_LYRIS_LOOK_NEXT", "Next look");
define("_AM_FORMULIZE_LYRIS_USE_LOGO", "Lyris will show your current logo:");
define("_AM_FORMULIZE_LYRIS_USE_ICON", "Lyris will show your current browser icon:");
define("_AM_FORMULIZE_LYRIS_USE_LOGO_AND_ICON", "Lyris will show your current logo and browser icon:");
define("_AM_FORMULIZE_LYRIS_USE_ICON_ALT", "Your current browser icon");
define("_AM_FORMULIZE_LYRIS_USE_LOGO_ALT", "Your current logo");
define("_AM_FORMULIZE_LYRIS_STEP_LOOK_LATER", "You can change the look and the logo any time, in Appearance.");
define("_AM_FORMULIZE_LYRIS_STEP_SETTINGS", "Lyris's screen settings");
define("_AM_FORMULIZE_LYRIS_STEP_SETTINGS_INTRO", "New screens start with these settings in Lyris. These screens still have the settings they started with in their theme, and you can switch them to Lyris's. The drawer works in any theme.");
define("_AM_FORMULIZE_LYRIS_STEP_SETTINGS_LATER", "Unchecked screens keep the settings they have. You can change any screen's settings later.");
define("_AM_FORMULIZE_LYRIS_STEP_TEMPLATES", "Screens with their own templates");
define("_AM_FORMULIZE_LYRIS_STEP_TEMPLATES_INTRO", "These screens have templates that were changed from the standard ones. Checked screens will have their templates copied to the Lyris theme: the changed ones, and the old theme's standard templates for the rest, so the screen works as it did. Unchecked screens will use Lyris's standard templates instead. Old templates may not look right in the new theme.");
define("_AM_FORMULIZE_LYRIS_TEMPLATES_CHANGED", "Changed: %s");
define("_AM_FORMULIZE_LYRIS_SELECT_ALL", "Select all");
define("_AM_FORMULIZE_LYRIS_SELECT_NONE", "Select none");
define("_AM_FORMULIZE_LYRIS_STEP_TEMPLATES_LATER", "Any screen's templates can be copied later, on its Templates tab.");
define("_AM_FORMULIZE_LYRIS_STEP_SUMMARY", "Ready to update");
define("_AM_FORMULIZE_LYRIS_STEP_SUMMARY_INTRO", "The update will make these changes:");
define("_AM_FORMULIZE_LYRIS_STEP_SUMMARY_KEEP", "The theme stays as it is, so the update makes no changes to how your site looks or works.");
define("_AM_FORMULIZE_LYRIS_STEP_SUMMARY_BACKUP", "The update makes changes to your database and files. Back up your site before you go on.");
define("_AM_FORMULIZE_LYRIS_AFTER_TITLE", "After the update");
define("_AM_FORMULIZE_LYRIS_AFTER_SWITCH", "Look around your site in Lyris. Check the screens that have custom templates, and change your look in Appearance > Looks if you want to. To switch back, go to Appearance > Settings.");
define("_AM_FORMULIZE_LYRIS_AFTER_TRY", "Look around your site in Lyris. Everyone else still sees %s. When you're ready, set the default theme to Lyris in Appearance > Settings.");
define("_AM_FORMULIZE_LYRIS_AFTER_KEEP", "To switch to Lyris later, go to Appearance > Settings. To try it first, change only the admin theme there.");
define("_AM_FORMULIZE_LYRIS_SCREEN_WHERE", "%1\$s: %2\$s"); // %1$s is the application, %2$s is the form

// The labels for Lyris's screen settings, offered in the update. A setting is offered only if it has a label here,
// for its value (..._<TYPE>_<SETTING>_<VALUE>), or for any value, with the value in %s (..._<TYPE>_<SETTING>)
define("_AM_FORMULIZE_LYRIS_SETTING_LISTOFENTRIES_EDITDESTINATION_DRAWER", "Open entries in the drawer");
define("_AM_FORMULIZE_LYRIS_SETTING_LISTOFENTRIES_USESEARCH_2", "Hide the search boxes until they're opened");
define("_AM_FORMULIZE_LYRIS_SETTING_LISTOFENTRIES_ENTRIESPERPAGE", "Show %s entries per page");
define("_AM_FORMULIZE_LYRIS_SETTING_MULTIPAGE_DISPLAYCOLUMNS_1", "Put labels above fields");

// What the update did, in its results
define("_AM_FORMULIZE_LYRIS_APPLY_NO_LYRIS", "The Lyris theme isn't installed, so nothing was changed about it.");
define("_AM_FORMULIZE_LYRIS_APPLY_TEMPLATES_DONE", "Copied the templates of %s screens for Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_TEMPLATES_DONE_ONE", "Copied the templates of 1 screen for Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_TEMPLATES_FAILED", "Could not copy the templates of the screen \"%1\$s\" from the %2\$s theme. Check that the web server can write to the modules/formulize/templates/screens folder, and run the update again.");
define("_AM_FORMULIZE_LYRIS_APPLY_SETTINGS_DONE", "Gave %s screens Lyris's screen settings.");
define("_AM_FORMULIZE_LYRIS_APPLY_SETTINGS_DONE_ONE", "Gave 1 screen Lyris's screen settings.");
define("_AM_FORMULIZE_LYRIS_APPLY_SETTINGS_FAILED", "Could not change the settings of the screen \"%s\". Run the update again.");
define("_AM_FORMULIZE_LYRIS_APPLY_IMAGES_DONE", "Lyris now shows the logo and browser icon you brought along.");
define("_AM_FORMULIZE_LYRIS_APPLY_SCREENS_FAILED", "Could not set every screen's theme to Lyris. Run the update again.");
define("_AM_FORMULIZE_LYRIS_APPLY_SWITCHED", "Your site now uses Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_ADMIN_SWITCHED", "Webmasters now see the site in Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_NOTHING_CHOSEN", "Nothing was changed about the theme. A webmaster can switch to Lyris in Appearance > Settings.");

// What to do after the update
define("_AM_FORMULIZE_LYRIS_NEXT_TITLE", "What to do next");
define("_AM_FORMULIZE_LYRIS_NEXT_SWITCHED_LOOK", "<a href='%s'>Look around your site</a> in Lyris.");
define("_AM_FORMULIZE_LYRIS_NEXT_SWITCHED_TEMPLATES", "These screens have custom templates that weren't copied, so they use Lyris's standard templates. You can copy them on each screen's Templates tab:");
define("_AM_FORMULIZE_LYRIS_NEXT_LOOKS", "Change Lyris's colours, fonts and logo in <a href='%s'>Appearance > Looks</a>.");
define("_AM_FORMULIZE_LYRIS_NEXT_SWITCHED_BACK", "To switch back to %1\$s, change the default theme and the admin theme in <a href='%2\$s'>Appearance > Settings</a>.");
define("_AM_FORMULIZE_LYRIS_NEXT_TRY", "Webmasters now see the site in Lyris, and everyone else still sees %s.");
define("_AM_FORMULIZE_LYRIS_NEXT_TRY_READY", "When you're ready, set the default theme to Lyris in <a href='%s'>Appearance > Settings</a>.");
define("_AM_FORMULIZE_LYRIS_NEXT_KEEP", "To switch to Lyris later, change the default theme and the admin theme in <a href='%s'>Appearance > Settings</a>. To try it first, change only the admin theme.");
define("_AM_FORMULIZE_LYRIS_NEXT_KEEP_TEMPLATES", "You can prepare templates for Lyris ahead of time, on any screen's Templates tab.");
define("_AM_FORMULIZE_LYRIS_NEXT_DOCS", "Read more about <a href='%s' target='_blank'>switching to Lyris</a>.");

// The questions about Lyris on Appearance > Settings, the first time the site's theme is changed to Lyris there
define("_AM_FORMULIZE_LYRIS_SWITCH_TITLE", "Switch to Lyris");
define("_AM_FORMULIZE_LYRIS_SWITCH_INTRO", "Lyris hasn't been your site's theme before, so first choose how it starts. Nothing changes until you click <b>Switch to Lyris</b> at the end.");
define("_AM_FORMULIZE_LYRIS_SWITCH_SUMMARY", "Ready to switch");
define("_AM_FORMULIZE_LYRIS_SWITCH_SUMMARY_INTRO", "Switching will make these changes:");
define("_AM_FORMULIZE_LYRIS_SWITCH_SUMMARY_BACKUP", "Copying templates and changing screen settings can't be undone here. If you might want to go back to how your screens are now, back up your site before you go on.");
define("_AM_FORMULIZE_LYRIS_SWITCH_AFTER_TITLE", "After switching");
define("_AM_FORMULIZE_LYRIS_SWITCH_PLAIN", "Switch without these changes");
define("_AM_FORMULIZE_LYRIS_SWITCH_BUTTON", "Switch to Lyris");
define("_AM_FORMULIZE_LYRIS_SWITCH_PROBLEMS", "Your site hasn't switched to Lyris");
define("_AM_FORMULIZE_LYRIS_SWITCH_NOT_SWITCHED", "Your site still uses %s. The other changes were made, so when you try again, only what's left is offered.");
define("_AM_FORMULIZE_LYRIS_SWITCH_TEMPLATES_FAILED", "Could not copy the templates of the screen \"%1\$s\" from the %2\$s theme. Check that the web server can write to the modules/formulize/templates/screens folder.");
define("_AM_FORMULIZE_LYRIS_SWITCH_SETTINGS_FAILED", "Could not change the settings of the screen \"%s\".");
define("_AM_FORMULIZE_LYRIS_SWITCH_NOT_ASKED", "Nothing was changed, because these questions don't apply to your site any more. Reload the page, and save your settings again.");
define("_AM_FORMULIZE_LYRIS_SWITCH_TOKEN_FAILED", "Nothing was changed, because the page had expired. Reload the page, and save your settings again.");
define("_AM_FORMULIZE_LYRIS_SWITCH_FAILED", "Lyris could not be set up, so your site hasn't switched to it.");
define("_AM_FORMULIZE_JS_LYRIS_SWITCH_UNREACHABLE", "Your answers couldn't be sent. Check your connection, then try again.");

// Words for the update's questions, in the page's script
define("_AM_FORMULIZE_JS_LYRIS_CANCEL", "Cancel");
define("_AM_FORMULIZE_JS_LYRIS_BACK", "Back");
define("_AM_FORMULIZE_JS_LYRIS_NEXT", "Next");
define("_AM_FORMULIZE_JS_LYRIS_UPDATE", "Update Formulize now");
define("_AM_FORMULIZE_JS_LYRIS_STEP", "Step %s of %s");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_SWITCH", "Your site switches to Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TRY", "Webmasters see the site in Lyris. Everyone else still sees %s.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_KEEP", "The themes stay as they are.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_LOOK", "Lyris starts with the %s look.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_LOGO", "Lyris shows your current logo.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_ICON", "Lyris shows your current browser icon.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_LOGO_AND_ICON", "Lyris shows your current logo and browser icon.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_SETTINGS", "%s screens get Lyris's screen settings.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_SETTINGS_ONE", "1 screen gets Lyris's screen settings.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_SETTINGS_NONE", "Every screen keeps its settings.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATES", "%s screens get copies of their templates for Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATES_ONE", "1 screen gets a copy of its templates for Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATES_NONE", "No screen gets a copy of its templates for Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATE_SCREENS", "%s template screens get copies of their code and template for Lyris, since they have nothing else to use there.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATE_SCREENS_ONE", "1 template screen gets a copy of its code and template for Lyris, since it has nothing else to use there.");

// Activity Lists tab of a form
define("_AM_APP_ACTIVITY", "Activity Lists");
define("_AM_ELE_USAGE_SECTION_ACTIVITY_LISTS","In these activity lists");
define("_AM_ACTIVITY_NONE", "This form has no activity lists.");
define("_AM_ACTIVITY_ADD", "Add an activity list");
define("_AM_ACTIVITY_NEW_TITLE", "New activity list");
define("_AM_ACTIVITY_DELETE", "Delete this activity list");
define("_AM_ACTIVITY_DELETE_CONFIRM", "Delete this activity list? No entries will be deleted. Any other changes on this page will be saved.");
define("_AM_ACTIVITY_NAME", 'Name'); // the box with a list's title and handle
define("_AM_ACTIVITY_TITLE", "Title");
define("_AM_ACTIVITY_HANDLE", "Handle");
define("_AM_ACTIVITY_HANDLE_DESC", "The name you use to refer to this list in template screens. If you change it, change it in the template screens that use it too.");
define("_AM_ACTIVITY_ICON", 'Icon');
define("_AM_ACTIVITY_ICON_CLOCK", 'The clock');
define("_AM_ACTIVITY_ICON_EMOJI", 'An emoji');
define("_AM_ACTIVITY_ICON_FA", 'A Font Awesome icon');
define("_AM_ACTIVITY_ICON_CHOSEN", 'Chosen:');
define("_AM_ACTIVITY_ICON_CHANGE", 'Change');
define("_AM_ACTIVITY_ICON_SEARCH", 'Search the icons');
define("_AM_ACTIVITY_ICON_CHOICES", 'Font Awesome icons to choose from');
define("_AM_ACTIVITY_ICON_DESC", 'Shown beside the list\'s title. To type an emoji, press Control, Command and Space on a Mac, or the Windows key and full stop on Windows.');
define("_AM_ACTIVITY_ICON_UNAVAILABLE", 'The Font Awesome icons couldn\'t be loaded. Font Awesome comes from its own website, so check that this computer can reach use.fontawesome.com.');
define("_AM_ACTIVITY_ICON_SHOWING", 'Showing %1$s of the %2$s icons that match. Type more to narrow them down.');
define("_AM_ACTIVITY_ICON_NONE", 'No icons match.');
define("_AM_ACTIVITY_GROUPS", "Which groups see this list?");
define("_AM_ACTIVITY_GROUPS_DESC", "No one sees the list until you choose a group. People only see entries that they have permission to see in the form. Webmasters only see the list if one of their groups is chosen.");
define("_AM_ACTIVITY_ENTRIES", "Which entries are in the list?");
define("_AM_ACTIVITY_SHOW_NEW", "New entries");
define("_AM_ACTIVITY_SHOW_UPDATED", "Updated entries");
define("_AM_ACTIVITY_SHOW_DELETED", "Deleted entries");
define("_AM_ACTIVITY_NEEDS_REVISIONS", "Turn on revision history for this form to show deletions in an activity list.");
define("_AM_ACTIVITY_SECONDS_TO_CREATE", "Treat multiple changes to an entry as a single change if they happen within this many seconds of each other:");
define("_AM_ACTIVITY_SECONDS_TO_CREATE_DESC", "For example, when a procedure changes an entry just after it is made, the list still shows it as New, and not as Updated. Use a higher number if this form has procedures that take longer.");
define("_AM_ACTIVITY_SCOPE", "Whose entries?");
define("_AM_ACTIVITY_SCOPE_ALL", "All the entries the person can see");
define("_AM_ACTIVITY_SCOPE_GROUP", "Entries by the person's groups");
define("_AM_ACTIVITY_SCOPE_MINE", "The person's own entries");
define("_AM_ACTIVITY_SCOPE_CHOICE", "Let people choose whose entries the list shows");
define("_AM_ACTIVITY_SCOPE_CHOICE_DESC", "The list starts with the entries chosen above, and has a menu in its corner for showing the person's own entries, their groups' entries, or all the entries they can see. It only offers what the form's permissions let them see, so someone who can only see their own entries gets no menu.");
define("_AM_ACTIVITY_CONDITIONS", "Are there conditions that entries have to meet?");
define("_AM_ACTIVITY_UNSEEN_ONLY", "Only show entries the user has not yet seen");
define("_AM_ACTIVITY_UNSEEN_ONLY_DESC", "A user has seen an entry once they open it, or mark the list as seen. If someone else changes the entry, it is unseen again. The changes a user makes themselves count as seen.");
define("_AM_ACTIVITY_SEEN_BEFORE", "Count all entries before this date as seen:");
define("_AM_ACTIVITY_SEEN_BEFORE_TIME", "Time"); // for screen readers, on the time box beside the date
define("_AM_ACTIVITY_SEEN_BEFORE_CLEAR", "Clear"); // empties the box, so no entries count as seen because of their age
define("_AM_ACTIVITY_SEEN_BEFORE_DESC", "If you set no date then all existing entries in the form will be treated as unseen by users.");
define("_AM_ACTIVITY_CONDITIONS_INTRO", "Only show entries meeting these conditions:"); // above the boxes for the conditions
define("_AM_ACTIVITY_CONDITIONS_DESC", "Use {USER} for the person who is looking at the list, such as when the Supervisor is {USER}.");
define("_AM_ACTIVITY_COLUMNS", "Which elements are shown in the list?");
define("_AM_ACTIVITY_COLUMNS_DESC", "Each entry is named by the form's principal identifier. The elements you choose here are shown under the name, except to people who can't see them in the form. An element's name is its column heading, or its caption if it has no column heading.");
define("_AM_ACTIVITY_SHOW_VALUE", "Show element value alone"); // heads a column of checkboxes, one for each element
define("_AM_ACTIVITY_SHOW_NAME_AND_VALUE", "Show element name and value");
define("_AM_ACTIVITY_DISPLAY", "How does the list work?");
define("_AM_ACTIVITY_ENTRY_LIMIT", "The most entries to show");
define("_AM_ACTIVITY_DAY_LIMIT", "Only show entries from this many days");
define("_AM_ACTIVITY_DAY_LIMIT_DESC", "Leave this blank to show entries however old they are, such as in a list of what needs to be approved.");
define("_AM_ACTIVITY_ENTRY_SCREEN", "Entries open in");
define("_AM_ACTIVITY_LIST_SCREEN", "\"View all\" goes to");
define("_AM_ACTIVITY_LIST_SCREEN_DESC", "\"View all\" opens the screen as it is, without the conditions above. If this list has conditions, choose a screen that has the same ones.");
define("_AM_ACTIVITY_DEFAULT_FORM_SCREEN", "The form's default form screen");
define("_AM_ACTIVITY_DEFAULT_LIST_SCREEN", "The form's default list screen");
define("_AM_ACTIVITY_ON_HOMEPAGE", "Show this list on the All Applications page");
define("_AM_ACTIVITY_TEMPLATE_CODE", "To show this list in a template screen, put this PHP code in the screen's Custom code section:");
define("_AM_ACTIVITY_TEMPLATE_VARIABLE", "Then put this in the Template section, where you want the list to appear:");
define("_AM_ACTIVITY_TEMPLATE_SAME_NAME", 'The name after the $ has to be the same in both places.');
define("_AM_ACTIVITY_ERROR_SAVE", "Error: could not save the activity list \"%s\".");
define("_AM_ACTIVITY_ERROR_DELETE", "Error: could not delete the activity list \"%s\".");
define("_AM_ACTIVITY_ERROR_NOT_FOUND", "There is no activity list with the id %s.");
define("_AM_ACTIVITY_ERROR_NO_FORM", "There is no form with the id %s.");
define("_AM_ACTIVITY_ERROR_TABLE_FORM", "This form is made from a table that Formulize didn't create, so it can't have activity lists. Its entries have no dates of when they were made or changed.");
define("_AM_ACTIVITY_ERROR_FORM_LOCKED", "The form is locked, so its activity lists can't be changed.");
define("_AM_ACTIVITY_ERROR_PERMISSION", "Permission denied: you don't have permission to change this form's activity lists.");
define("_AM_ACTIVITY_ERROR_ELEMENT", "Element %1\$s isn't one of the elements of the form \"%2\$s\" that hold a value, so the list can't show it.");
define("_AM_ACTIVITY_ERROR_CONDITION_ELEMENT", "The conditions can only use the elements of the list's own form, \"%2\$s\", and element %1\$s isn't one of them.");
define("_AM_ACTIVITY_ERROR_ENTRY_SCREEN", "Screen %1\$s isn't a form screen of the form \"%2\$s\", so entries can't open in it.");
define("_AM_ACTIVITY_ERROR_VIEW_ALL_SCREEN", "Screen %1\$s isn't a list, calendar, map or template screen of the form \"%2\$s\", so View all can't go to it.");
define("_AM_ACTIVITY_ERROR_DELETED", "A list can only show deleted entries when the form has revision history. Turn it on in the form's settings first.");
define("_AM_ACTIVITY_ERROR_SEEN_BEFORE", "Error: \"%s\" isn't a date. Type the date as 2026-12-31, or with a time, as 2026-12-31 14:30.");
