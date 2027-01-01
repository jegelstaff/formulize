<?php

include_once XOOPS_ROOT_PATH.'/modules/formulize/include/common.php';
$config_handler = xoops_gethandler('config');
$formulizeConfig = $config_handler->getConfigsByCat(0, getFormulizeModId());


define("_MI_formulize_ADMENU0","Gestion de formulaires");
define("_MI_formulize_ADMENU1","Menu");
define("_MI_formulize_ALL_DONE_SINGLES","Est ce que le bouton 'Tout fini' doit apparaitre en bas du formulaire lorsqu'une entrée est éditée, ou créée pour les formulaires à une entrée par utilisateur?");
define("_MI_formulize_DELIMETER","Délimitation pour les cases à cocher et les boutons radio");
define("_MI_formulize_DELIMETER_BR","Coupure de ligne");
if(!defined("_MI_formulize_DELIMETER_BR_COLUMNS")) { define("_MI_formulize_DELIMETER_BR_COLUMNS","Coupures de ligne, réparties en colonnes s'il y a plus de 10 options"); }
if(!defined("_MI_formulize_DELIMETER_BR_ONE_COLUMN")) { define("_MI_formulize_DELIMETER_BR_ONE_COLUMN","Coupures de ligne, avec toutes les options dans une seule colonne"); }
define("_MI_formulize_DELIMETER_SPACE","Espace blanc");
define("_MI_formulize_DESC","Pour créer des formulaires complexes, et analyser les données");
define("_MI_formulize_DOWNLOADDEFAULT", "Lors de l'export des données, utiliser une astuce de compatibilité pour des versions d'Excel par défaut?");
define("_MI_formulize_DOWNLOADDEFAULT_DESC", "Lors de l'export des données, ils peuvent cocher une case sur la page de téléchargement qui ajoute un code spécial au fichier qui est nécessaire pour faire apparaitre correctement les caractères accentués dan,s certaines versions de Microsoft Excel.  Ce réglage contrôle le fait que cette case soit cochée par défaut ou non. Faites un test d'export, pour voir s'il vaut mieux pour votre installation que cette option soit activée ou non.");
define("_MI_formulize_HEADING_HELP_LINK", "Voulez vous que le lien d'aide ([?]) apparaisse en haut de chaque colonne dans la liste des entrées?");
define("_MI_formulize_HEADING_HELP_LINK_DESC", "Ce lien engendre une fenêtre de type popup qui montre les détails à propos d'une question dans le formulaire, comme le texte complet de la question, le choix des options si la question est un bouton radio, etc.");
define("_MI_formulize_LOE_limit", "Quel est le nombre maximum d'entrées à afficher dans la liste des entrées, sans confirmation de l'utilisateur pour voir toutes les entrées?");
define("_MI_formulize_LOE_limit_DESC", "Lorsqu'une sélection est très large, l'affichage de la liste des entrées peut être fastidieuse, et durer au delà de plusieurs minutes. Définissez le nombre maximum d'entrées à afficher d'un coup.  Si une sélection contient plus d'entrée que la limite, il sera demandé à l'utilisateur s'il veut tout afficher ou non.");
define("_MI_formulize_TFA_REMEMBER_DEVICE_DAYS", "Pendant combien de jours un appareil doit-il rester mémorisé pour l'authentification à deux facteurs?");
define("_MI_formulize_TFA_REMEMBER_DEVICE_DAYS_DESC", "Lorsqu'un utilisateur réussit une vérification d'authentification à deux facteurs, il peut choisir de mémoriser l'appareil qu'il utilise, afin qu'un code ne lui soit pas redemandé sur cet appareil pendant un certain temps. Ce paramètre contrôle la durée de cette mémorisation, en jours. Entrez un nombre entre 1 et 365 (les valeurs hors de cette plage sont automatiquement ramenées à la limite la plus proche). La valeur par défaut est de 30 jours. Une durée plus courte est plus sécurisée; une durée plus longue est plus pratique.");
define("_MI_formulize_LOGPROCEDURE", "Demander les identifiants pour surveiller Procédures et paramètres?");
define("_MI_formulize_LOGPROCEDUREDESC", "Par défaut, la vérification des identifiants est désactivée.");
define("_MI_formulize_NAME","Formulize");
define("_MI_formulize_NOTIFY_DELENTRY", "%s effacée");
define("_MI_formulize_NOTIFY_DELENTRY_CAP", "Notifiez moi quand une entrée de formulaire est effacée");
define("_MI_formulize_NOTIFY_DELENTRY_DESC", "Cette option de notification alerte les utilisateurs quand une entrée de formulaire est effacée");
define("_MI_formulize_NOTIFY_DELENTRY_MAILSUB", "%s effacée");
define("_MI_formulize_NOTIFY_FORM", "Notifications de Formulaires");
define("_MI_formulize_NOTIFY_FORM_DESC", "Notifications relative au formulaire en cours");
define("_MI_formulize_NOTIFY_NEWENTRY", "Nouvelle %s");
define("_MI_formulize_NOTIFY_NEWENTRY_CAP", "Notifiez moi toute nouvelle entrée de formulaire");
define("_MI_formulize_NOTIFY_NEWENTRY_DESC", "cette option de notification alerte les utilisateurs quand une nouvelle entrée de formulaire est saisie");
define("_MI_formulize_NOTIFY_NEWENTRY_MAILSUB", "Nouvelle %s");
define("_MI_formulize_NOTIFY_UPENTRY", "%s mise à jour");
define("_MI_formulize_NOTIFY_UPENTRY_CAP", "Notifiez moi quand quelqu'un met à jour cette entrée de formulaire");
define("_MI_formulize_NOTIFY_UPENTRY_DESC", "Cette option de notification alerte les utilisateurs quand une personne met à jour une entrée dans ce formulaire");
define("_MI_formulize_NOTIFY_UPENTRY_MAILSUB", "%s mise à jour");
define("_MI_formulize_NUMBER_DECIMALS", "Par défaut, combien de chiffre après la virgule, donc pour les décimales, doivent être allouées aux nombres?");
define("_MI_formulize_NUMBER_DECIMALS_DESC", "Normalement, laissez cela à 0, sauf si vous souhaitez que les nombres dans tous les formulaires aient un certain nombre de places pour les décimales.");
define("_MI_formulize_NUMBER_DECIMALSEP", "Par défaut, si les décimales sont utilisées, quelle ponctuation doit les séparer du reste des nombres?");
define("_MI_formulize_NUMBER_PREFIX", "Par défaut, est ce qu'un symbole doit être montré avant les nombres?");
define("_MI_formulize_NUMBER_PREFIX_DESC", "Par exemple, si tous votre site n'utilise que des dollars dans les formulaires, alors mettez '$' ici. Dans tous les autres cas laissez blanc.");
define("_MI_formulize_NUMBER_SEP", "Par défaut, quelle ponctuation doit séparer les milliers dans les nombres?");
define("_MI_formulize_PROFILEFORM","Quel formulaire doit être utilisé comme une étape d'inscription et lorsqu'on voit ou édite les comptes d'utilisateurs? (usage du module Registration Codes requise)");
define("_MI_formulize_SEND_ADMIN","Envoyer à l'administrateur du site uniquement");
define("_MI_formulize_SEND_ADMIN_DESC","Les réglages de \"Envoyer au groupe\" seront ignorés");
define("_MI_formulize_SEND_GROUP","Envoyer au groupe");
define("_MI_formulize_SEND_METHOD","Méthode d'envoi");
define("_MI_formulize_SEND_METHOD_DESC","Note: les formulaires remplis par des utilisateurs anonymes ne peuvent pas être envoyés en messages privés.");
define("_MI_formulize_SEND_METHOD_MAIL","Email");
define("_MI_formulize_SEND_METHOD_PM","Message privé");
define("_MI_formulize_SINGLESDESC","Le bouton 'Tout fait' est utilisé pour sortir d'un formulaire sans l'enregistrer.  Si une modification est faite et que vous cliquez le bouton 'Tout fini' sans cliquer préalablement sur 'Sauvegarder', vous aurez un avertissement comme quoi toutes les données n'ont pas été sauvegardée.  Si le bouton est affiché, il n'y a aucun moyen de sauvegarder et quitter en une seule opération.  Cela peut porter à confusion.  Mettez cette option sur 'Oui' pour enlever le bouton 'Tout fini' et faire que le bouton 'Sauvegarder' permette aussi de quitter en une seule procédure.  Cettte option n'a aucune conséquence sur les formulaires ou plusieurs entrées peuvent être faite en même temps (le formulaire recharge sous forme vierge à chaque fois que le bouton 'Sauvegarder' est utilisé).");
define("_MI_formulize_TAREA_COLS","Nombre de colonnes des aires de saisie de texte par défaut");
define("_MI_formulize_TAREA_ROWS","Nombre de lignes des aires de saisies de texte par défaut");
define("_MI_formulize_TEXT_MAX","Longueur maximum des boîtes texte par défaut");
define("_MI_formulize_TEXT_WIDTH","Largeur des boîtes de texte par défaut");
define("_MI_formulize_USECACHE", "Utiliser le cache pour accélérer les Procédures?");
define("_MI_formulize_USECACHEDESC", "Par défaut, le cache est activé.");
define("_MI_formulize_USETOKEN", "Utiliser la sécurité identifiant système pour valider les soumissions de formulaires?");
define("_MI_formulize_USETOKENDESC", "Par défaut, lors d'une soumission, aucune donnée n'est sauvegardée sauf si Formulize peut valider un identifiant unique soumis avec le formulaire.  C'est une défense partielle contre les attaques de scripts croisés, permettant de s'assurer que les personnes visitant actuellement votre site peuvent soumettre un formulaire.  Dans certaines circonstances, dépendantes de Firewall ou d'autres facteurs, l'identifiant ne peut être validé même si cela devrait se produire.  Si cela vous arrive avec répétition, vous pouvez désactiver cette sécurité ici.  <b>NOTE: vous pouvez passer au dessus de cette préférence globale sur une base Screen par Screen.</b>");
define("_MI_formulizeMENU_BNAME","Menu des Formulaires");
define("_MI_formulizeMENU_DESC","Montre un menu individuel configurable dans un bloc");
define("_MI_formulizeMENU_NAME","Mon Menu");

define("_MI_formulize_EXPORTINTROCHAR","Prefix strings in .csv files with a character to smooth importing and appearance in Excel and Google?");
define("_MI_formulize_EXPORTINTROCHARDESC","Excel and Google Sheets try to be helpful and automatically interpret certain values when opening .csv files. This can damage your data. To force non-numeric values to be read as-is, Formulize can prefix them with certain characters that will trigger them to be read as plain strings by Excel and Google. However, this can cause havoc in other programs if you need plain .csv data. The default behaviour suits opening downloaded files in Excel, and using the IMPORTDATA function in Google Sheets to gather data via a makecsv.php reference.");
define("_MI_formulize_EIC_BASIC", "Prefix strings with a TAB character (for Excel), unless makecsv.php is generating the file, then use an apostrophe (for Google Sheets)");
define("_MI_formulize_EIC_ALWAYSAPOS", "Always prefix strings with an apostrophe (for Google Sheets)");
define("_MI_formulize_EIC_ALWAYSTAB", "Always prefix strings with a TAB (for Excel)");
define("_MI_formulize_EIC_PLAIN", "Never prefix strings (for programs that need clean, raw data)");

define("_MI_formulize_USEOLDCUSTOMBUTTONEFFECTWRITING", "Use the old method of writing effects for custom buttons");
define("_MI_formulize_USEOLDCUSTOMBUTTONEFFECTWRITINGDESC", "This should always be \"No\" unless this is an older installation that already has custom buttons that are dependent on the old method, which was based on the declaring human readable values, instead of the database values for elements.");

define("_MI_formulize_FORMULIZELOGGINGONOFF", "Record Formulize activity in a log file");
define("_MI_formulize_FORMULIZELOGGINGONOFFDESC", "If you are recording logs, you can specify the location to store them below, and the duration of logs to keep. Logs will contain information about user activity in JSON format and can be ingested by Grafana or other tools.");
define("_MI_formulize_FORMULIZELOGFILELOCATION", "Location to store Formulize log files");
define("_MI_formulize_FORMULIZELOGFILELOCATIONDESC", "Formulize generates log files that contain the history of user actions, such as logging in and saving data. You can specify the full path to the folder where the log files are stored. Logging will not function if the path is empty or not valid.");
define("_MI_formulize_formulizeLogFileStorageDurationHours", "How long should Formulize log files be kept (in hours)");
define("_MI_formulize_formulizeLogFileStorageDurationHoursDESC", "After this many hours, the log files will be deleted from the server.");

// The path this site lives at within its domain, eg: /system for a site at example.org/system, or
// nothing for a site at the root of its domain. The .htaccess examples below need it in their
// absolute paths, so that they work as is when copied from a site that is in a subfolder.
$formulizeSitePath = htmlspecialchars(rtrim((string) parse_url(XOOPS_URL, PHP_URL_PATH), '/'));

$rewriteRuleInstructions = '';
foreach($formulizeConfig as $thisConfig=>$thisConfigValue) {
	if($thisConfig == 'formulizeRewriteRulesEnabled' AND $thisConfigValue == 0) {
		$rewriteRuleInstructions = "<br><br>For alternate URLs to work, you will need to add code similar to this, to the .htaccess file in the root folder of your website (the folder that contains mainfile.php):
		<blockquote style=\"font-weight: normal; font-family: monospace; white-space: nowrap;\">
		RewriteEngine On<br>
		RewriteCond %{REQUEST_FILENAME} !-f<br>
		RewriteCond %{REQUEST_FILENAME} !-d<br>
		RewriteCond %{REQUEST_FILENAME} !-l<br>
		RewriteRule ^(.*)$ $formulizeSitePath/modules/formulize/index.php?formulizeRewriteRuleAddress=$1 [L,B,QSA]<br>
		</blockquote><i>If you enabled this option, but these instructions are still here, and the option is off again, then your server is not yet properly configured for alternate URLs.</i>";
		break;
	}
}
define("_MI_formulize_rewriteRulesEnabled", "Enable alternate URLs for screens".$rewriteRuleInstructions);
define("_MI_formulize_rewriteRulesEnabledDESC", "When this is enabled, you can specify alternate, clean URLs for accessing screens, instead of the default /modules/formulize/index.php?sid=1 style URLs.");

$publicAPIInstructions = '';
foreach($formulizeConfig as $thisConfig=>$thisConfigValue) {
	if($thisConfig == 'formulizePublicAPIEnabled' AND $thisConfigValue == 0) {
		$publicAPIInstructions = "<br><br>For the Public API to work, you will need to add code similar to this, to the .htaccess file in the root folder of your website (the folder that contains mainfile.php). Make sure to put it above any rewrite rules that handle alternate URLs.
		<blockquote style=\"font-weight: normal; font-family: monospace; white-space: nowrap;\">
		RewriteEngine On<br>
		<br>
		RewriteCond %{HTTP:Authorization} .<br>
		RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]<br>
		<br>
		RewriteCond %{REQUEST_URI} ^$formulizeSitePath/formulize-public-api/ [NC]<br>
		RewriteCond %{REQUEST_FILENAME} !-f<br>
		RewriteCond %{REQUEST_FILENAME} !-d<br>
		RewriteCond %{REQUEST_FILENAME} !-l<br>
		RewriteRule ^(.*)$ $formulizeSitePath/modules/formulize/public_api/index.php?apiPath=$1 [L,B,QSA]<br>
		</blockquote>
		The two lines mentioning <i>Authorization</i> are not part of the routing - they are what make <i>API keys</i> work. A key travels in an <i>Authorization</i> header, and many servers drop that header before PHP ever sees it, which leaves every key authenticating as nobody - the caller is told they do not have permission, with nothing pointing at the real cause. Those two lines hand the header to PHP under a name Formulize also reads. If your server still strips it, adding <span style=\"font-family: monospace;\">CGIPassAuth On</span> to the same file is the other way to fix it.<br><br>
		<i>If you enabled this option, but these instructions are still here, and the option is off again, then your server is not yet properly configured for the Public API.</i>";
		break;
	}
}
define("_MI_formulize_PUBLICAPIENABLED", "Enable the Public API".$publicAPIInstructions);
define("_MI_formulize_PUBLICAPIENABLED_DESC", "When this is enabled, you can use the Public API documented at https://formulize.org/developers/public-api/");

define("_MI_formulize_PUBLICAPIALLOWEDORIGINS", "Websites allowed to call the Public API");
define("_MI_formulize_PUBLICAPIALLOWEDORIGINS_DESC", "Enter one website address per line, for example <i>https://www.example.org</i>. Javascript running on those websites will be allowed to read data from this site through the Public API.<br><br>The <i>https://</i> is optional - an address entered without one, eg. <i>www.example.org</i>, will match that website under either http or https. A leading <i>*.</i>, eg. <i>*.example.org</i>, matches any subdomain of that website, but not the bare domain itself, so add that separately too if you need it.<br><br>Leave this blank unless you need it. When it is blank, only pages on this site itself can call the Public API from a browser. Enter a single asterisk (*) to allow any website, which you should only do if the data you are exposing is genuinely public.<br><br>This setting controls web browsers: a request that arrives from a website not listed here is refused outright, and pages on this site itself are always allowed. Servers and scripts calling with an API key do not identify a website, so this setting does not apply to them, and it is not a substitute for permissions: what any caller can actually read is still decided by the Formulize permissions of the user their API key belongs to, or by the permissions of the Anonymous group when no API key is used.");

$mcpEnabled = !empty($formulizeConfig['formulizeMCPServerEnabled']);
$aiAssistantEnabled = !empty($formulizeConfig['formulizeAIAssistantEnabled']);

// Hide the System Specific Instructions setting unless at least one AI pathway is enabled
// Hide the embedded AI groups unless the embedded assistant is enabled
$hideSystemSpecificInstructions = '';
$hideEmbeddedAIGroups = '';
if(!$mcpEnabled AND !$aiAssistantEnabled) {
	$hideSystemSpecificInstructions = "<script>jQuery(window).load(function() { jQuery(\"span:contains('System Specific Instructions for the AI Assistant')\").closest('tr').hide(); } );</script>";
}
if(!$aiAssistantEnabled) {
	$hideEmbeddedAIGroups = "<script>jQuery(window).load(function() { jQuery(\"span:contains('Groups that can use the embedded AI assistant')\").closest('tr').hide(); } );</script>";
}

if(!$mcpEnabled) {
	$mcpServerInstructions = "<br><br>If saving this setting has no effect, you need to adjust your server configuration. See <a href='https://formulize.org/ai/setup-mcp' target='_blank'>formulize.org/ai/setup-mcp</a> for more details.";
} else {
	$mcpServerInstructions = "<br><br>You will need to create<a href='ui.php?page=users&view=apikeys'>API keys</a> for users to use an external AI assistant. For more information and setup instructions, see: <a href='https://formulize.org/ai/setup-mcp' target='_blank'>https://formulize.org/ai/setup-mcp</a>";
}

define("_MI_formulize_AIASSISTANTENABLED",  "Enable the Embedded AI Assistant, inside Formulize<br><br> Learn more: <a href='https://formulize.org/ai/setup-embedded' target='_blank'>https://formulize.org/ai/setup-embedded</a>");
define("_MI_formulize_AIASSISTANTENABLED_DESC", "Enable an embedded AI Assistant, so that you can use AI right inside this Formulize system without Claude Desktop or any other external tool. When this is on, a <i>Use AI</i> link appears in the Formulize menu.<br><br>To use AI in this way, you will need an API key <i>from an AI provider</i>, or you will need to have a local model available through Ollama.");

define("_MI_formulize_AIASSISTANTGROUPS", "Groups that can use the embedded AI assistant".$hideEmbeddedAIGroups);
define("_MI_formulize_AIASSISTANTGROUPS_DESC", "Select which groups of users are allowed to use the embedded AI assistant. If no groups are selected, no one will be able to use it.");

define("_MI_formulize_MCPSERVERENABLED", "Enable AI integration via MCP, for external AI Assistants".$mcpServerInstructions);
define("_MI_formulize_MCPSERVERENABLED_DESC", "MCP (Model Context Protocol) is a way of connecting external AI assistants, like Claude Desktop, Copilot, etc, to Formulize. With MCP, those AI assistants can read information from Formulize and help you configure Formulize. To use AI inside Formulize without any external client, use the Embedded AI Assistant setting instead.");
define("_MI_formulize_REMOTEFILEFETCHING", "Allow files to be fetched from web addresses");
define("_MI_formulize_REMOTEFILEFETCHING_DESC", "When this is on, AI assistants connected through MCP can put a file into a file upload element by giving the web address of the file, and this site downloads it. The address must be publicly available. Addresses on your own network, or on this server, are always refused. Downloaded files are checked the same way as files uploaded in a form.<br><br>When this is off, files can still be sent along with the request itself, but not fetched from a web address.");

define("_MI_formulize_REVISIONSFORALLFORMS", "Turn on revision history for all forms");
define("_MI_formulize_REVISIONSFORALLFORMS_DESC", "Normally, you can turn on revision history for each form as you see fit. If you want to turn it on for all forms always, turn this preference on, and the option will be disabled in each form's settings.");

define('_MI_formulize_SHOW_EMPTY_ELEMENTS_WHEN_READ_ONLY', "Show empty form elements when displaying forms in read-only mode");
define('_MI_formulize_SHOW_EMPTY_ELEMENTS_WHEN_READ_ONLY_DESC', "When form elements are rendered in read-only mode, and there is no value to display, the element is skipped by default and not shown. If you want to show all elements even empty ones when users cannot edit the entry, turn this setting on.");

define('_MI_formulize_VALIDATECODE', 'Check code blocks for syntax errors?');
define('_MI_formulize_VALIDATECODE_DESC', 'When this is turned on, then Formulize will check most places where you can enter PHP code, to make sure the code has no syntax errors. This can be time consuming and if you are an experienced developer you may prefer to turn it off. This setting will have no effect if the shell_exec command is not available to PHP on your server.');
define('_MI_formulize_ENFORCEHTMLPURIFICATION', 'Filter unsafe HTML from displayed data?');
define('_MI_formulize_ENFORCEHTMLPURIFICATION_DESC', 'Some element types allow users to type whatever they want, including HTML codes. When this setting is turned on, all that HTML is passed through a filter before it is displayed, which removes dangerous parts (such as script tags and event handlers) while keeping normal formatting (headings, lists, tables, styling, links). This protects your site against cross-site scripting attacks that could otherwise be carried out by data saved into your forms. When this is turned off, the data is displayed without filtering, but Formulize records which elements would have been altered (you can see them in the Log Viewer), so you can review the effects before you turn filtering on for good. <i>Leaving this off can expose your site to attacks if any of your data contains malicious HTML.</i>');

define('_MI_formulize_TIME_FORMAT', "Format d'affichage de l'heure");
define('_MI_formulize_TIME_FORMAT_DESC', "Indique si les heures sont affichées sur 12 heures ou sur 24 heures, dans les listes et les champs en lecture seule. Chaque élément d'heure peut remplacer ce réglage. Sur 12 heures si rien n'est choisi. Les formats sont sous Formats de date et d'heure.");
define('_MI_formulize_TIME_FORMAT_12', 'Sur 12 heures (par ex. 1:30pm)');
define('_MI_formulize_TIME_FORMAT_24', 'Sur 24 heures (par ex. 13:30)');

define('_MI_formulize_TIMEFORMAT12H', "Format de l'heure sur 12 heures");
define('_MI_formulize_TIMEFORMAT12H_DESC', "La façon dont les éléments d'heure réglés sur 12 heures affichent l'heure. Les valeurs dérivées qui calculent le temps écoulé entre deux heures peuvent les lire avec formulize_timeValueAsISO(), quel que soit le format.");
define('_MI_formulize_TIMEFORMAT24H', "Format de l'heure sur 24 heures");
define('_MI_formulize_TIMEFORMAT24H_DESC', "La façon dont les éléments d'heure réglés sur 24 heures affichent l'heure. Les valeurs dérivées qui calculent le temps écoulé entre deux heures peuvent les lire avec formulize_timeValueAsISO(), quel que soit le format.");

define("_MI_formulize_PWAENABLED", "Installation de ce site comme application sur un téléphone ou un ordinateur");
define("_MI_formulize_PWAENABLED_DESC", "Lorsque ce réglage est activé, le site peut être installé sur un téléphone ou un ordinateur. Il s'ouvre alors dans sa propre fenêtre, avec sa propre icône, comme n'importe quelle autre application. Le site doit être en https pour que cela fonctionne.<br><br><b>Oui, les gens peuvent l'installer eux-mêmes :</b> le site propose de s'installer, dans son menu, aux personnes connectées. Elles peuvent supprimer l'application quand elles le veulent.<br><br><b>Oui, votre organisation l'installe sur les appareils des gens :</b> lorsque votre service informatique installe l'application sur les ordinateurs, téléphones et tablettes de l'organisation, au moyen d'une stratégie Chrome ou Edge, ou d'un outil de gestion des appareils. Installée de cette façon, l'application ne peut pas être supprimée par les gens. Le site ne propose plus de s'installer, mais sur un appareil que votre organisation ne gère pas, les gens peuvent toujours l'installer depuis le menu de leur navigateur. L'adresse à indiquer dans la stratégie est " . XOOPS_URL . "/<br>Comment le mettre en place : <a href='https://formulize.org/documentation/install_as_an_app/#installing-the-app-on-your-organizations-devices' target='_blank'>formulize.org/documentation/install_as_an_app</a><br><br>L'icône est celle de Formulize, à moins que vous ne donniez au site la sienne : placez les fichiers d'icône dans le dossier uploads/pwa. Les couleurs viennent des réglages d'apparence.<br><br>Lorsque vous désactivez ce réglage, le site cesse de proposer de s'installer et, sur chaque appareil où il est déjà installé, sa page hors ligne est supprimée la prochaine fois que l'application est ouverte. L'icône reste sur l'appareil jusqu'à ce que la personne la supprime ou, si votre organisation l'a installée, jusqu'à ce que l'organisation la retire de sa stratégie.<br><br>Comment l'installation fonctionne pour les personnes qui utilisent le site : <a href='https://formulize.org/documentation/install_as_an_app/' target='_blank'>formulize.org/documentation/install_as_an_app</a>");
define("_MI_formulize_PWAENABLED_OFF", "Non");
define("_MI_formulize_PWAENABLED_SELF", "Oui, les gens peuvent l'installer eux-mêmes");
define("_MI_formulize_PWAENABLED_MANAGED", "Oui, votre organisation l'installe sur les appareils des gens");
define("_MI_formulize_PWASHORTNAME", "Nom sous l'icône de l'application");
define("_MI_formulize_PWASHORTNAME_DESC", "Le nom affiché sous l'icône sur l'écran d'accueil d'un téléphone. Les téléphones y raccourcissent les noms longs : si le nom du site est long, indiquez-en un plus court ici. Laissez ce champ vide pour utiliser le nom du site.");

define("_MI_formulize_AIPROVIDER", "Choix du fournisseur d'IA");
define("_MI_formulize_AIPROVIDER_DESC", "Par défaut, chaque personne choisit son propre fournisseur d'IA et entre sa propre clé API dans l'assistant. Choisissez plutôt un fournisseur ici, sélectionnez un modèle ci-dessous et fournissez une clé au besoin, et tout le monde l'utilisera.");
define("_MI_formulize_AIPROVIDER_USERSPECIFIED", "Au choix de l'utilisateur");
define("_MI_formulize_AIPROVIDER_CLAUDE", "Claude (Anthropic)");
define("_MI_formulize_AIPROVIDER_GEMINI", "Gemini (Google)");
define("_MI_formulize_AIPROVIDER_OPENAI", "OpenAI");
define("_MI_formulize_AIPROVIDER_OPENROUTER", "OpenRouter");
define("_MI_formulize_AIPROVIDER_OLLAMA", "Ollama (modèle local)");
define("_MI_formulize_AIMODEL", "Modèle");
define("_MI_formulize_AIMODEL_DESC", "Le nom exact du modèle à utiliser, tel que le fournisseur l'écrit - par exemple <i>claude-sonnet-4-6</i>, <i>gemini-2.0-flash</i>, <i>gpt-4o</i>, <i>openrouter/auto</i> ou <i>llama3.2</i>. Laissez ce champ vide pour utiliser un choix raisonnable pour le fournisseur choisi.");
define("_MI_formulize_AIAPIKEY", "Clé API");
define("_MI_formulize_AIAPIKEY_DESC", "La clé API du fournisseur choisi. Elle est chiffrée avant d'être enregistrée, n'est jamais envoyée au navigateur de qui que ce soit et ne peut pas être relue ici. Si vous la perdez, remplacez-la au lieu de la chercher. Ollama n'a pas besoin de clé.");
define("_MI_formulize_AIOLLAMABASEURL", "Adresse d'Ollama");
define("_MI_formulize_AIOLLAMABASEURL_DESC", "L'emplacement où Ollama s'exécute, tel que <i>ce serveur Formulize</i> le voit, et non le navigateur. La valeur par défaut, http://localhost:11434, signifie qu'Ollama est installé sur la même machine que Formulize.");

define("_MI_formulize_MENUHOMELINKSHOWN", "Si le lien Accueil est dans le menu (se change sous l'onglet Menu de l'administration de Formulize)");
define("_MI_formulize_MENUHOMELINKNAME", "Le nom du lien Accueil dans le menu (se change sous l'onglet Menu de l'administration de Formulize)");
define("_MI_formulize_MENUHOMELINKTARGET", "Où mène le lien Accueil dans le menu (se change sous l'onglet Menu de l'administration de Formulize)");
include_once XOOPS_ROOT_PATH . '/modules/formulize/language/english/modinfo.php'; // Include the English version of the module info file to ensure all constants are defined
