<?php
/*mod Language for admin side, by François T*/

/*mod Language for applications*/
define("_AM_APP_APPLICATION","Regroupement: ");
define("_AM_APP_SETTINGS","Réglages");
define("_AM_APP_FORMS","Formulaires");
define("_AM_APP_FORM","Formulaire: ");
define("_AM_APP_RELATIONSHIPS","Inter Relations");
define("_AM_APP_FORMWITHNOAPP","Formulaire(s) hors d'un regroupement");
define("_AM_APP_RELATIONSHIPS_CREATE","Créer une nouvelle Inter Relation entre des formulaires");
define("_AM_APP_RELATIONSHIPS_DELETE_CONFIRM","Etes vous sur de vouloir effacer cette inter relation et tous ses liens?");
define("_AM_APP_SCREENS","Ecrans");
define("_AM_APP_ELEMENTS","Eléments");
define("_AM_APP_ENTRIES","Entrées");
define("_AM_APP_USERS","U.");
define("_AM_APP_IN","dans");
define("_AM_APP_GROUPS","Groupes");
define("_AM_APP_NEWFORM","Nouveau Formulaire");
define("_AM_APP_USETITLE","Utiliser le titre du formulaire");
define("_AM_APP_NAMEQUESTION","Quel est le nom de ce regroupement?");
define("_AM_APP_DESCQUESTION","Description de ce regroupement:");
define("_AM_APP_FORMSIN","Formulaire(s) dans ce regroupement:");
define("_AM_APP_CONFIGURE","Configurer");
define("_AM_APP_VIEW","Voir");
define("_AM_APP_OPS","Actions");
define("_AM_APP_VIEW_DEFAULT_SCREEN","Voir (avec les options du screen par défaut)");
define("_AM_APP_VIEW_OPTIONS_SCREEN","Liste principale");
define("_AM_APP_CLONE_SIMPLY","Cloner");
define("_AM_APP_CLONE_WITHDATA","Cloner avec les données");
define("_AM_APP_LOCKDOWN","Verrouiller");
define("_AM_APP_DELETE_FORM","Effacer");
define("_AM_APP_CREATE_NEW_SCREEN","Créer un nouveau screen");
define("_AM_APP_DEFAULTSCREENS","Screens par défaut:");
define("_AM_APP_MORESCREENS","… plus de screens");

/*mod Language for home*/
define("_AM_HOME_PREF"," Préférences du module");
define("_AM_HOME_NEWDATATABLE"," Créer une nouvelle référence dans la base de données");
define("_AM_HOME_MANAGEAPP","Gérer vos regroupements");
define("_AM_HOME_NEWFORM"," Créer un nouveau formulaire");
define("_AM_HOME_CONFIRMDELETEFORM","Etes vous sur de vouloir effacer ce formulaire?  Toutes les données associées à ce formulaire seront perdues.");
define("_AM_HOME_CONFIRMDELETEAPP","Etes vous sur de vouloir effacer ce regroupement?  Tous les formulaires ne seront pas affectés, mais le regroupement n'apparaitra plus dans la liste.");
define("_AM_HOME_CONFIRMLOCKDOWN","Etes vous sur de vouloir verrouiller ce formulaire?  Vous serez alors incapable de changer quoi que ce soit à ce formulaire et vous devrez agir directement dans la base de données pour le déverrouiller.");
define("_AM_HOME_APP_CONFIG","Configurer ce regroupement ainsi que les inter relations entre les formulaires y figurant");
define("_AM_HOME_APP_DELETE","Effacer ce regroupement");
define("_AM_HOME_APP_DESC","Pour mettre un formulaire dans un regroupement, regardez dans les réglages du formulaire.");
define("_AM_HOME_APP_RELATION","Configurer les inter-relations pour ces formulaires");
define("_AM_HOME_GOBACKTO","Retourner sur ");
define("_AM_HOME_SAVECHANGES","Sauver modifications");
define("_AM_HOME_WARNING_UNSAVED","Vous avez des changements non sauvegardés!");




/*mod Language for elements*/
define("_AM_ELE_CONVERT_ML", "Conversion simple ligne en multi lignes.");
define("_AM_ELE_CONVERT_SL", "Conversion multi lignes en simple ligne.");
define("_AM_ELE_CONVERT_CB", "Conversion en cases à cocher.");
define("_AM_ELE_CONVERT_RB", "Conversion en boutons radios.");
define("_AM_ELE_ADDINGTOFORM","Ajout un élément au formulaire");
define("_AM_ELE_MANAGINGELEFORM","Gestion des éléments du formulaire");
define("_AM_ELE_CLICKTOADD","Cliquez sur le nom d'un élément pour l'ajouter");
define("_AM_ELE_CLICKDRAGANDDROP","Cliquez sur un élément et utilisez le glisser-déposer pour réorganiser");
define("_AM_ELE_MLTEXT", "Aire de texte multi-lignes.");
define("_AM_ELE_DROPDORLIST", "(Menus déroulants ou listes)");
define("_AM_ELE_SELECTEXPLAIN","Boîte de sélection (menus déroulants et listes)");
define("_AM_ELE_DATEBOX","Boîte de sélection de la date");
define("_AM_ELE_SUBFORMEXPLAIN", "Sous formulaire (un autre formulaire ayant une relation établie avec celui ci)");
define("_AM_ELE_NAMEANDSETTINGS","Nom & Configuration");
define("_AM_ELE_DISPLAYSETTINGS","Afficher la Configuration");
define("_AM_ELE_LINKSELECTEDABOVE", "Utiliser les champs liés sélectionnés ci-dessus");
define("_AM_ELE_VALUEINLIST", "Utiliser les valeurs affichées dans la liste");
define("_AM_ELE_LINKFIELD_ITSELF", "Utiliser le champ lié lui même (ordre alphabétique)");
define("_AM_CONVERT_RB_CB", "Convertir ce bouton radio en cases à cocher?");
define("_AM_CONVERT_CB_RB", "Convertir cette case à cocher en bouton radio?");

/*mod Language for form*/
define("_FORM_DELETE_TEXT_CONFIRM", "Êtes vous sur de vouloir effacer ce formulaire? Toutes les données y étant associées seront perdues.");
define("_AM_FORM_CREATE","Créer un nouveau formulaire");
define("_AM_FORM_CREATE_EXPLAIN","Pour ranger le formulaire dans un regroupement (catégorie), jetez un oeil à l'onglet Réglages lorsque vous configurez ce formulaire.");
define("_AM_FORM_SCREEN","Ecran: ");
define("_AM_FORM_SCREEN_TEXT","Text");
define("_AM_FORM_SCREEN_PAGES","Pages");
define("_AM_FORM_SCREEN_ENTRIES_DISPLAY","Entrées à afficher");
define("_AM_FORM_SCREEN_HEADINGS_INTERFACE","En-tête et Interface");
define("_AM_FORM_SCREEN_ACTION_BUTTONS","Boutons actions");
define("_AM_FORM_SCREEN_CUSTOM_BUTTONS","Boutons personnalisés");
define("_AM_FORM_SCREEN_TEMPLATES","Mise en page");
define("_AM_SETTINGS_FORM_TITLE_QUESTION","Quel est le nom de ce formulaire?");
define("_AM_SETTINGS_FORM_TITLE","Titre du formulaire: ");
define("_AM_SETTINGS_MENU_ENTRY","Nom dans le menu: ");
define("_AM_SETTINGS_MENU_LEAVE","Laissez le champ ci dessus vide pour enlever ce formulaire du bloc de menu");
define("_AM_SETTINGS_FORM_HANDLE","Gestion du Formulaire");
define("_AM_SETTINGS_FORM_HANDLE_EXPLAIN","Optionnel. Le nom que vous définirez ici servira à appeler ce formulaire depuis la base de données dans les programmes de codage. Le réglage par défaut est le numéro ID du formulaire.");
define("_AM_SETTINGS_FORM_DATABASE","Vers quelle table de la base de données doit pointer ce formulaire?");
define("_AM_SETTINGS_FORM_DATABASE_EXPLAIN","Tapez le nom exact, incluant le préfixe, par exemple: mysite_groups");
define("_AM_SETTINGS_FORM_ENTRIES_ALLOWED","Combien d'entrées sont autorisées dans ce formulaire?");
define("_AM_SETTINGS_FORM_ENTRIES_ONEPERGROUP","Une entrée par <b>groupe</b>");
define("_AM_EOG_Repair","Réparer la table de propriété des entrées");
define("_AM_SETTINGS_FORM_ENTRIES_ONEPERUSER","Une entrée par <b>utilisateur</b>");
define("_AM_SETTINGS_FORM_ENTRIES_MORETHANONE","<b>Plus d'une entrée</b> par utilisateur");
define("_AM_SETTINGS_FORM_TYPE","Que représente chaque entrée dans ce formulaire?");
define("_AM_SETTINGS_FORM_TYPE_DATA","Données générales");
define("_AM_SETTINGS_FORM_TYPE_DATA_DESC","les entrées représentent des personnes, des lieux, des événements, ou tout autre type d'information suivi par votre organisation");
define("_AM_SETTINGS_FORM_TYPE_USERS","Personnes avec des comptes");
define("_AM_SETTINGS_FORM_TYPE_USERS_DESC","chaque entrée correspond à une personne pouvant se connecter au système; sauvegarder une entrée crée ou met à jour son compte, son mot de passe et son profil");
define("_AM_SETTINGS_FORM_TYPE_GROUPS","Groupes de personnes");
define("_AM_SETTINGS_FORM_TYPE_GROUPS_DESC","chaque entrée définit un groupe, comme une équipe ou un département, dont les membres partagent le même niveau d'accès aux formulaires et aux données");
define("_AM_SETTINGS_FORM_TYPE_USERS_SETTINGS","Paramètres du compte utilisateur");
define("_AM_SETTINGS_FORM_TYPE_GROUPS_SETTINGS","Paramètres du groupe");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS","Ce formulaire représente des utilisateurs");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_EXPLAIN","Pour chaque entrée de ce formulaire, un compte utilisateur sera créé dans Formulize.");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_USERS_DISABLE_WARNING","Avertissement : ce formulaire contient des entrées déjà liées à des comptes utilisateurs. Désactiver « Personnes avec des comptes » supprimera les champs de compte utilisateur du formulaire. Les valeurs d'identifiant utilisateur seront conservées dans la base de données, de sorte que si vous réactivez cette fonctionnalité plus tard, les liens existants seront restaurés. Êtes-vous sûr de vouloir continuer?");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_GROUPS","Ce formulaire représente des groupes");
define("_AM_SETTINGS_FORM_ENTRIES_ARE_GROUPS_EXPLAIN","Pour chaque entrée de ce formulaire, un groupe sera créé dans Formulize.");
define("_AM_SETTINGS_FORM_USER_MAPPING_TITLE","Associer les entrées existantes aux utilisateurs existants");
define("_AM_SETTINGS_FORM_USER_MAPPING_QUESTION","Vous avez des entrées existantes dans ce formulaire. Souhaitez-vous associer ces entrées à des comptes utilisateurs existants?");
define("_AM_SETTINGS_FORM_USER_MAPPING_EXPLAIN","Pour associer les entrées existantes aux utilisateurs existants, l'un des éléments de ce formulaire doit contenir les noms d'utilisateur, les adresses e-mail ou les numéros d'identification des utilisateurs existants.");
define("_AM_SETTINGS_FORM_USER_MAPPING_ELEMENT_LABEL","Cet élément:");
define("_AM_SETTINGS_FORM_USER_MAPPING_ELEMENT_SELECT","-- Sélectionnez un élément --");
define("_AM_SETTINGS_FORM_USER_MAPPING_CONTAINS_LABEL","Contient:");
define("_AM_SETTINGS_FORM_USER_MAPPING_TYPE_USERNAME","Noms d'utilisateur");
define("_AM_SETTINGS_FORM_USER_MAPPING_TYPE_EMAIL","Adresses e-mail");
define("_AM_SETTINGS_FORM_USER_MAPPING_TYPE_UID","Numéros d'identification");
define("_AM_SETTINGS_FORM_USER_MAPPING_SYNC_NOTE","Une synchronisation unique des utilisateurs et des entrées de ce formulaire sera effectuée lorsque vous enregistrerez vos modifications.");
define("_AM_SETTINGS_FORM_SHOWING_LIST","Quand la liste des entrées s'affiche pour ce formulaire, quels éléments souhaitez vous afficher par défaut?");
define("_AM_SETTINGS_FORM_APP_PART","De quel regroupement ce formulaire fait-il parti?");
define("_AM_SETTINGS_FORM_APPNEW","Créer un nouveau regroupement dont ce formulaire fera parti?");
define("_AM_SETTINGS_FORM_NOTES","Notes");
define("_AM_SETTINGS_FORM_NOTES_DESC","Notes privées pour vous et les autres webmestres. Elles ne sont pas montrées aux utilisateurs, ni transmises aux assistants IA.");
// « Comment ce formulaire fonctionne » - les réponses à ces questions sont transmises aux assistants IA par l'outil MCP get_form_details
define("_AM_SETTINGS_FORM_AI_TITLE","Comment ce formulaire fonctionne &mdash; détails pour l'IA");
define("_AM_SETTINGS_FORM_AI_DESC","Ces trois questions décrivent ce que le formulaire <i>signifie</i>, ce qui n'est pas toujours évident à partir des éléments seuls. Les réponses que vous écrivez sont transmises aux assistants IA qui travaillent avec ce formulaire, afin qu'ils comprennent mieux comment utiliser le formulaire et ses entrées. Elles constituent aussi un précieux aide-mémoire pour quiconque entretiendra ce système par la suite.");
define("_AM_SETTINGS_FORM_AI_EXAMPLE_INTRO","Un exemple, pour un formulaire d'Inscription aux ateliers :");
define("_AM_SETTINGS_FORM_AI_ENTRY_DESCRIPTION","Que représente une entrée dans ce formulaire?");
define("_AM_SETTINGS_FORM_AI_ENTRY_DESCRIPTION_EXAMPLE","« Une inscription, par une personne, à un atelier à une date donnée (les ateliers sont des entrées dans le formulaire Ateliers). »");
define("_AM_SETTINGS_FORM_AI_USAGE_NOTES","Qui utilise ce formulaire, quand, et dans quel but?");
define("_AM_SETTINGS_FORM_AI_USAGE_NOTES_EXAMPLE","« Le public visite le formulaire et choisit un atelier auquel s'inscrire. Les gestionnaires consultent les inscriptions pour prendre des décisions sur l'horaire des ateliers et l'attribution des salles. »");
define("_AM_SETTINGS_FORM_AI_DATA_CONVENTIONS","Quelles règles ou attentes s'appliquent aux données, que le formulaire lui-même pourrait ne pas montrer?");
define("_AM_SETTINGS_FORM_AI_DATA_CONVENTIONS_EXAMPLE","« Le nombre de places dans un atelier est limité, et chaque nouvelle inscription déclenche la mise à jour de la valeur « places disponibles » de l'atelier choisi dans le formulaire Ateliers. Lorsqu'un atelier n'a plus de places disponibles, il n'apparaît plus dans le formulaire d'inscription. »");



/*mod Language for permissions*/
define("_AM_PERMISSIONS_CHOOSE_GROUPS","De quel(s) groupe(s) voulez vous définir les permissions?");
define("_AM_PERMISSIONS_SHOW_PERMS_FOR_GROUPS", "Voir les permissions pour ces groupes");
define("_AM_PERMISSIONS_LIST_GROUPS","Lister les groupes alphabétiquement ou dans l'ordre de leur création?");
define("_AM_PERMISSIONS_LIST_ALPHA","Alphabétiquement");
define("_AM_PERMISSIONS_LIST_CREATION","Ordre de création");
define("_AM_PERMISSIONS_LIST_ONCE","Sélectionnez en une fois une liste de groupe");
define("_AM_PERMISSIONS_LIST_SAVE","Sauver ces groupes comme une liste");
define("_AM_PERMISSIONS_LIST_REMOVE","Enlever la liste sélectionnée");
define("_AM_PERMISSIONS_SAME_CHECKBOX","Cocher la même case pour tous les groupes?");
define("_AM_PERMISSIONS_SAME_CHECKBOX_YES","Oui, quand je coche une case pour un groupe, la cocher pour tous les autres groupes");
define("_AM_PERMISSIONS_SAME_CHECKBOX_NO","Non, je définirai chaque groupe individuellement");
define("_AM_PERMISSIONS_SAME_CHECKBOX_EXPLAIN","Vous pouvez changer ce paramètre à tout moment lorsque vous éditez les permissions. Mettez le sur <b>Oui</b>, pour rapidement affecter une même permission à tous les groupes en même temps. Modifiez la en <b>Non</b> lorsque vous souhaitez n'affecter une permission qu'à certains groupes.");
define("_AM_PERMISSIONS_SELECT_GROUP","Sélectionnez des groupes pour voir leurs permissions");
define("_AM_PERMISSIONS_DEFINE_ACCESS","Accès:");
define("_AM_PERMISSIONS_DEFINE_BASIC","Opérations:");
define("_AM_PERMISSIONS_DEFINE_VIEWFORM","Voir le formulaire et les entrées");
define("_AM_PERMISSIONS_DEFINE_VIEWFORM_EXPLAIN","Donne aux membres du groupe l'accès à ce formulaire, et fait de ce groupe l'un de <b>leurs groupes</b> pour la mise à jour, la suppression et la consultation des entrées.");
define("_AM_PERMISSIONS_GROUPSCOPE_USE_DEFAULT","[Utiliser la valeur par défaut]");
define("_AM_PERMISSIONS_DEFINE_CREATEOWNENTRIES","Créer sa propre entrée");
define("_AM_PERMISSIONS_DEFINE_UPDATE_ENTRIES_HEADER","Mettre à jour les entrées appartenant à :");
define("_AM_PERMISSIONS_DEFINE_UPDATEOWNENTRIES","Mettre à jour <i>ses entrées</i>");
define("_AM_PERMISSIONS_DEFINE_UPDATE_GROUP_ENTRIES","Mettre à jour les <i>entrées des les groupes</i>");
define("_AM_PERMISSIONS_DEFINE_UPDATEOTHERENTRIES","Mettre à jour les <i>entrées des autres</i>");
define("_AM_PERMISSIONS_DEFINE_DELETE_ENTRIES_HEADER","Effacer les entrées appartenant à :");
define("_AM_PERMISSIONS_DEFINE_DELETEOWNENTRIES","Effacer <i>ses entrées</i>");
define("_AM_PERMISSIONS_DEFINE_DELETE_GROUP_ENTRIES","Effacer <i>les entrées des les groupes</i>");
define("_AM_PERMISSIONS_DEFINE_DELETEOTHERENTRIES","Effacer <i>les entrées des autres</i>");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY","Visibilité:");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_HEADER","Voir les entrées appartenant à :");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_PRIVATE","Voir les éléments du formulaire marqués comme 'privés'");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_THEIROWN","Voir les entrées <i>faites par eux-mêmes</i> <span style=\"font-size:.85em\"><em>(toujours actif)</em></span>");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWALL","Voir les entrées <i>faites par n'importe qui</i>");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWOTHERGROUPONLY","Voir les entrées <i>faites par leur(s) groupe(s)</i> :");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_VIEWOTHERGROUPISAMEMEBER","tous les groupes de l'utilisateur pouvant voir ce formulaire");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_DISABLED","désactivé");
define("_AM_PERMISSIONS_DEFINE_VISIBILITY_CONDITIONS","Limiter la visibilité aux entrées répondant à ces conditions:");
define("_AM_PERMISSIONS_DEFINE_VIEW_CONDITIONS","Vues sauvegardées:");
define("_AM_PERMISSIONS_DEFINE_VIEW_THEIROWN","Créer, mettre à jour, effacer leurs propres vues 'sauvegardées' (toujours actif)");
define("_AM_PERMISSIONS_DEFINE_VIEW_INTHEIR","Publier les 'vues sauvegardées' pour les autres utilisateurs <i>dans leur(s) groupe(s)</i>");
define("_AM_PERMISSIONS_DEFINE_VIEW_FOROTHER","Publier les 'vues sauvegardées' pour les autres utilisateurs <i>dans n'importe quel(s) groupe(s)</i>");
define("_AM_PERMISSIONS_DEFINE_VIEW_UPDATE","Mettre à jour les 'vues sauvegardées' que d'autres personnes ont publiées");
define("_AM_PERMISSIONS_DEFINE_VIEW_DELETE","Effacer les 'vues sauvegardées' que d'autres personnes ont publiées");
define("_AM_PERMISSIONS_ADVANCED","Avancé:");
define("_AM_PERMISSIONS_ADVANCED_IMPORT","Importer les données d'une feuille de calcul");
define("_AM_PERMISSIONS_ADVANCED_NOTIFICATIONS","Créer des notifications pouvant être envoyées à d'autres utilisateurs");
define("_AM_PERMISSIONS_ADVANCED_CREATEFOROTHER","Créer des entrées au nom d'autres utilisateurs");
define("_AM_PERMISSIONS_ADVANCED_CHANGEOWNER","Changer le propriétaire/créateur d'une entrée existante");
define("_AM_PERMISSIONS_ADVANCED_ALTER","Modifier ces réglages des configurations du formulaire");
define("_AM_PERMISSIONS_ADVANCED_DELETEFORM","Effacer ce formulaire");

/*mod Language for procedures*/
define("_AM_CALC_EXPLAIN","vous permet de créer une série de requêtes ou des suites logiques, qui seront effectuées sur les données que les utilisateurs ont soumis dans le formulaire. Vous pouvez utiliser des procédures pour de complexes, calculs en plusieurs étapes, ou toute autre situation où une seule requête ou seule opération ne suffit pas pour le résultat que vous voulez.");
define("_AM_CALC_CREATE_NEW"," Créer une nouvelle procédure");
define("_AM_FORM_ON_BEFORE_SAVE_OTHER_VALUES", 'Pour les boutons radio et les cases à cocher qui ont une option Autre, la variable de l\'élément contient l\'option Autre, par exemple {OTHER|30}, et le texte saisi dans sa case se trouve dans $otherValues[\'handle_name\']. Le texte enregistré auparavant se trouve dans $currentValues[\'otherValues\'][\'handle_name\']. Modifiez $otherValues[\'handle_name\'] pour changer ou effacer le texte qui sera enregistré.');
define("_AM_FORM_ON_AFTER_SAVE_OTHER_VALUES", 'Pour les boutons radio et les cases à cocher qui ont une option Autre, le texte saisi dans sa case se trouve dans $otherValues[\'handle_name\'], et le texte enregistré auparavant dans $currentValues[\'otherValues\'][\'handle_name\'].');
define("_AM_CALC_CLONE"," Cloner");
define("_AM_CALC_DELETE"," Effacer");
define("_AM_CALC_REMOVE"," Remove");
define("_AM_CALC_CONFIRM_DELETE","Voulez vous vraiment effacer cette procédure?  Tous les réglages pour cette procédure seront perdus!");
define("_AM_CALC_PROCEDURE_NAME","Nom de la Procédure");
define("_AM_CALC_PROCEDURE_DESCR","Description de la Procédure:");
define("_AM_CALC_PROCEDURE_SETTINGS","Réglages de la Procédure: ");
define("_AM_CALC_PROCEDURE_FILTER_CLONE"," Cloner ce filtre et les options de groupe");
define("_AM_CALC_PROCEDURE_FILTER_DELETE"," Effacer ce filtre et les options de groupe");

/*mod Language for screens*/
define("_AM_SCREEN_EXPLAIN","<p><i>Screens</i> vous permet de montrer aux utilisateurs des versions différentes du formulaire, et des entrées qui ont été faites dans celui ci.  Un screen peut être une liste d'entrées, une autre peut être un panneau de contrôle pour les administrateurs qui peuvent avec celui ci effacer ou modifier facilement les entrées, un autre encore peut être une version du formulaire en plusieurs pages.  Vous pouvez avoir autant de screen différents, que vous le souhaitez, tous basés sur le même formulaire au départ.</p>
	<p>Chaque screen a sa propre URL, et peut être inclu dans n'importe quelle page ou élément de navigation de votre site. Les Screens peuvent aussi être incorporés dans une page PHP, n'importe où sur votre serveur, et même à l'intérieur d'un autre logiciel ou CMS comme Wordpress ou Drupal.  Voyez la page des <i>Réglages</i> de chaque screen pour les details.</p>
	<p>Lorsque quelqu'un visite un formulaire, mais qu'aucun screen spécifique n'a été défini, l'utilisateur aura accés à la liste des entrées par défaut, ou le screen par défaut du formulaire.  Formulize q'occupe de gérer ce que l'utilisateur peut voir, en fonction des permissions du formulaire que vous avez configurées.</p><br>");
define("_AM_SCREEN_CREATE"," Créer un nouveau Screen");
define("_AM_SCREEN_FORMSCREENS","Screen(s) du formulaire");
define("_AM_SCREEN_LISTSCREENS","Screen(s) de la liste des entrées");
define("_AM_SCREEN_DELETESCREENS","Etes vous sur de vouloir effacer ce screen? Tous les réglages de configuration seront perdus!");

/*end mod Language for admin side, by François T*/

define("_AM_ACTIVE","actif");
define("_AM_ADD","Ajout");
define("_AM_ADDMENUITEM","Ajout d'élément de menu");
define("_AM_ALL","tous les utilisateurs");
define("_AM_BOLD","gras");
define("_AM_CANCEL", "Annuler");
define("_AM_CATGENERAL", "Catégorie principale");
define("_AM_CATSHORT", "Categorie");
define("_AM_CHANGEMENUITEM","Modification/suppression d'élément");
define("_AM_CLEAR_DEFAULT", "Nettoyer les valeurs par défaut");
define("_AM_CONFIRM_DELCAT", "Vous allez effacer une catégorie du menu!  Merci de confirmer.");
define("_AM_CONVERT", "Convertir");
define("_AM_CONVERT_CONFIRM", "Voulez vous convertir cette boite de texte de simple ligne à multi-lignes (ou vice et versa)?");
define("_AM_CONVERT_HELP", "Convertir cette boite de texte de simple ligne à multi lignes (ou vice versa)");
define("_AM_COPIED","%s - copié");
define("_AM_DBUPDATED","Base de données mise à jour avec succès!");
define("_AM_DELETE","Suppression");
define("_AM_DELETEMENUITEM","Suppression d'élément de menu");
define("_AM_EDIT","Edition");
define("_AM_EDITMENUITEM","Edition d'élément");
define("_AM_EDIT_ELEMENTS", "Edition des éléments du formulaire");
define("_AM_ELE_ADD_OPT","Ajout d'options %s");
define("_AM_ELE_ADD_OPT_SUBMIT","Ajouter");
define("_AM_ELE_BLEU","Bleu");
define("_AM_ELE_CANNOT_CONVERT", "Il n'y a pas d'option de conversion pour ce type d'élément");
define("_AM_ELE_CAPTION_DESC","<br /></b>{SEPAR} permet de ne pas afficher le nom de l'élément");
define("_AM_ELE_CHECK","Cases à cocher");
define("_AM_ELE_CHECKED","Vérifié");
define("_AM_ELE_CLR","en couleur");
define("_AM_ELE_COLHEAD","En tête de colonne (optionnel)");
define("_AM_ELE_COLHEAD_HELP","Si vous spécifiez un en-tête de colonne, alors ce texte sera utilisé à la place du titre de ligne, dans la page de la <b>Liste des Entrées</b>.  C'est trés utile si le titre de ligne est trés long, ou si le formulaire est rempli avec le point de vue d'un utilisateur, et le résultat est vu avec le point de vue d'un examinateur.");
define("_AM_ELE_COLORPICK","Couleur");
define("_AM_ELE_COLS","Colonnes");
define("_AM_ELE_CONFIRM_DELETE","Etes vous certain de désirer supprimer cet élément ?");
define("_AM_ELE_CONVERTED_TO_TEXTAREA", "Conversion simple ligne a multi lignes effectuée.");
define("_AM_ELE_CONVERTED_TO_TEXTBOX", "Conversion multi lignes à simple ligne effectuée.");
define("_AM_ELE_CREATE","Création des éléments");
define("_AM_ELE_CTRE","Centré");
define("_AM_ELE_DATE","Date");
define("_AM_ELE_DATE_DEFAULT_DESC", "Laissez vide pour n'avoir aucune date par défaut. Utilisez {TODAY} pour la date du jour, {TODAY+7} pour une semaine plus tard, {TODAY-14} pour deux semaines plus tôt, etc.");
define("_AM_ELE_DATE_DEFAULT_REFERENCE_DESC", "Utilisez {element_handle} pour commencer avec la même date qu'un autre élément de date de ce formulaire. Chaque fois que quelqu'un modifie cette autre date, celle-ci change aussi et remplace toute date déjà choisie ici. On peut toujours modifier celle-ci séparément. Utilisez {element_handle+7} pour une semaine après cette autre date, {element_handle-14} pour deux semaines avant, etc.");
define("_AM_ELE_DATE_LIMITS_DESC", "Vous pouvez utiliser une date : 2021-05-09, une date relative à la date du jour : {TODAY+7}, ou une référence à un autre élément de date de ce formulaire : {element_handle}, ou un nombre de jours après ou avant celui-ci : {element_handle+7}, {element_handle-14}. Avec une référence, la limite change chaque fois que cette date change, et elle est vérifiée de nouveau à l'enregistrement du formulaire. Si cet élément est vide, il n'y a pas de limite.");
define("_AM_ELE_DEFAULT","Valeur par défaut");
define("_AM_ELE_DELIM_CHOICE",'Delimitation entre chaque option');
define("_AM_ELE_TEXTFORDISPLAY_DESC","Tout texte ou code HTML entré ici apparaitra sur l'écran.  Vous pouvez utiliser du PHP, mais assurez vous qu'il contient '&#36;value = &#36;something;' et Formulize lira ce texte comme du code PHP.");
define("_AM_ELE_LEFTRIGHT_TEXT","Contenu du coté droit");
define("_AM_ELE_OPT_CHANGEUSERVALUES", "Lors de l'enregistrement des changements pour ces choix, changer aussi les valeurs faites par l'utilisateur dans le formulaire pour correspondre aux nouvelles options (ie: quand l'utilisateur a sélectionné le premier choix, version ancienne, remplacer sa sélection par le nouveau premier choix)");
define("_AM_ELE_APPLY_DEFAULT", "Appliquer cette valeur par défaut aux entrées existantes");
define("_AM_ELE_APPLY_DEFAULT_MODE_BLANKS", "Mettre à jour toutes les entrées sans valeur");
define("_AM_ELE_APPLY_DEFAULT_MODE_FILTER", "Choisir quelles entrées mettre à jour en construisant un filtre");
define("_AM_ELE_APPLY_DEFAULT_ENTRIES", "entrées");
define("_AM_ELE_RECOMPUTE_DERIVED", "Mettre à jour les valeurs dérivées");
define("_AM_ELE_RECOMPUTE_DERIVED_BUTTON", "Mettre à jour les valeurs dérivées dans ces formulaires");
define("_AM_ELE_RECOMPUTE_DERIVED_DESC", "Ces formulaires ont des valeurs dérivées qui dépendent de cet élément :");
define("_AM_ELE_RECOMPUTE_DERIVED_WORKING", "Recalcul des valeurs dérivées, veuillez patienter...");
define("_AM_ELE_RECOMPUTE_DERIVED_PROGRESS", "(%s mises à jour jusqu'à présent)");
define("_AM_ELE_RECOMPUTE_DERIVED_DONE", "Valeurs dérivées recalculées.");
define("_AM_FORMULIZE_SCREEN_SECURITY", "Utiliser la securité XOOPS sur cet écran?");
define("_AM_FORMULIZE_SCREEN_SECURITY_DESC", "La sécurité XOOPS est une défense contre les attaques malveillantes par script.  Mais cela peut poser des problèmes si vous utilisez une Interface Utilisateur Ajax-based dans le Screen de la Liste des Entrées, et peut être dans d'autres types de Screens.");


	// number options for textboxes
define("_AM_ELE_DERIVED", "Valeur dérivée venant d'autres éléments (calculs...)");
define("_AM_ELE_DERIVED_ADD", "Ajouter à la formule");
define("_AM_ELE_DERIVED_CAP", "Formule pour générer des valeurs dans cet élément");
define("_AM_ELE_DERIVED_DESC", "Exemples:<br />\$value = \$profile_first_name . ' ' . \$profile_last_name; // pour un Nom Complet<br>\$value = \$inventory_value * \$inventory_count; // pour une Valeur Totale<br><br>La formule est écrite en code PHP, et l'élément utilisera la valeur assignée à <b>\$value</b> dans le code. En tant que code PHP, vous pouvez utiliser tout ce qui se trouve dans <a href='https://formulize.org/developers/API/' target='_blank'>l'API Formulize</a>, mais pour les opérations complexes, les <b>Procédures Avant Sauvegarde</b> et <b>Après Sauvegarde</b> sont recommandées à la place des valeurs dérivées.<br><br>Les variables disponibles sont:<br><b>\$form_id</b> - le numéro d'identification du formulaire principal dans l'ensemble de données actuel, généralement le formulaire auquel appartient l'écran actif<br><b>\$entry_id</b> - l'identifiant d'entrée de l'enregistrement dans la base de données auquel appartient cette valeur dans ce formulaire particulier<br><b>\$relationship_id</b> - le numéro d'identification de la relation active, le cas échéant. Par défaut, la Relation Principale est la relation active, sauf si l'écran actif est spécifiquement défini pour utiliser autre chose.<br><b>\$entry</b> - l'entrée à laquelle appartient cette valeur, telle que rassemblée par la fonction gatherDataset de l'ensemble de données actuel. Convient pour la transmettre à la fonction d'affichage, mais il est recommandé de référencer plutôt les éléments par leurs variables de gestion:<br><br>Vous pouvez récupérer n'importe quelle valeur de l'ensemble de données actif en faisant référence aux gestions d'éléments en tant que variables, par exemple: \$activities_name. Cela vous donnera la valeur lisible de cet élément dans l'ensemble de données actuellement actif. Notez que le même gestion d'élément peut vous retourner des choses différentes selon la façon dont ce formulaire est inclus dans l'ensemble de données actuel lors de la sauvegarde de l'entrée. Par exemple, vous pourriez faire référence à un élément dans un autre formulaire, et ce formulaire est le formulaire principal de l'ensemble de données dans certains contextes, mais d'autres fois ce formulaire est utilisé comme un sous-formulaire. La valeur dérivée recevra des données différentes à différents moments, si elle est calculée dans des circonstances différentes. Lorsqu'il y a plusieurs entrées d'un formulaire dans l'ensemble de données, les gestions d'éléments sur ce formulaire retourneront un tableau de valeurs de toutes les entrées.");
define("_AM_ELE_DERIVED_NUMBER_OPTS","Si cette formule produit un nombre ...");
define("_AM_ELE_DESC","texte descriptif");
define("_AM_ELE_DESC_HELP","quoique vous tapiez ici, cela apparaitra comme cette ligne de texte le fait.");
define("_AM_ELE_DETAIL","Détails");
define("_AM_ELE_DISABLED", "Désactiver cet élément pour un groupe?");
define("_AM_ELE_DISPLAY","Afficher");
define("_AM_ELE_EDIT","Edition de l'élément : %s");
define("_AM_ELE_FICH",'Fichier');
define("_AM_ELE_FORM","Eléments du formulaire");
define("_AM_ELE_FORMLINK", "Options liées à un autre formulaire");
define("_AM_ELE_FORMLINK_DESC","Sélectionnez un champs d'un autre formulaire et utilisez ces entrées comme option pour la boîte de sélection. (ces paramètres remplaceront tout ceux effectués antérieurement.)");
define("_AM_ELE_FORMLINK_DESC_TEXTBOX","Si vous sélectionnez ici un autre élément du formulaire, alors le texte que les utilisateurs taperont dans cet élément sera comparé aux valeurs entrées dans les autres éléments. Si une correspondance est trouvée alors le texte écrit dans cet élément sera clicable dans l'écran \"Liste des Entrées\", et amènera les utilisateurs à l'entrée correspondante dans l'autre formulaire.");
define("_AM_ELE_FORMLINK_SCOPE", "Si les options sont liées -- ou sont de type {FULLNAMES} ou {USERNAMES} -- les limiter aux valeurs du groupe sélectionné ici.");
define("_AM_ELE_FORMLINK_SCOPEFILTER", "Si les options sont liées -- ou sont de type {FULLNAMES} ou {USERNAMES} -- les filtrer en se basant sur les propriétés de leurs entrées dans le formulaire source.");
define("_AM_ELE_FORMLINK_SCOPEFILTER_ADDCON", "Ajouter une autre condition");
define("_AM_ELE_FORMLINK_SCOPEFILTER_ALL", "Pas de filtre en action (effacer les filtres).");
define("_AM_ELE_FORMLINK_SCOPEFILTER_CON", "Filtrer les options basées sur ces conditions:");
define("_AM_ELE_FORMLINK_SCOPEFILTER_DESC", "Si vous liez à des valeurs d'un autre formulaire, vous souhaiterez peut être limiter les valeurs inclues dans cette liste en se basant sur certaines propriétés des valeurs dans l'autre formulaire.  Par exemple, si vous liez des noms de taches à un formulaire de taches, vous souhaiterez peut être ne voir que les taches incomplètes.  S'il y a une question dans le formulaire de taches demandant si la tache est complète, vous pouvez spécifier un filtre: \"Tache complètée = Non\".<br><br>Si les options sont de types {FULLNAMES} ou {USERNAMES}, et que vous utilisez un formulaire de profil personnalisé en conjonction avec le module d'enregistrement, vous pouvez filtrer les noms en vous basant sur le formulaire de profil.");
// la source des options d'un élément lié, dans son onglet Options
define("_AM_ELE_LINKSRC_LEGEND", "D'où viennent les options que l'utilisateur peut choisir ?");
define("_AM_ELE_LINKSRC_FORM", "Formulaire source");
define("_AM_ELE_LINKSRC_FORM_PLACEHOLDER", "Tapez pour trouver un formulaire");
define("_AM_ELE_LINKSRC_DISPLAY", "Élément(s) source");
define("_AM_ELE_LINKSRC_DISPLAY_DESC", "Les options sont les valeurs de ces éléments dans chaque entrée du formulaire. Si vous en cochez plusieurs, elles sont affichées ensemble. Pour cocher ou décocher plusieurs éléments à la suite, cliquez sur le premier, puis maintenez la touche Maj enfoncée et cliquez sur le dernier.");
define("_AM_ELE_LINKSRC_LIST_ALTERNATE", "Afficher d'autres éléments dans les listes d'entrées");
define("_AM_ELE_LINKSRC_LIST_DESC", "Les listes d'entrées peuvent afficher d'autres éléments que le formulaire. Par exemple, vous pourriez lier cet élément à un formulaire appelé « Liste des ateliers », qui contient le nom de chaque atelier et son numéro de code. Les gens choisissent un atelier par son nom, mais dans les listes d'entrées, vous voulez afficher le numéro de code. Ce réglage s'applique aussi quand cet élément fait partie d'un jeu de données obtenu avec l'API.");
define("_AM_ELE_LINKSRC_EXPORT_ALTERNATE", "Afficher d'autres éléments dans les feuilles de calcul exportées");
define("_AM_ELE_LINKSRC_EXPORT_DESC", "La feuille de calcul contiendra les valeurs de tous ces éléments dans la cellule de cet élément.");
define("_AM_ELE_LINKSRC_NO_ELEMENTS", "Le lien n'a pas été enregistré, car aucun élément n'a été choisi. Cochez au moins un élément sous « Élément(s) source » dans l'onglet Options.");
define("_AM_ELE_LINKSRC_OVERRIDE", "Lier à un autre élément que les éléments affichés");
define("_AM_ELE_LINKSRC_OVERRIDE_NONE", "Non, lier au premier élément affiché");
define("_AM_ELE_LINKSRC_OVERRIDE_DESC", "Le lien est normalement fait avec le premier élément coché sous « Élément(s) source » dans l'onglet Options. Ne choisissez un autre élément ici que si le lien doit être fait avec un élément qui n'est pas affiché en premier. L'élément lié détermine comment ce formulaire est relié à l'autre, ce qu'un instantané enregistre, où sont écrites les nouvelles valeurs tapées dans une boîte d'autocomplétion, et sur quoi reposent les options par défaut et leur ordre par défaut.");
define("_AM_ELE_LINKSRC_OVERRIDE_NO_FORM", "Choisissez d'abord, dans l'onglet Options, le formulaire d'où viennent les options.");
// mots pour le script de l'onglet Options
define("_AM_ELE_LINKSRC_JS_LOADING", "Chargement des éléments du formulaire...");
define("_AM_ELE_LINKSRC_JS_LOAD_FAILED", "Les éléments du formulaire n'ont pas pu être chargés. Enregistrez vos modifications et rechargez la page pour réessayer.");
define("_AM_ELE_LINKSRC_JS_NO_ELEMENTS", "Ce formulaire n'a aucun élément qui contient des données.");
define("_AM_ELE_LINKSRC_JS_OVERRIDE_NOTE", "Le lien est fait avec %s, choisi dans l'onglet Avancé.");

// ce que fait une liste avec saisie semi-automatique quand on tape autre chose que ses options (element_autocomplete_allownew.html)
define("_AM_ELE_NEWVALUES", "Quand une personne tape quelque chose qui ne correspond à aucun des choix :");
define("_AM_ELE_NEWVALUES_NO", "Afficher « Aucun résultat »");
define("_AM_ELE_NEWVALUES_YES", "Permettre d'enregistrer de nouvelles valeurs");
define("_AM_ELE_NEWVALUES_FORM", "Permettre de nouvelles valeurs, et laisser les gens remplir toute l'entrée pour chacune");
define("_AM_ELE_NEWVALUES_SCREEN", "Avec quel écran de formulaire les gens devraient-ils remplir la nouvelle entrée ?");
define("_AM_ELE_NEWVALUES_DEFAULT_SCREEN", "L'écran par défaut");
define("_AM_ELE_NEWVALUES_SCREEN_DESC", "Le formulaire s'ouvre dans un panneau sur le côté de la page, avec ce que la personne a tapé déjà rempli, ainsi que les valeurs que vous associez plus bas. Quand elle l'enregistre et ferme le panneau, la nouvelle entrée est sélectionnée. Les gens qui n'ont pas la permission d'ajouter des entrées au formulaire source peuvent quand même enregistrer la valeur qu'ils ont tapée, sans remplir le reste.");
define("_AM_ELE_FORMLINK_SCOPEFILTER_REFRESHHINT","(Si la première liste est vide, cliquer sur le bouton 'Ajouter une autre condition' pour la rafraichir it.)");
define("_AM_ELE_FORMLINK_SCOPELIMIT_NO", "Utiliser tous ces groupes");
define("_AM_ELE_FORMLINK_SCOPELIMIT_YES", "Utiliser seulement les groupes dont l'utilisateur est actuellement membre");
define("_AM_ELE_FORMLINK_SCOPE_ALL", "Utiliser tous les groupes");
define("_AM_ELE_FORMLINK_SCOPE_NONE", "Aucun groupe (rien n'est inclus)");
define("_AM_ELE_FORMLINK_SCOPE_DESC", "Les groupes que vous avez sélectionnés définissent le total des options possibles à utiliser...  De façon optionnelle, vous pouvez choisir d'avoir le groupe des membres de l'utilisateur actuel pour limiter les options plus en avant.  Dans ce cas, les groupes que vous avez sélectionnés seront ignorés si l'utilisateur en cours n'est pas aussi un membre de ce groupe.");
define("_AM_ELE_FORMLINK_TEXTBOX", "Associer les valeurs avec un autre élément du formulaire");
define("_AM_ELE_GRAS","Gras");
define("_AM_ELE_GRID", "Table d'éléments existants(a placer AVANT les éléments qu'il contient)");
define("_AM_ELE_GRID_BACKGROUND", "Ombre d'arrière plan");
define("_AM_ELE_GRID_BACKGROUND_HOR", "Alterner les ombres dans chaque ligne du tableau");
define("_AM_ELE_GRID_BACKGROUND_VER", "Alterner les ombres dans chaque colonne du tableau");
define("_AM_ELE_GRID_COL_CAPTIONS", "Entrez les légendes pour les colonnes de ce tableau");
define("_AM_ELE_GRID_COL_CAPTIONS_DESC", "Chaque tableau est une grille de colonnes et de lignes. Le haut du tableau a une légende dans chaque cellule pour définir les en-têtes de chaque colonne.  Tapez le texte que vous souhaitez en légende, séparé par des virgules.  S'il est trop long, cela marchera peut être mieux visuellement de mettre chaque légende sur une ligne.");
define("_AM_ELE_GRID_HEADING", "Quel texte doit apparaître dans l'intitulé de ce tableau?");
define("_AM_ELE_GRID_HEADING_NONE", "Pas d'en-tête");
define("_AM_ELE_GRID_HEADING_SIDE", "L'intitulé doit être à coté comme un élément régulier");
define("_AM_ELE_GRID_HEADING_SIDEORTOP", "S'il y a un intitulé, ou doit-il apparaitre?");
define("_AM_ELE_GRID_HEADING_TOP", "L'intitulé devrait être au-dessus de la grille, et la grille aura une largeur de deux colonnes du formulaire");
define("_AM_ELE_GRID_HEADING_USE_CAPTION", "La légende tapée ci dessus");
define("_AM_ELE_GRID_HEADING_USE_FORM", "Le titre du formulaire");
define("_AM_ELE_GRID_ROW_CAPTIONS", "Entrez les légendes pour les lignes de ce tableau");
define("_AM_ELE_GRID_ROW_CAPTIONS_DESC", "Chaque tableau est une grille de colonnes et de rangées. Le côté gauche de la table a une légende dans chaque cellule au début de chaque ligne. Tapez le texte que vous souhaitez utiliser pour les légendes, séparées par des virgules. Si vos légendes sont longues, c'est mieux visuellement de mettre chaque légende sur sa propre ligne.");
define("_AM_ELE_GRID_START", "Choisissez le premier élément qui apparaitra dans le coin en haut à gauche du tableau");
define("_AM_ELE_GRID_START_DESC", "Chaque tableau aura un nombre d'éléments, équivalent aux lignes multipliées par les colonnes.  ie: avec 3 lignes et 4 colonnes, vous aurez 12 éléments. Le premier élément apparait en haut à gauche, et le suivant dans la case à droite.  A la fin d'une ligne l'élément suivant apparait dans la ligne suivante.  Les éléments apparaissent dans le même ordre que dans le formulaire ; Les 11 elements après le premier seront utilisés, assurez vous donc de l'ordre.");
define("_AM_ELE_IB_CLASS","Classe CSS pour la rangée:");
define("_AM_ELE_IB_DESC","La légende ne s'affiche pas. Seul le texte de cette case apparaît sur l'écran, dans une ligne unique couvrant les deux colonnes du formulaire.");
define("_AM_ELE_INSERTBREAK","Contenu HTML pour cette ligne");
define("_AM_ELE_ITALIQ","Italique");
define("_AM_ELE_MAX_LENGTH","Longueur maximale");
define("_AM_ELE_HOLDSHTML", "Les valeurs contiennent une mise en forme HTML. L'afficher dans les listes et en lecture seule");
define("_AM_ELE_HOLDSHTML_DESC", "À utiliser pour des réglages saisis par un administrateur, comme un statut avec sa propre couleur, que d'autres formulaires affichent. La mise en forme est filtrée par sécurité : les scripts, les boutons et les champs de formulaire sont retirés, et les valeurs ne sont pas raccourcies dans les listes. Les listes des formulaires liés à cette case affichent aussi la mise en forme, et les listes déroulantes affichent le texte sans elle. N'activez cette option que si les personnes qui peuvent écrire dans cette case doivent pouvoir mettre en forme ce que les autres voient.");
define("_AM_ELE_MODIF","Aire de saisie de texte non modifiable");
define("_AM_ELE_MODIF_ONE","Texte a afficher (couvrant toutes les cellules)");
define("_AM_ELE_MULTIPLE","Autoriser la sélection multiple");
define("_AM_ELE_NOM_SEP","Nom de la séparation");
define("_AM_ELE_NUMBER_OPTS","Si un nombre est tapé...");
define("_AM_ELE_NUMBER_OPTS_DEC","Nombre de place pour les décimales:");
define("_AM_ELE_NUMBER_OPTS_DECSEP","Séparer les décimales avec ce caractère (ie: '.'):");
define("_AM_ELE_NUMBER_OPTS_DESC","Utiliser cette option pour contrôler comment se comporteront les décimales et chiffres, et comment ils seront affichés sur cet écran.");
define("_AM_ELE_NUMBER_OPTS_PREFIX","Afficher les nombres avec ce préfixe (ie: '$'):");
define("_AM_ELE_NUMBER_OPTS_SEP","Séparer les centaines avec ce caractère (ie: ','):");
define("_AM_ELE_OPT","Options");
define("_AM_ELE_OPT_DESC","Cocher la boîte de sélection avec des valeurs par défaut");
define("_AM_ELE_OPT_DESC1","<br />Seule la première sélectionnée sera utilisée si le mode de sélection multiple n'est pas autorisé");
define("_AM_ELE_OPT_DESC2","Choisissez la valeur par défaut en vérifiant les boutons radio");
define("_AM_ELE_OPT_DESC_CHECKBOXES","Tick the check boxes for selecting default values<br>Boxes with no text in them will be ignored when you click <i>Save</i>");
define("_AM_ELE_OPT_UITEXT", "The text visible to the user can be different from what is stored in the database.  This is useful if you want to have numbers saved in the database, but text visible to the user so they can make their selection.  To do this, use the \"pipe\" character (usually above the Enter key) like this:  \"10|It has been 10 days since I visited this website\"");
define("_AM_ELE_ORDER","Ordre");
define("_AM_ELE_OTHER", 'For an option of "Other", put {OTHER|*number*} in one of the text boxes. e.g. {OTHER|30} generates a text box with 30 chars width.');
define("_AM_ELE_PDS","poids");
define("_AM_ELE_PRIVATE","Privé");
define("_AM_ELE_RADIO","Boutons radio");
define("_AM_ELE_REQ","Requis");
define("_AM_ELE_REQ_USELESS","Non utilisable pour les boîtes de sélection, cases à cocher et boutons radio");
define("_AM_ELE_RGE","Rouge");
define("_AM_ELE_ROWS","Lignes");
define("_AM_ELE_TEXTAREA_LIMIT_QUESTION","Y a-t-il une limite sur ce que les utilisateurs peuvent écrire dans ce champ ?");
define("_AM_ELE_TEXTAREA_LIMIT_NONE","Pas de limite");
define("_AM_ELE_TEXTAREA_LIMIT_CHARS","Limite de caractères");
define("_AM_ELE_TEXTAREA_LIMIT_WORDS","Limite de mots");
define("_AM_ELE_TEXTAREA_LIMIT_NUMBER","Nombre limite");
define("_AM_ELE_SELECT","Boîte de sélection");
define("_AM_ELE_SELECTED","Sélection");
define("_AM_ELE_SELECT_NONE","aucun élément sélectionné");
define("_AM_ELE_SEP","Ligne de séparation");
define("_AM_ELE_SIZE","Taille");
define("_AM_ELE_SOUL","Souligné");
// subforms
define("_AM_ELE_SUBFORM", "Sous formulaire (venant d'un inter-relation de formulaires)");
define("_AM_ELE_SUBFORM_BLANKS", "How many blank spaces should be shown for this subform when the page first loads?");
define("_AM_ELE_SUBFORM_DESC", "When you display the current form as part of a Relationship, the subform interface can be included in the form.  The subform interface allows users to create and modify entries in a related subform without leaving the main form.  The list here shows all the possible subforms from all Relationships that this form is part of.");
define("_AM_ELE_SUBFORM_ELEMENTS", "Which elements should be displayed as part of the subform interface?");
define("_AM_ELE_SUBFORM_ELEMENTS_DESC", "About three or four elements from the subform can be displayed comfortably as part of the main form.  More than four elements starts to make the interface cluttered.  You can choose which elements you want to display by selecting them from this list.  Users can always modify all elements by clicking a button next to each subform entry that it listed in the main form.<br><br>You do not need to choose the element that joins the subform to the mainform; Formulize will automatically populate that element with the correct values for you.");
define("_AM_ELE_SUBFORM_FORM", "Quel formulaire voulez vous inclure en tant que sous formulaire?");
define("_AM_ELE_SUBFORM_HEADINGSORCAPTIONS", "Chaque élément doit-il être nommé par son en-tête de colonne ou sa légende?");
define("_AM_ELE_SUBFORM_HEADINGSORCAPTIONS_CAPTIONS", "Légendes");
define("_AM_ELE_SUBFORM_HEADINGSORCAPTIONS_HEADINGS", "En-têtes de colonnes (les légendes seront utilisées pour les éléments n'ayant pas d'en-têtes");
define("_AM_ELE_SUBFORM_IFFORM", "Screen for displaying each entry:");
define("_AM_ELE_SUBFORM_SCREEN", "Which screen should be used to display each entry?");
define("_AM_ELE_SUBFORM_SCREEN_HELP", "The screen will be used for subform entries displayed as a form, or for displaying the entry in a row when its view button is clicked.");
define("_AM_ELE_SUBFORM_NONE", "Pas de sous formulaires valides - définissez d'abord un inter-relation");
define("_AM_ELE_SUBFORM_NEW", "Ajouter un formulaire nouveau");
define("_AM_ELE_SUBFORM_REFRESH", "Refresh elements list to match selected form");
define("_AM_ELE_SUBFORM_VIEW", "Montrer les boutons<i>Voir</i> a coté de chaque entrée du sous formulaire?");
define("_AM_ELE_SUBFORM_VIEW_DESC", "The <i>View</i> buttons let users click through to the complete entry in the subform.  This may be useful when only some elements in the subform are visible in the main interface.");
define("_AM_ELE_TAILLEFICH","Taille maximale du fichier");
define("_AM_ELE_TAREA","Aire de saisie de texte");
define("_AM_ELE_TEXT","Boîte texte");
define("_AM_ELE_TEXT_DESC","{NAME} imprimera le nom complet;<br />{UNAME} imprimera le nom de l'utilisateur;<br />{EMAIL} imprimera l'email de l'utilisateur");
define("_AM_ELE_TEXT_DESC2","<br />PHP Code is the only situation where more than one line of this box will be read.");
define("_AM_ELE_TYPE","Que doivent écrire les gens dans cette aire de texte?");
define("_AM_ELE_TYPEMIME",'Types autorisés');
define("_AM_ELE_TYPE_DESC","Choisissez 'Nombres uniquement' pour enlever les caractères non numériques de l'entrée lorsque celle ce est sauvegardée. C'est particulièrement utile quand vous avez prévu de faire des opérations mathématiques avec ces données");
define("_AM_ELE_TYPE_NUMBER","Nombres uniquement");
define("_AM_ELE_TYPE_STRING","N'importe quoi");
define("_AM_ELE_UPLOAD","Joindre un fichier");
define("_AM_ELE_YN","Simple bouton radio oui/non");
define("_AM_FORMLINK_NONE", "aucun lien -- options courante en action");
define("_AM_FORMLINK_NONE_TEXTBOX", "Pas d'association effective");
define("_AM_FORMULIZE_ADD_NEW_SCREEN_OF_TYPE", "Ajouter un nouveau Screen de ce type:");
define("_AM_FORMULIZE_ADD_SCREEN_NOW", "Ajouter maintenant!");
define("_AM_FORMULIZE_CONFIRM_SCREEN_DELETE", "Etes vous sur de vouloir effacer ce Screen?  Merci de confirmer!");
define("_AM_FORMULIZE_CONFIRM_SCREEN_DELETE_PAGE", "Etes vous sur de vouloir effacer cette page?  Merci de confirmer!");
define("_AM_FORMULIZE_DEFINED_SCREENS", "Screens disponibles pour ce formulaire");
define("_AM_FORMULIZE_DELETE_SCREEN", "Effacer");
define("_AM_FORMULIZE_DELETE_THIS_PAGE", "Effacer cette page");
define("_AM_FORMULIZE_SCREEN_ADDPAGE", "Ajouter une autre page");
define("_AM_FORMULIZE_SCREEN_A_PAGE", "Elements du formulaire à afficher sur cette page");
define("_AM_FORMULIZE_SCREEN_BUTTONTEXT", "Le texte du lien que les utilisateurs auront à la fin du formulaire");
define("_AM_FORMULIZE_SCREEN_CONS_ADDCON", "Ajouter une autre condition condition");
define("_AM_FORMULIZE_SCREEN_CONS_HELP", "Les conditions sont très utiles pour faire apparaitre un texte en fonction des réponses effectuées sur la page précédente.  Sélectionnez les questions de la page précédente et spécifiez les réponses qui feront que cette page s'affichera.");
define("_AM_FORMULIZE_SCREEN_CONS_NONE", "Toujours afficher cette page");
define("_AM_FORMULIZE_SCREEN_CONS_PAGE", "Conditions pour afficher cette page");
define("_AM_FORMULIZE_SCREEN_CONS_YES", "N'afficher que si les conditions suivantes sont réunies:");
define("_AM_FORMULIZE_SCREEN_FORM", "Créer ou modifier un Screen");
// l'onglet Options d'un écran de formulaire
define("_AM_FORMULIZE_SCREEN_MP_APPEARANCE", "Apparence");
define("_AM_FORMULIZE_SCREEN_MP_SHOWTABS", "Afficher les onglets de navigation en haut du formulaire");
define("_AM_FORMULIZE_SCREEN_MP_BUTTONS", "Afficher ces boutons au bas du formulaire :");
define("_AM_FORMULIZE_SCREEN_MP_SHOWPREVBUTTON", "Enregistrer et revenir");
define("_AM_FORMULIZE_SCREEN_MP_SHOWSAVEBUTTON", "Enregistrer");
define("_AM_FORMULIZE_SCREEN_MP_SHOWCLOSEBUTTON", "Fermer");
define("_AM_FORMULIZE_SCREEN_MP_SHOWNEXTBUTTON", "Enregistrer et continuer");
define("_AM_FORMULIZE_SCREEN_MP_BUTTONS_DESC", "Sur la première page, Enregistrer et revenir s'appelle Enregistrer et quitter, et quitte le formulaire. Sur la dernière page, Enregistrer et continuer s'appelle Enregistrer et terminer.");
define("_AM_FORMULIZE_SCREEN_MP_NEXT_FORCED", "Un formulaire qui a une page de remerciement a toujours le bouton Enregistrer et continuer, car c'est ce bouton qui mène à la page de remerciement.");
define("_AM_FORMULIZE_SCREEN_MP_SHOWPAGEINDICATOR", "Afficher « page 1 de X »");
define("_AM_FORMULIZE_SCREEN_MP_SHOWPAGESELECTOR", "Afficher la liste déroulante pour choisir une page");
define("_AM_FORMULIZE_SCREEN_MP_SHOWPAGETITLES", "Afficher le titre de la page en haut du formulaire");
define("_AM_FORMULIZE_SCREEN_MP_SHOWTHANKSPAGE", "Afficher une page de remerciement à la fin du formulaire");
define("_AM_FORMULIZE_SCREEN_MP_THANKSPAGE_FORCED", "Ce formulaire a un texte pour sa page de remerciement, dans l'onglet Texte, donc il affiche toujours la page de remerciement. Pour la retirer, videz ce texte.");
define("_AM_FORMULIZE_SCREEN_MP_BUTTONSTEXT", "Boutons, textes et comportement");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD_LEGEND", "Après l'enregistrement d'une nouvelle entrée");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD", "Comment le formulaire doit-il se recharger, une fois qu'une nouvelle entrée a été enregistrée ?");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD_ENTRY", "Le recharger avec l'entrée que l'utilisateur vient de créer");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD_BLANK", "Le recharger vide, pour créer une autre entrée");
define("_AM_FORMULIZE_SCREEN_MP_RELOAD_DESC", "Ne s'applique qu'aux formulaires d'une seule page. Quand l'utilisateur arrive d'une liste d'entrées, ce réglage est ignoré, et c'est le bouton sur lequel il a cliqué qui compte (le bouton Ajouter une entrée ou le bouton Ajouter plusieurs entrées).");
define("_AM_FORMULIZE_SCREEN_DONEDEST", "Où vont les utilisateurs quand ils quittent ce formulaire ?");
define("_AM_FORMULIZE_SCREEN_DONEDEST_BACK", "Ils reviennent à la page précédente");
define("_AM_FORMULIZE_SCREEN_DONEDEST_URL", "Une adresse précise");
define("_AM_FORMULIZE_SCREEN_DONEDEST_URL_DESC", "Si la dernière page du formulaire a des questions, utilisez l'adresse d'une page de Formulize, sinon les réponses de cette page ne seront pas enregistrées.");
define("_AM_FORMULIZE_SCREEN_THANKYOULINKTEXT", "Quel est le texte du lien vers la destination finale, sur la page de remerciement ?");
define("_AM_FORMULIZE_SCREEN_LEAVEBUTTONTEXT", "Texte du bouton Enregistrer et quitter");
define("_AM_FORMULIZE_SCREEN_PREVBUTTONTEXT", "Texte du bouton Enregistrer et revenir");
define("_AM_FORMULIZE_SCREEN_SAVEBUTTONTEXT", "Texte du bouton Enregistrer");
define("_AM_FORMULIZE_SCREEN_CLOSEBUTTONTEXT", "Texte du bouton Fermer");
define("_AM_FORMULIZE_SCREEN_NEXTBUTTONTEXT", "Texte du bouton Enregistrer et continuer");
define("_AM_FORMULIZE_SCREEN_FINISHBUTTONTEXT", "Texte du bouton Enregistrer et terminer");
define("_AM_FORMULIZE_SCREEN_INSERTPAGE", "Insérer une nouvelle page ici");
define("_AM_FORMULIZE_SCREEN_INTRO", "Texte en introduction pour la première page du formulaire");
define("_AM_FORMULIZE_SCREEN_LOE_ADDCUSTOMBUTTON", "Ajouter un bouton personnalisé");
define("_AM_FORMULIZE_SCREEN_LOE_ADDCUSTOMBUTTON_EFFECT", "Ajouter un effet pour ce bouton");
define("_AM_FORMULIZE_SCREEN_LOE_BLANK_DEFAULTVIEW", "Utiliser une vue vierge par défaut (ie: aucune entrée affichée)");
define("_AM_FORMULIZE_SCREEN_LOE_BOTTOMTEMPLATE", "Template pour la portion basse de la page, sous la liste:");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTON1", "Quel texte doit être sur le '");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTON2", "' bouton?");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTONINTRO", "Specifier quels boutons doivent être inclus dans ce Screen:");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTON_SECTION1", "You can change the text on the buttons below.  Also, if you use a custom Top or Bottom Template, these buttons will be available there.");
define("_AM_FORMULIZE_SCREEN_LOE_BUTTON_SECTION2", "You can change the text on the buttons below.  If you use a custom List Item Template, these buttons will not appear on the screen by default, but you can use a custom Top or Bottom Template to specifically include them.");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTH", "Quelle largeur, en pixels, chaque colonne doit-elle avoir ?");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE", "Comment la largeur des colonnes de la liste doit-elle être déterminée ?");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE_NATURAL", "Largeur naturelle - chaque colonne s'ajuste à son contenu<br>");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE_FULL", "Pleine largeur - le tableau s'étend pour occuper tout l'espace disponible<br>");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE_FIT", "Ajustée à l'écran - les colonnes se partagent l'espace disponible, et le texte passe à la ligne pour que la liste tienne sans défiler horizontalement<br>");
define("_AM_FORMULIZE_SCREEN_LOE_COLUMNWIDTHMODE_FIXED", "Largeur fixe en pixels - toutes les colonnes ont la même largeur, en pixels");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_COLUMNWIDTHMODE", "Avec la largeur naturelle ou une largeur fixe en pixels, si le tableau obtenu est plus étroit que l'espace disponible, il semble tout de même s'étendre jusqu'au bout de cet espace. L'ajustement à l'écran convient aux listes que l'on consulte sur un téléphone. Une adresse web ou un courriel trop long pour sa colonne passe aussi à la ligne.");
define("_AM_FORMULIZE_SCREEN_LOE_CONFIGINTRO", "Specify which configuration options you want to use:");
define("_AM_FORMULIZE_SCREEN_LOE_CONFIG_SECTION1", "The configuration options below have an effect regardless of whether you use a custom List Item Template.");
define("_AM_FORMULIZE_SCREEN_LOE_CONFIG_SECTION2", "Most configuration options below have NO effect if you use a custom List Item Template, except as noted.");
define("_AM_FORMULIZE_SCREEN_LOE_CURRENTVIEWLIST", "Quel texte d’introduction pour la liste des  'Vues en cours'");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON", "Bouton personnalisé");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTONINTRO", "Specifier un ou des boutons personnalisés pour ce screen:");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTONINTRO2", "Les boutons personnalisés peuvent être ajoutés au-dessus, ci-dessous, ou à l'intérieur d'une liste, en utilisant les modèles (voir ci-dessous). Vous devez spécifier quels sont les effets que chaque bouton personnalisé devrait avoir. Par exemple, un bouton personnalisé portant la mention «Annuler l'abonnement» peut mettre à jour un élément de formulaire appelé «date de fin d'abonnement, et y mettre la date d'aujourd'hui comme valeur.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO", "Quelles entrées doivent être modifiées lorsque ce bouton est cliqué?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_ALL", "Toutes les entrées dans ce formulaire");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_CODE", "Aucune.  Charger un code php lorsque ce bouton est cliqué.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_CODE_ONCE", "Aucune.  Charger un code php lorsque ce bouton est cliqué, un temps pour tous les choses.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_CUSTOM_HTML", "Aucune.  Utiliser le PHP pour générer du HTML précisément à l’endroit ou ce code apparait.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_INLINE", "Only the entry on the line where the button is (only works if this button appears on every line)");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEW", "Le bouton devrait créer une nouvelle entrée dans ce formulaire");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEWPERSELECTED", "Le bouton devrait créer une nouvelle entrée dans ce formulaire pour chaque case qui est cochée");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEWPERSELECTED_OTHER", "' pour chaque case qui est cochée");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_NEW_OTHER", "Le bouton devrait créer une nouvelle entrée dans ce formulaire '");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_APPLYTO_SELECTED", "Seulement les entrées selectionnées (ne marche que si les cases à cocher sont activées plus haut)");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_BUTTONTEXT", "Quel texte doit apparaitre sur ce bouton?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_DELETE", "Effacer ce bouton");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT", "Nombre d'effet");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION", "Effectuer cette action?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_APPEND", "Ajouter la valeur spécifiée à la fin de la valeur actuelle");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_REMOVE", "Supprimer la valeur spécifiée de la valeur actuelle");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ACTION_REPLACE", "Supprimer la valeur actuelle avec la valeur spécifiée");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_CODE_DESC", "Entrez le code PHP devant être exécuté lors du clic sur le bouton.  Vous pouvez utiliser les variables globales type \$formulize_thisEntryId pour accéder au numéroID de l'entrée de la ligne sur laquelle le bouton a été cliqué, ou si le bouton n'apparait pas sur toutes les lignes le code sera effectué une fois pour toutes les lignes sélectionnées, et \$formulize_thisEntryId contiendra l'ID des différentes boites cochées.  If the button is not inline and no checkboxes were checked, then the code will be run once and \$formulize_thisEntryId will be blank.  You can use <i>gatherHiddenValue('</i>handle<i>');</i> to retrieve the value of a specific field from a selected entry.  Use hidden elements above to send those values.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_CODE_ONCE_DESC", "Entrez le code PHP devant être exécuté lors du clic sur le bouton.  Vous pouvez utiliser le variable type \$formulize_entryIds pour accéder des numéroID des entrées pour toutes les lignes sélectionnées.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_CUSTOM_HTML_DESC", "Entrez le code PHP that should be executed to render this \"button\".  This is useful in conjunction with the \"appear on every line\" setting, so you can insert some HTML into a column of the list.  Use <i>getValue(\$entry, \$handle);</i> to include the value of any field form the current entry.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_DELETE", "Effacer cet effet");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_DESC", "Specify the element that should be affected, the action that should be performed on that element, and the value to use.  The value can contain PHP code, including <i>gatherHiddenValue('</i>handle<i>');</i> to retrieve the value of a specific field from a selected entry.  Use hidden elements above to send those values.  To use PHP code, the last line of the value should be <i>\$value = \$something;</i>");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_ELEMENT", "Affecter quel élément?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_EFFECT_VALUE", "Utiliser cette valeur?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_HANDLE", "Quelle nom ou numéro de référence est utilisé pour appeler ce bouton?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_INLINE", "Est ce que ce bouton doit apparaitre sur chaque ligne de la liste des entrées?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_INLINE_DESC", "If no, then the button will be available in the Top and Bottom Templates.  If yes, the button will appear in the list, or will be available in the List Item Template if you use one.");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_MESSAGETEXT", "Quel texte doit apparaitre en haut de l'écran lorsque ce bouton est cliqué?");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_NEW", "Nouveau bouton personnalisé");
define("_AM_FORMULIZE_SCREEN_LOE_DECOLUMNS", "Sélectionnez toutes les colonnes où vous souhaitez que les informations soient directement modifiables, plutôt que sous forme de texte statique:");
define("_AM_FORMULIZE_SCREEN_LOE_DEFAULTVIEW", "Which published view should be used as the default view?");
define("_AM_FORMULIZE_SCREEN_LOE_DEFAULTVIEWLIMIT", "Include all views");
define("_AM_FORMULIZE_SCREEN_LOE_DESAVETEXT", "If you have selected any columns to display as form elements, what text should be used on a 'Submit' button below the list of entries?");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_COLUMNWIDTH", "Ne s'applique que si « Largeur fixe en pixels » est choisie ci-dessus.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_DECOLUMNS", "<b>WARNING:</b> do not enable the checkboxes above if you are displaying any checkbox elements in the list!");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_DEFAULTVIEW", "If you are customizing the List Item Template, the default view will still be used to control which entries are initially included in the list.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_ENTRIESPERPAGE", "Set to '0' to have all entries appear on one page.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_HIDDENCOLUMNS", "This option is useful if you need some text on the screen to be sent back in <i>\$_POST</i> as part of the next page load.  You can use <i>gatherHiddenValue('</i>handle<i>');</i> in a custom button access the values you receive.  Any columns you choose will still be displayed normally in the list, in addition to having the hidden form elements created.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_LEAVEBLANK", "Leave blank to turn this button off");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_LEAVEBLANK_LIST", "Leave blank to turn off the list");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_LIMITVIEWS", "If you include the basic views (\"Entries by...\"), then the selected view will switch to a basic view when the user makes a change, such as a sort or Quicksearch.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_LISTTEMPLATE", "If you specify a List Item Template, certain buttons and configuration options mentioned above may be unavailable.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_REPEATHEADERS", "Repeating the headings makes it easier for users to know what column they are looking at when they scroll through the list.  Set to '0' to have headings only at the top of the list.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_TEXTWIDTH", "Mettez à '0' pour aucune limite.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_TOPTEMPLATE", "If you turn off the scrollbox, and do not use the Export buttons, then the code you type here and in the List and Bottom Templates, will all be drawn to the screen consecutively.  This means you can start a table in the Top Template, specify the &lt;tr&gt; tags in the List Item Template and close the  table in the Bottom Template.  Essentially, these three Templates give you control over the entire page layout.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_USECHECKBOXES", "If you use a custom List Item Template, this option will control whether the <i>\$selectionCheckbox</i> variable is set for each row in the list.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_USEHEADINGS", "Without headings at the top of columns, no one will be able to sort the entries in the view.");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_USESEARCH", "If the 'Quicksearch' boxes are turned off, they will still be available in the Top and Bottom Templates (see below).");
define("_AM_FORMULIZE_SCREEN_LOE_DESC_USEWORKING", "If the user is likely to click the back button in your interface, turning off this message may improve usability.");
define("_AM_FORMULIZE_SCREEN_LOE_DVALL", "Entrées par tous les groupes");
define("_AM_FORMULIZE_SCREEN_LOE_DVGROUP", "Entrées pour le groupe de l'utilisateur");
define("_AM_FORMULIZE_SCREEN_LOE_DVMINE", "Entrées par l'utilisateur en cours");
define("_AM_FORMULIZE_SCREEN_LOE_EDIT_VIEW", "Configurer les vues disponibles pour ce screen");
define("_AM_FORMULIZE_SCREEN_LOE_EDIT_VIEW_DETAILS", "Ce lien ouvrira une nouvelle page qui montrera la version principale de la liste des entrées, d'où vous pouvez gérer les vues. Si une relation est trouvée avec ce screen, alors elle sera active sur la page ouverte.");
define("_AM_FORMULIZE_SCREEN_LOE_ENTRIESPERPAGE", "Combien d'entrées de la liste devraient apparaitre sur chaque page?");
define("_AM_FORMULIZE_SCREEN_LOE_HIDDENCOLUMNS", "Sélectionnez toutes les colonnes où vous souhaitez que la valeur actuelle de chaque entrée soit inclus dans la liste comme un élément de formulaire cachés");
define("_AM_FORMULIZE_SCREEN_LOE_LIMITVIEWS", "If the 'Current View' list is in use, include these views:");
define("_AM_FORMULIZE_SCREEN_LOE_LISTTEMPLATE", "Template for each entry in the list portion of the page:");
define("_AM_FORMULIZE_SCREEN_LOE_LISTTEMPLATE_HELPINTRO_FORM", "Below is a list of element IDs for all the elements in this form. Use them with the <i>display</i> function.");
define("_AM_FORMULIZE_SCREEN_LOE_LISTTEMPLATE_HELPINTRO_FRAMEWORK", "Below is a list of handles for all the form elements in this Relationship.  Use them with the <i>display</i> function.");
define("_AM_FORMULIZE_SCREEN_LOE_NOPUBDVIEWS", "Il n'y a pas de vue publiée pour ce formulaire");
define("_AM_FORMULIZE_SCREEN_LOE_NOVIEWSAVAIL", "Il n'y a aucune vue disponible");
define("_AM_FORMULIZE_SCREEN_LOE_REPEATHEADERS", "Si vous utilisez des en-têtes, au bout de combien de lignes doivent-ils se répéter?");
define("_AM_FORMULIZE_SCREEN_LOE_TEMPLATEINTRO", "Specify any custom template options for this screen:");

define("_AM_FORMULIZE_SCREEN_MULTIPAGE_TEMPLATES", "Mise en page du formulaire Multi page:");
define("_AM_FORMULIZE_SCREEN_MULTIPAGE_TEMPLATES_HELP", "<p>Les variables suivantes pourront être utilisées dans ces modèles pour générer certains textes ou éléments de l'interface utilisateur UI:</p>
<ul>
<li>\$currentPage</li>
<li>\$totalPages</li>
<li>\$nextPageButton</li>
<li>\$previousPageButton</li>
<li>\$pageSelectionList &mdash; dessine la liste déroulante pour sauter vers une nouvelle page</li>
<li>\$skippedPagesMessage &mdash; le message disant qu'une ou plusieurs pages ont été ignorées, ce sera vide si ce n'est pas le cas</li>
</ul>
<p>De plus, dans les modèles pour les éléments, les variables suivantes sont disponibles.  Le modèle pour les éléments sera utilisé plusieurs fois, une fois par élément de la page.  Dans chaque cas, ces variables se référeront à l'élément en train d'être affiché.</p>
<ul>
<li>\$elementCaption &mdash; le texte de la question actuelle</li>
<li>\$elementDescription &mdash; le texte de description ou d'aide pour cet élément</li>
<li>\$elementMarkup &mdash; le code HTML pour générer la question sur la page</li>
<li>\$element_id &mdash; L'ID de l'élément qui est généré</li>
<li>\$elementObjectForRendering &mdash; l'objet qui a été préparé, basé sur les réglages de l'élément, et qui a été utilisé pour générer le balisage.  Ce n'est pas la même chose que l' Element Object dans l'API Formulize, qui contient simplement tous ces réglages.  Utilisez cet objet si vous avez besoin d'avoir la légende, comme préparé dans l'élément actuel s'il été généré, si, par exemple, vous utilisez un élément personnalisé qui change le texte de légende au moment où il est généré.</li>
</ul>");
define("_AM_FORMULIZE_SCREEN_MULTIPAGE_TEMPLATES_INTRO", "Laissez blanc pour voir l'aspect par défaut.  Actuellement toutes les modifications ne sont pas supportées pour générer les éléments dans des modèles personnalisés.  Les conditions des éléments seront ignorées, même si des éléments sont requis pour certaines validations.");
define("_AM_FORMULIZE_SCREEN_TOPTEMPLATE", "Modèle pour la partie haute de la page, au dessus du formulaire");
define("_AM_FORMULIZE_SCREEN_ELEMENTTEMPLATE", "Ce modèle sera utilisé une fois pour dessiner chaque élément de la page");
define("_AM_FORMULIZE_SCREEN_BOTTOMTEMPLATE", "Modèle pour le bas de la page, sous le formulaire");
define("_AM_FORM_DATATYPE_CHAR1","Stocker exactement comme le texte, ");
define("_AM_FORM_DATATYPE_CHAR2"," caractères de long (char)");
define("_AM_FORM_DATATYPE_CONTROLS","How should the data for this element by stored in the database?");
define("_AM_FORM_DATATYPE_CONTROLS_DESC","<b>Elements that will only contain numbers should use a numeric type, so that sorting and calculations work optimally.</b><br><br>This is an advanced option that you can use to control the MySQL datatype that is used in the underlying database field for this element.  The value in ( ) shows which datatype will be used.<br><br>If you don't know what all this means, then just accept the defaults.  Formulize can intelligently select appropriate values for regular text boxes based on the 'numbers only' setting, and the number formatting options.");
define("_AM_FORM_DATATYPE_DECIMAL1","Stocker comme un nombre avec ");
define("_AM_FORM_DATATYPE_DECIMAL2"," places pour les décimales (decimal)");
define("_AM_FORM_DATATYPE_INT","Stocker comme nombre avec <b>aucune</b> place pour les décimales (int)");
define("_AM_FORM_DATATYPE_OTHER","Continuer en utilisant ce type de données: ");
define("_AM_FORM_DATATYPE_TEXT","Peu importe (text)");
define("_AM_FORM_DATATYPE_TEXT_NEWTEXT","Let Formulize figure it out, based on the 'numbers only' setting, and the number formatting options");
define("_AM_FORM_DATATYPE_VARCHAR1","Stocker comme du texte, jusqu'à un maximum de ");
define("_AM_FORM_DATATYPE_VARCHAR2"," caractères (varchar)");
define("_AM_FORM_DISABLED_ALLGROUPS", "Désactivé pour tous les groupes");
define("_AM_FORM_DISABLED_EXTRA", "Use this option to make this element inactive for certain groups.  The element will still be shown to users according to the display option above, but you can use this option to disable the element so users cannot change its value.  This option currently works only for textboxes and textarea boxes.");
define("_AM_FORM_DISABLED_NOGROUPS", "Désactivé pour aucun groupe");
define("_AM_FORM_DISPLAY_ALLGROUPS", "Tous les groupes ayant une permission pour ce formulaire");
define("_AM_FORM_DISPLAY_EXTRA", "Use this list to display certain elements to only certain groups when the form is shown.  Meant for situations where users in different groups should see different parts of the same form.  Normally, you can leave this on 'All groups'.");
define("_AM_FORM_DISPLAY_MULTIPLE","Personnalisé");
define("_AM_FORM_DISPLAY_NOGROUPS", "Aucun groupe");
define("_AM_FORM_FORCEHIDDEN", "Include as a hidden element for users who can't see it");
define("_AM_FORM_FORCEHIDDEN_DESC", "Currently only affects radio buttons and textboxes.  This option will cause a hidden form element to be created instead of the radio button series or textbox, and the value of the hidden element will be the default value specified above.  Useful when you always need a default value set in every form entry, but not all groups normally see this element.");
define("_AM_FORM_PRIVATE", "The information that users enter in this element is private");
define("_AM_FORM_PRIVATE_DESC", "If this box is checked, the information that users enter in this element will only be visible to other users who have the view_private_elements permission.  This option is useful for making personal information only available to the appropriate managers.");
define("_AM_FORM_REQ","Requète soumise par ");
define("_AM_Font","Police :");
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
<li>\$saveButton (si une colonne est affichée comme un élément modifiable)</li>
</ul>
</td><td>
<ul>
<li>\$calcButton</li>
<li>\$advSearchButton</li>
<li>\$cloneButton</li>
<li>\$deleteButton</li>
<li>\$selectAllButton</li>
<li>\$clearSelectButton</li>
<li>\$resetViewButton</li>
<li>\$saveViewButton</li>
<li>\$deleteViewButton</li>
<li>\$pageNavControls (s'il y a plus d'une page d'entrées)</li>
</ul>
</td>
</tr>
</table>
<p>For Quicksearch boxes, use \"\$quickSearch<i>Column</i>\" where <i>Column</i> is either the element ID number, or the element handle if using a Relationship.</p>\n<p>For Custom Buttons, use \"\$handle\" where <i>handle</i> is the handle you specified for that button.  You can use \"\$messageText\" to control where the clicked button's message will appear on the screen.  By default, the message appears centred at the top.</p>\n<p>If the current view list is available, you can determine which view was last selected from the list, by checking whether <i>\$The_view_name</i> is true or not.  You can also check <i>\$viewX</i> where X is a number corresponding to the position of the view in the list, 1 through n.  You can use this to put if..else clauses into your template, so it changes depending what view is selected.</p>\n<p><b>List Item Template</b></p>\n<p>If you specify any PHP code for the List Item Template, it will be used to draw in each row of the list.</p>\n<p>You do not need to create a foreach loop or any other loop structure in this template.  The PHP code you specify will be executed inside a loop that runs once for each entry.</p>\n<p>You have full access to XOOPS and Formulize objects, functions, variables and constants in this template, including <i>\$fid</i> for the form ID.  Use \$entry to refer to the current entry in the list.  For example:</p>\n<p style=\"font-family: courier\">&nbsp;&nbsp;&nbsp;getValue(\$entry, \"phonenumber\");</p>\n<p>That code will display the phone number recorded in that entry (assuming \"phonenumber\" is a valid element handle).</p><p>You can use \"\$selectionCheckbox\" to display the special checkbox used to select an entry.</p><p>You can use a special function called \"viewEntryLink\" to create a link to the entry so users can edit it.  This function takes one parameter, which is the text that will be clickable.  Examples:</p><p style=\"font-family: courier\">&nbsp;&nbsp;&nbsp;print viewEntryLink(\"Click to view this entry\");<br>&nbsp;&nbsp;&nbsp;print viewEntryLink(getValue(\$entry, \"taskname\"));<br>&nbsp;&nbsp;&nbsp;print viewEntryLink(\"&lt;img src='\" . XOOPS_ROOT_PATH . \"/images/button.jpg'&gt;\");</p></span>\n");
define("_AM_ELE_CAPTION","Affichage");
define("_AM_FORMULIZE_SCREENTYPE_LISTOFENTRIES", "Liste des entrées dans ce formulaire");
define("_AM_FORMULIZE_SCREENTYPE_MULTIPAGE", "Version multi pages du formulaire");
define("_AM_FORMULIZE_SCREEN_LOE_CUSTOMBUTTON_GROUPS", "Pour quel(s) groupe(s) ce bouton doit il apparaitre?");
define("_AM_FORMULIZE_SCREEN_LOE_TEXTWIDTH", "Combien de caractères du texte doivent être affichés dans chaque cellule?");
define("_AM_FORMULIZE_SCREEN_LOE_TOPTEMPLATE", "Template pour le haut de la page, au dessus de la liste:");
define("_AM_FORMULIZE_SCREEN_LOE_UCHALL", "Oui, montrer les case à cocher pour toutes les entrées<br>");
define("_AM_FORMULIZE_SCREEN_LOE_UCHDEFAULT", "Oui, montrer les cases à cocher en se basant sur les permissions d'effacer les entrées données<br>");
define("_AM_FORMULIZE_SCREEN_LOE_UCHNONE", "Non, ne pas montrer les cases à cocher");
define("_AM_FORMULIZE_SCREEN_LOE_USCM_BOTH", "utiliser les deux<br>");
define("_AM_FORMULIZE_SCREEN_LOE_USCM_CALC", "juste le statut 'Calculs'");
define("_AM_FORMULIZE_SCREEN_LOE_USCM_NEITHER", "n'en utiliser aucun<br>");
define("_AM_FORMULIZE_SCREEN_LOE_USCM_SEARCH", "juste le statut 'Recherche Avancée'<br>");
define("_AM_FORMULIZE_SCREEN_LOE_USECHECKBOXES", "Les cases à cocher doivent elles apparaitre à la gauche de chaque entrée, pour être sélectionnées par l'utilisateur?");
define("_AM_FORMULIZE_SCREEN_LOE_USEHEADINGS", "Est ce que l'en-tête doit apparaitre en haut de chaque colonne?");
define("_AM_FORMULIZE_SCREEN_LOE_USESCROLLBOX", "Est ce que la liste des entrées doit être contenue dans une boite déroulante?");
define("_AM_FORMULIZE_SCREEN_LOE_USESEARCH", "Est ce que le champ de recherche rapide doit apparaitre en haut de chaque colonne?");
define("_AM_FORMULIZE_SCREEN_LOE_USESEARCHCALCMSGS", "Should the 'Advanced Search' or 'Calculations' status messages appear at the top of the list?");
define("_AM_FORMULIZE_SCREEN_LOE_USEVIEWENTRYLINKS", "Should the icon to click through to the full entry details appear to the left of each entry?");
define("_AM_FORMULIZE_SCREEN_LOE_USEWORKING", "Est ce que le message 'Working' doit apparaitre lorsque la page recharge?");
define("_AM_FORMULIZE_SCREEN_LOE_VIEWENTRYPAGEWORKS", "Page des pageworks");
define("_AM_FORMULIZE_SCREEN_LOE_VIEWENTRYSCREEN", "Quel écran par défaut doit être montré aux utilisateurs lorsqu'ils souhaitent rentrer une nouvelle entrée?");
define("_AM_FORMULIZE_SCREEN_LOE_VIEWENTRYSCREEN_DEFAULT", "Utilise la version par défault de ce formulaire");
define("_AM_FORMULIZE_SCREEN_LOE_VIEW_ONLY_IN_FRAME", "dispo. seulement dans un inter-relation: ");
define("_AM_FORMULIZE_SCREEN_LOE_VIEW_ONLY_NO_FRAME", "dispo. seulement sans inter-relation");
define("_AM_FORMULIZE_SCREEN_PAGETITLE", "Titre pour le numéro de page");
define("_AM_FORMULIZE_SCREEN_PARAENTRYFORM", "Est ce que les réponses d'une entrée précédente doivent être montrée comme partie du formulaire?  Si c'est le cas choisissez le formulaire.");
define("_AM_FORMULIZE_SCREEN_PARAENTRYFORM_FALSE", "Non, ne pas montrer les réponses précédentes.");
define("_AM_FORMULIZE_SCREEN_PARAENTRYRELATIONSHIP", "Si les réponses précédentes sont présentées, quelle est la relation de ce formulaire avec l'autre contenant les entrées précédentes?");
define("_AM_FORMULIZE_SCREEN_PARAENTRYREL_BYGROUP", "Les entrées appartiennent au même groupe");
define("_AM_FORMULIZE_SCREEN_PRINTALL", "Faire le bouton 'Vue Imprimable - Toutes les Pages' valide à la fin du formulaire"); //nmc 2007.03.24
define("_AM_FORMULIZE_SCREEN_PRINTALL_N", "Non"); //nmc 2007.03.24
define("_AM_FORMULIZE_SCREEN_PRINTALL_NONE", "Non, et pas non plus l'habituel bouton 'Vue Imprimable'");
define("_AM_FORMULIZE_SCREEN_PRINTALL_Y", "Oui"); //nmc 2007.03.24
define("_AM_FORMULIZE_SCREEN_SAVE", "Sauvegarder cet écran");
define("_AM_FORMULIZE_SCREEN_SAVED", "Les détails pour cet écran ont été sauvés dans la base de données");
define("_AM_FORMULIZE_SCREEN_THANKS", "Texte de la page de remerciement à la fin de ce formulaire");
// l'aide sous les deux zones de l'onglet Texte d'un écran de formulaire. Affichée comme du texte, donc le <?php s'affiche tel quel.
define("_AM_FORMULIZE_SCREEN_INTRO_DESC", "Du HTML affiché au-dessus des questions de la première page. Pour utiliser du PHP, commencez par <?php sur la première ligne, et affichez avec print ce qui doit apparaître. En PHP, \$entry_id est le numéro de l'entrée.");
define("_AM_FORMULIZE_SCREEN_THANKS_DESC", "Du HTML affiché sur la page de remerciement. Mettez {thankYouNav} là où doit se trouver le lien vers la destination finale. Sans cela, le lien est ajouté sous le texte, centré. Pour utiliser du PHP, commencez par <?php sur la première ligne, et affichez avec print ce qui doit apparaître. En PHP, \$entry_id est le numéro de l'entrée, et \$thankYouNav est le lien. Si votre code n'utilise pas \$thankYouNav, le lien est ajouté sous ce qu'il affiche. Tant qu'il y a du texte ici, le formulaire affiche toujours la page de remerciement. Laissez vide pour une page de remerciement simple, avec le lien.");
define("_AM_FORMULIZE_SCREEN_TITLE", "Titre de cet écran");
define("_AM_FORMULIZE_SCREEN_TYPE", "Type: ");
define("_AM_FORMULIZE_SELECT_FRAMEWORK", "Inter-relation utilisé sur cet écran, s'il y en a un");
define("_AM_FORMULIZE_USE_NO_FRAMEWORK", "Utilisez ce formulaire seulement, pas de inter-relation");
define("_AM_FUNCTION","Fonction");
define("_AM_GOTO_MAIN", "Retourner au menu");
define("_AM_GOTO_MODFRAME", "Retourner à la première page<br> du inter-relations");
define("_AM_GOTO_PARAMS", "Editer les paramètres du formulaire");
define("_AM_ID","NÂ°");
define("_AM_INACTIVE","inactif");
define("_AM_INDENT","indentation gauche");
define("_AM_INDENT_SHORT","Ind.");
define("_AM_ITEMNAME","Nom");
define("_AM_ITEMURL","Hyperlien");
define("_AM_MAINMENUSTYLE","Style du Menu principal");
define("_AM_MARGINBOTTOM","Marge inférieure");
define("_AM_MARGINTOP","Marge supérieure");
define("_AM_MARGIN_BOTTOMSHORT","mrg. inf.");
define("_AM_MARGIN_TOPSHORT","mrg. sup.");
define("_AM_MEMBERS","membres uniquement");
define("_AM_MEMBERSONLY","Utilisateurs autorisés");
define("_AM_MEMBERSONLY_SHORT","Reg.<br>seulement");
define("_AM_MENUCATEGORIES", "Menu des Categories");
define("_AM_MENUCATLIST", "Categories:");
define("_AM_MENUCATNAME", "Nom:");
define("_AM_MENUDEL", "Effacer");
define("_AM_MENUEDIT", "Editer");
define("_AM_MENUNOCATS", "Pas de Categories");
define("_AM_MENUSAVEADD", "Ajouter/Sauver");
define("_AM_NO","Non");
define("_AM_NORMAL","normal");
define("_AM_PARAMS_EXTRA", "(Spécifier les élements qui devront apparaître<br>dans la page <i>de visualisation d'entrées</i>)");
define("_AM_PARA_FORM","Paramètres du formulaire");
define("_AM_POS","Position");
define("_AM_POS_SHORT","Pos.");
define("_AM_REORD","Réordonner");
define("_AM_REQ","Résultats du module formulaire : ");
define("_AM_SAVE","Sauvegarde");
define("_AM_SAVECHANG","Sauvegarder les modifications");
define("_AM_SAVE_CHANGES","Sauvegarde des modifications");
define("_AM_SAVING_CHANGES", "Sauvegarde des modifications");
define("_AM_SEPAR",'{SEPAR}');
define("_AM_SITENAMET","Nom de votre site :");
define("_AM_STATUS","Etats");
define("_AM_STATUST","Etats :");
define("_AM_TITLE","Administration du Menu");
define("_AM_URLT","Hyperlien :");
define("_AM_VERSION","1.0");
define("_AM_VIEW_FORM", "Visualiser le formulaire");
define("_AM_WANTDEL","Voulez-vous vraiment supprimer cet élément ?");
define("_AM_YES","Oui");
define("_AM_formulizeMENUSTYLE","Style de MyMenu");
define("_MI_formulize_DELIMETER_BR","Ligne de separation");
if(!defined("_MI_formulize_DELIMETER_BR_COLUMNS")) { define("_MI_formulize_DELIMETER_BR_COLUMNS","Coupures de ligne, réparties en colonnes s'il y a plus de 10 options"); }
if(!defined("_MI_formulize_DELIMETER_BR_ONE_COLUMN")) { define("_MI_formulize_DELIMETER_BR_ONE_COLUMN","Coupures de ligne, avec toutes les options dans une seule colonne"); }
define("_MI_formulize_DELIMETER_CUSTOM","HTML customisé");
define("_MI_formulize_DELIMETER_SPACE","Espace blanc");
define("_MI_formulize_DELIMETER_SPACE_NUMSPACES","Nombre d'espaces");
define("_formulize_CAPTION_GT", "Les légendes ne peuvent contenir de signe > . ces derniers ont été enlevés.");
define("_formulize_CAPTION_LT", "Les légendes ne peuvent contenir de signe < . ces derniers ont été enlevés.");
define("_formulize_CAPTION_MATCH", "La légende que vous avez saisie et déjà utilisée. un '2' a été suffixé à cette dernière.");
define("_formulize_CAPTION_QUOTES", "La légende ne peut contenir de quote. Ces derniers ont été enlevés.");
define("_formulize_CAPTION_SLASH", "La ne peut contenir d'anti slash. Ces derniers ont été enlevés.");

define("_AM_FORMULIZE_FORM_SCREEN_TITLE", "Formulaire - %s");
define("_AM_FORMULIZE_LIST_SCREEN_TITLE", "Liste - %s");

define("_AM_ELE_CLONE_TO_FORM", "Cloner cet élément dans quel formulaire ?");
define("_AM_ELE_CLONE_TO_FORM_THISFORM", "Ce formulaire");
define("_AM_ELE_CLONE_TO_FORM_BUTTON", "Cloner");

// Entry group selector widget (EGS) and entry group permission panel
define('_AM_EGS_NO_GROUPS_FOUND', 'Aucun groupe trouvé');
define('_AM_EGS_SHOW_SELECTED', 'Afficher ces groupes');
define('_AM_EGS_SEARCH_PLACEHOLDER', 'Rechercher par nom...');
define('_AM_ENTRY_GROUP_NOTICE', 'Les permissions désactivées ne peuvent pas être modifiées. Elles sont héritées du modèle pour tous les %s.');
define('_AM_ENTRY_GROUP_CONDITIONS_LABEL', 'Conditions de visibilité :');

define("_AM_FORMULIZE_SELFREF_SUBFORM", "%s (ce formulaire - auto-référence - expérimental)"); // %s is the title of the form


// Page des réglages de l'écran (templates/admin/screen_settings.html)
define("_AM_SCREEN_SETTINGS_LEGEND", "Réglages de l'écran :");
define("_AM_SCREEN_SETTINGS_NAME", "Nom de l'écran :");
define("_AM_SCREEN_SETTINGS_HANDLE", "Identifiant de l'écran :");
define("_AM_SCREEN_SETTINGS_HANDLE_DESC", "Les identifiants permettent de désigner l'écran dans le code que vous écrivez.");
define("_AM_SCREEN_SETTINGS_KIND", "De quel type d'écran s'agit-il :");
define("_AM_SCREEN_SETTINGS_KIND_LIST", "Liste");
define("_AM_SCREEN_SETTINGS_KIND_FORM", "Formulaire");
define("_AM_SCREEN_SETTINGS_KIND_TEMPLATE", "Gabarit");
define("_AM_SCREEN_SETTINGS_KIND_CALENDAR", "Calendrier");
define("_AM_SCREEN_SETTINGS_KIND_MAP", "Carte");
define("_AM_SCREEN_APPEARANCE", "Apparence");
define("_AM_SCREEN_APPEARANCE_OPTIONS", "Options");
define("_AM_SCREEN_APPEARANCE_LOOK_LEGEND", "Habillage et largeur de page");
define("_AM_SCREEN_APPEARANCE_LOOK", "Habillage");
define("_AM_SCREEN_APPEARANCE_LOOK_SITE", "%s (habillage actif du site)");
define("_AM_SCREEN_APPEARANCE_LOOK_DESC", "Le logo, les couleurs, les polices et les tailles avec lesquels cet écran est affiché. Les habillages se créent et se gèrent dans l'onglet Habillages de la page Apparence.");
define("_AM_SCREEN_APPEARANCE_LOOK_EDIT", "Modifier cet habillage (le changement s'applique partout où il est utilisé, pas seulement à cet écran)");
define("_AM_SCREEN_APPEARANCE_WIDTH", "Largeur de page");
define("_AM_SCREEN_APPEARANCE_WIDTH_LOOK", "Définie par l'habillage");
define("_AM_SCREEN_APPEARANCE_WIDTH_FULL", "Utiliser toute la largeur de l'écran");
define("_AM_SCREEN_APPEARANCE_WIDTH_DESC", "La largeur que cet écran peut prendre sur un grand écran. Une liste a souvent besoin de toute la largeur pour ses colonnes.");
define("_AM_SCREEN_APPEARANCE_NOTHEME", "Le thème du site n'utilise ni habillages ni largeur de page : il n'y a donc rien à choisir ici.");
define("_AM_SCREEN_APPEARANCE_INTRO", "Texte d'introduction");
define("_AM_SCREEN_APPEARANCE_INTRO_DESC", "Affiché au-dessus du contenu de l'écran : des instructions, ou tout ce que les gens devraient lire en premier. Laissez-le vide pour ne rien afficher. Si vous avez modifié les gabarits de cet écran, placez <code>\$introductoryText</code> dans un gabarit, là où il doit apparaître. Pour le mettre en page avec les classes de <a href='".XOOPS_URL."/modules/formulize/styleguide.php' target='_blank'>Formulize UI</a>, comme un encadré, choisissez Modifier le code à la fin de la barre d'outils de l'éditeur : l'éditeur de texte enrichi garde sa propre mise en forme, pas les classes.");
define("_AM_SCREEN_APPEARANCE_INTRO_CODE", "Modifier le code");
define("_AM_SCREEN_APPEARANCE_INTRO_RICH", "Modifier en texte enrichi");
define("_AM_SCREEN_APPEARANCE_INTRO_TORICH_CONFIRM", "L'éditeur de texte enrichi peut modifier ou supprimer une partie du code, comme les classes, les styles et certaines balises. Passer quand même au texte enrichi ?");

define("_AM_SCREEN_SETTINGS_URLS_LEGEND", "URL de cet écran");
define("_AM_SCREEN_SETTINGS_URL_ALT", "URL de cet écran :");
define("_AM_SCREEN_SETTINGS_URL_ALTERNATE_ELEMENT", "Avec une autre URL, identifier les enregistrements selon leur valeur dans cet élément :");

define("_AM_SCREEN_SETTINGS_PHP_LEGEND", "Code PHP pour inclure cet écran n'importe où");
define("_AM_SCREEN_SETTINGS_PHP_DESC", "Vous pouvez intégrer cet écran dans n'importe quelle application PHP ou page web hébergée sur le même serveur web.");
define("_AM_SCREEN_SETTINGS_PHP_DESC2", "Utilisez cet extrait de code PHP pour l'inclure :");

define("_AM_SCREEN_SETTINGS_TOKEN_LEGEND", "Cet écran doit-il utiliser un jeton de sécurité anti-CSRF");
define("_AM_SCREEN_SETTINGS_TOKEN_DESC", "Le jeton de sécurité est une protection contre les attaques de type falsification de requête intersite.");

define("_AM_SCREEN_SETTINGS_PASSCODE_LEGEND", "Les utilisateurs anonymes ont-ils besoin d'un code d'accès pour utiliser cet écran ?");
define("_AM_SCREEN_SETTINGS_PASSCODE_NO", "Non, seulement la permission de voir le formulaire");
define("_AM_SCREEN_SETTINGS_PASSCODE_YES", "Oui, en plus de la permission de voir le formulaire");
define("_AM_SCREEN_SETTINGS_PASSCODE_DESC", "Les codes d'accès sont enregistrés avec les données saisies dans un formulaire, et servent de filtre lors de la consultation des données. Cela permet aux utilisateurs anonymes de n'interagir qu'avec certaines données, et si les codes sont distribués un par utilisateur, disposer d'un code équivaut à disposer d'un compte jetable.");
define("_AM_SCREEN_SETTINGS_PASSCODE_VALIDCODES", "Codes valides");
define("_AM_SCREEN_SETTINGS_PASSCODE_ACTIVE", "Actif");
define("_AM_SCREEN_SETTINGS_PASSCODE_EXPIRED", "Expiré");
define("_AM_SCREEN_SETTINGS_PASSCODE_AUTOEXPIRE", "Expiration automatique le :");
define("_AM_SCREEN_SETTINGS_PASSCODE_DELETE", "supprimer");
define("_AM_SCREEN_SETTINGS_PASSCODE_ADDEXISTING", "Ajouter un code d'accès provenant d'un autre écran :");
define("_AM_SCREEN_SETTINGS_PASSCODE_ADDNEW", "Ajouter un nouveau code d'accès :");
define("_AM_SCREEN_SETTINGS_PASSCODE_NOTE", "Note facultative");
define("_AM_SCREEN_SETTINGS_PASSCODE_ADD", "Ajouter");

define("_AM_SCREEN_SETTINGS_EMBED_LEGEND", "Intégration de cet écran dans un autre site web");
define("_AM_SCREEN_SETTINGS_EMBED_OFF", "L'intégration est désactivée pour ce site : aucun site web ne peut afficher cet écran dans un cadre. Activez-la dans Réglages &rarr; Avancé &rarr; Intégration dans d'autres sites web, et ce réglage deviendra disponible.");
define("_AM_SCREEN_SETTINGS_EMBED_ORIGINS", "Sites web pouvant intégrer cet écran");
define("_AM_SCREEN_SETTINGS_EMBED_ORIGINS_DESC", "Un site web par ligne. Les sites web valables pour tout le site sont toujours autorisés. Voir <a href='https://formulize.org/developers/embedding_screens/' target='_blank'>formulize.org/developers/embedding_screens</a> pour les détails.");
define("_AM_SCREEN_SETTINGS_EMBED_CODE", "Code à placer dans la page de l'autre site web");
define("_AM_SCREEN_SETTINGS_EMBED_CODE_ADDRESS_DESC", "Remplacez <code>%1\$s</code> aux deux endroits. Ce peut être l'URL de ce site, <code>%2\$s</code>, si seuls des utilisateurs anonymes doivent accéder à l'écran. Pour les utilisateurs connectés, consultez la <a href='https://formulize.org/documentation/embedding_screens/' target='_blank'>documentation sur l'intégration des écrans sur formulize.org</a>.");
define("_AM_SCREEN_SETTINGS_CODE_COPY", "Copier");
define("_AM_SCREEN_SETTINGS_CODE_COPIED", "Copié");


// Listes d'adresses de sites web, et les réglages d'intégration qui les utilisent
define("_AM_ORIGINS_UNREADABLE_ONE", "Cette entrée est ignorée, car elle ne peut pas être lue comme une adresse de site web :");
define("_AM_ORIGINS_UNREADABLE_MANY", "Ces entrées sont ignorées, car elles ne peuvent pas être lues comme des adresses de sites web :");
define("_AM_ORIGINS_UNREADABLE_HELP", "Écrivez chaque site web sur sa propre ligne, sous forme de domaine comme <i>www.example.com</i>, ou avec un schéma, <i>https://www.example.com</i>.");
define("_AM_ORIGINS_UNUSABLE_ONE", "Cette entrée est bien une adresse de site web, mais elle ne peut pas être utilisée ici :");
define("_AM_ORIGINS_UNUSABLE_MANY", "Ces entrées sont bien des adresses de sites web, mais elles ne peuvent pas être utilisées ici :");
define("_AM_ORIGINS_UNUSABLE_HELP", "Un simple <code>*</code> désigne tous les sites web, ce que l'intégration n'accepte pas : laisser la liste vide signifie déjà qu'aucun site web ne peut faire cette intégration. Seules les adresses <i>http</i> et <i>https</i> peuvent être utilisées, car ce sont les seules par lesquelles une page peut être affichée dans un cadre.");
define("_AM_ORIGINS_KEPT", "Tout a été conservé exactement tel que vous l'avez saisi, afin que vous puissiez le corriger. Tout le reste de la liste est bien utilisé.");


define("_AM_EMBED_CODE_DEFAULT_TITLE", "Formulaire");


// les interfaces de recherche qu'une colonne d'une liste ou d'une carte peut avoir, aussi proposées par défaut pour chaque élément
define("_AM_FORMULIZE_SEARCH_TYPE_SEARCHBOX", "Boîte de recherche - taper ou choisir des valeurs");
define("_AM_FORMULIZE_SEARCH_TYPE_BOX", "Boîte de recherche - taper seulement");
define("_AM_FORMULIZE_SEARCH_TYPE_FILTER", "Liste déroulante - choisir une valeur");
define("_AM_FORMULIZE_SEARCH_TYPE_NEGATIVEFILTER", "Liste déroulante - exclure une valeur");
define("_AM_FORMULIZE_SEARCH_TYPE_DATERANGE", "Plage de dates");
define("_AM_FORMULIZE_SEARCH_TYPE_TIMERANGE", "Plage horaire");
define("_AM_FORMULIZE_SEARCH_TYPE_MONTHCURRENTYEAR", "Choix du mois - année en cours");
define("_AM_FORMULIZE_SEARCH_TYPE_MONTHLAST12MONTHS", "Choix du mois - 12 derniers mois");
define("_AM_ELE_SEARCHTYPE", "L'interface de recherche à utiliser dans les listes :");
// ce qu'est chaque interface de recherche, affiché pour celles qu'un élément peut avoir, et dans l'aide à côté du choix sur les écrans de liste et de carte; les deux listes déroulantes, et les deux choix du mois, en partagent une
define("_AM_ELE_SEARCHTYPE_DESC_SEARCHBOX", "<b>Boîte de recherche - taper ou choisir des valeurs :</b> une zone où taper une recherche, et des cases à cocher pour les entrées qui correspondent.");
define("_AM_ELE_SEARCHTYPE_DESC_BOX", "<b>Boîte de recherche - taper seulement :</b> une zone où taper une recherche, sans la liste de cases à cocher.");
define("_AM_ELE_SEARCHTYPE_DESC_DROPDOWN", "<b>Liste déroulante :</b> une liste de toutes les valeurs disponibles; en choisir une affiche (ou masque) les entrées qui correspondent.");
define("_AM_ELE_SEARCHTYPE_DESC_DATERANGE", "<b>Plage de dates :</b> une date de début et une date de fin, avec des raccourcis pour aujourd'hui, pour les jours avant et après aujourd'hui, etc.");
define("_AM_ELE_SEARCHTYPE_DESC_TIMERANGE", "<b>Plage horaire :</b> une heure de début et une heure de fin, avec des raccourcis pour les moments de la journée et pour les heures autour de maintenant.");
define("_AM_ELE_SEARCHTYPE_DESC_MONTH", "<b>Choix du mois :</b> une liste déroulante des mois à afficher.");

// Time Selector elements
define("_AM_formulize_TIME_DEFAULT_TIME", "Heure par défaut");
define("_AM_formulize_TIME_DEFAULT_DESC", "Indiquez l'heure au format 24 heures, par exemple : <b>13:25</b><br>Laissez vide pour ne pas avoir d'heure par défaut. Utilisez {NOW} pour l'heure actuelle, ou {NOW+60} pour dans une heure, {NOW-15} pour il y a quinze minutes, etc.<br>Vous pouvez aussi utiliser {elementHandle} pour faire référence à un autre élément de ce formulaire, et baser l'heure par défaut sur la valeur enregistrée dans cet élément.");
define("_AM_formulize_TIME_DISPLAY_FORMAT", "Format d'affichage");
define("_AM_formulize_TIME_FORMAT_12", "Sur 12 heures (par ex. %s)"); // %s est une heure d'exemple au format 12 heures du site, par ex. 1:30pm
define("_AM_formulize_TIME_FORMAT_24", "Sur 24 heures (par ex. %s)"); // %s est une heure d'exemple au format 24 heures du site, par ex. 13:30

// L'onglet Menu : l'ordre du premier niveau du menu, et les liens à côté des applications
// (admin/site_menu.php, templates/admin/site_menu.html et admin/save/site_menu_save.php)
define("_AM_SITEMENU_TAB", "Menu");
define("_AM_SITEMENU_TITLE", "Le menu");
define("_AM_SITEMENU_INTRO", "Placez les applications dans l'ordre où vous les voulez dans le menu, et ajoutez des liens à côté d'elles. Faites glisser un élément par sa poignée, ou atteignez la poignée avec la touche Tab et utilisez les flèches. Enregistrez ensuite vos modifications.");
define("_AM_SITEMENU_ADD_TITLE", "Ajouter un lien au menu");
define("_AM_SITEMENU_ADD_HELP", "Le lien est ajouté à la fin du menu. Une fois ajouté, faites-le glisser là où vous le voulez.");
define("_AM_SITEMENU_ADD_BUTTON", "Ajouter le lien");
define("_AM_SITEMENU_FIELD_TEXT", "Texte du lien");
define("_AM_SITEMENU_FIELD_TEXT_HELP", "Laissez vide pour utiliser le nom du formulaire ou de l'écran.");
define("_AM_SITEMENU_FIELD_TARGET", "Ce lien mène à");
define("_AM_SITEMENU_TARGET_CHOOSE", "Choisissez un formulaire ou un écran");
define("_AM_SITEMENU_KIND_SCREEN", "Un formulaire ou un écran");
define("_AM_SITEMENU_KIND_URL", "Une URL");
define("_AM_SITEMENU_FIELD_SCREEN", "Formulaire ou écran");
define("_AM_SITEMENU_FIELD_URL", "URL");
define("_AM_SITEMENU_FIELD_URL_HELP", "Une adresse complète, comme https://www.exemple.com. Pour un écran ou un formulaire de ce site, vous pouvez écrire sid= ou fid= suivi de son numéro.");
define("_AM_SITEMENU_FIELD_NOTE", "Une note pour ce lien");
define("_AM_SITEMENU_FIELD_NOTE_HELP", "Pour les administrateurs. Elle n'apparaît pas dans le menu.");
define("_AM_SITEMENU_FIELD_GROUPS", "Afficher ce lien à ces groupes");
define("_AM_SITEMENU_FIELD_LANDING", "Envoyer ces groupes vers ce lien dès leur connexion");
define("_AM_SITEMENU_FIELD_LANDING_HELP", "Seuls les groupes qui voient le lien y sont envoyés, et seulement si Formulize est leur page de démarrage, dans les <a href='%s' target='_blank'>Préférences générales</a>. Un groupe envoyé vers plusieurs liens va au premier d'entre eux dans le menu.");
define("_AM_SITEMENU_FORM_BASED", "Groupe basé sur un formulaire");
define("_AM_GROUPS_REGULAR", "Groupes ordinaires");
define("_AM_GROUPS_FORM_BASED", "Groupes basés sur un formulaire");
define("_AM_PERMISSIONS_GROUPSCOPE_TEMPLATE_GROUP", "%s (%s groupes)");
define("_AM_PERMISSIONS_GROUPSCOPE_TEMPLATE_GROUP_ONE", "%s (1 groupe)");
define("_AM_SITEMENU_LIST_TITLE", "Le contenu du menu");
define("_AM_SITEMENU_HOME_DESC", "Le lien en haut du menu. Il peut mener à la page qui montre les listes d'activité et tous les liens du menu pour chaque application, ou au formulaire ou à l'écran de votre choix.");
define("_AM_SITEMENU_HOME_ALL_APPLICATIONS", "Toutes les applications (avec les listes d'activité)"); // the page the link goes to unless another is chosen, in a list of forms and screens
define("_AM_SITEMENU_HOME_TARGET_HELP", "C'est aussi là que les gens arrivent quand ils se connectent, sauf si l'un de leurs groupes a sa propre page de démarrage. Les personnes qui ne peuvent pas voir le formulaire ou l'écran choisi vont à Toutes les applications. Tant que le lien est masqué, ce choix ne s'applique pas, et les gens arrivent sur Toutes les applications.");
define("_AM_SITEMENU_HOME_SHOW", "Montrer ce lien dans le menu");
define("_AM_SITEMENU_HOME_HIDDEN", "Masqué, il n'apparaît donc pas dans le menu");
define("_AM_SITEMENU_HOME_NOT_SAVED", "Les changements au premier lien du menu n'ont pas pu être enregistrés.");
define("_AM_SITEMENU_MOVE", "Déplacer %s"); // %s est le nom d'une application ou d'un lien
define("_AM_SITEMENU_MOVED", "%1\$s déplacé en position %2\$s sur %3\$s"); // %1$s est son nom, %2$s sa nouvelle position, %3$s le nombre d'éléments
define("_AM_SITEMENU_KIND_APP", "Application");
define("_AM_SITEMENU_KIND_LINK", "Lien");
define("_AM_SITEMENU_LINK_COUNT_ONE", "1 lien");
define("_AM_SITEMENU_LINK_COUNT", "%s liens");
define("_AM_SITEMENU_NO_LINKS", "Aucun lien, elle n'apparaît donc pas dans le menu");
define("_AM_SITEMENU_GOES_TO", "Mène à %s");
define("_AM_SITEMENU_SEEN_BY", "Affiché à %s"); // %s est une liste de noms de groupes
define("_AM_SITEMENU_SEEN_BY_NOBODY", "Affiché à aucun groupe");
define("_AM_SITEMENU_APP_LINKS_ELSEWHERE", "Ses liens s'ajoutent, se modifient et se classent dans son onglet Entrées de menu.");
define("_AM_SITEMENU_MANAGE", "Gérer les entrées de menu de cette application");
define("_AM_SITEMENU_MANAGE_NOAPP", "Gérer ces entrées de menu");
define("_AM_SITEMENU_DELETE", "Supprimer ce lien");
define("_AM_SITEMENU_EMPTY", "Il n'y a encore aucune application ni aucun lien.");
define("_AM_SITEMENU_ORDER_NOT_SAVED", "Le menu a changé depuis le chargement de cette page, le nouvel ordre n'a donc pas été enregistré. La page va afficher le menu tel qu'il est maintenant. Remettez-le en ordre, puis enregistrez vos modifications.");
// Enregistrement du menu, dans l'onglet Menu ou l'onglet Entrées du menu d'une application, quand la base de données n'a pas pu enregistrer toutes les modifications, et n'en a donc gardé aucune
define("_AM_MENU_NOT_SAVED", "Le menu n'a pas pu être enregistré, rien n'y a donc été modifié. La page va afficher le menu tel qu'il est maintenant. Refaites vos modifications, puis enregistrez-les.");
define("_AM_SITEMENU_JS_NEEDS_TARGET", "Choisissez le formulaire ou l'écran vers lequel mène %s, puis enregistrez vos modifications."); // %s est le nom du lien
define("_AM_SITEMENU_JS_NEEDS_URL", "Saisissez l'URL vers laquelle mène %s, puis enregistrez vos modifications."); // %s est le nom du lien
define("_AM_SITEMENU_JS_NEW_LINK", "le nouveau lien");
define("_AM_SITEMENU_JS_DELETE_CONFIRM", "Supprimer le lien « %s » du menu ?");
// Changer le thème du site, et l'onglet Templates de chaque thème
define("_AM_FORMULIZE_SITE_THEME_NOT_INSTALLED", "Le thème %s n'est pas installé, le site ne peut donc pas l'utiliser.");
define("_AM_FORMULIZE_SITE_THEME_NOT_SAVED", "Les réglages du thème n'ont pas pu être enregistrés. Réessayez dans Admin > Appearance > Settings.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_COPY_FROM", "Copier les templates de cet écran depuis %s");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_COPY_DESC", "Cet écran a ses propres templates dans un autre thème. Vous pouvez partir d'une copie de ceux-ci. Ils gardent le balisage de cet autre thème, que ce thème-ci ne mettra peut-être pas entièrement en forme.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_COPY_FAILED", "Les templates de l'écran n'ont pas pu être copiés depuis le thème %s. Vérifiez que le serveur web peut écrire dans le dossier modules/formulize/templates/screens.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_NOT_SITE_THEME", "Votre site utilise %1\$s. Voici les templates %2\$s de cet écran, qui ne servent que là où le thème est %2\$s.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_ONLY_VARIABLES", "Cet écran a encore ses propres templates de variables, dans l'onglet Variables. Une fois que vous les aurez tous vidés et enregistrés, vous pourrez de nouveau personnaliser les templates.");
define("_AM_FORMULIZE_SCREEN_TEMPLATES_NOT_ALLOWED", "Vous n'avez pas la permission de modifier les templates de cet écran, ou son formulaire est verrouillé : rien n'a été changé.");
// L'onglet Variables, pour les templates de variables propres à un écran
define("_AM_FORMULIZE_SCREEN_VARIABLES", "Variables");
define("_AM_FORMULIZE_SCREEN_VARIABLES_THEME", "Voici les templates de variables de cet écran dans le thème %s. Ils dessinent des parties de l'écran, comme les numéros de page. Le thème se choisit dans l'onglet Mise en page.");
define("_AM_FORMULIZE_SCREEN_VARIABLES_EMPTY", "Videz une case et enregistrez : cette partie de l'écran reprend alors le template par défaut.");
define("_AM_FORMULIZE_SCREEN_VARIABLES_SAVE_FAILED", "Ces templates de variables n'ont pas pu être enregistrés : %s. Vérifiez que le serveur web peut écrire dans le dossier modules/formulize/templates/screens.");

// La page de mise à jour
define("_AM_FORMULIZE_UPDATE_TOKEN_FAILED", "La mise à jour ne s'est pas faite, car la page avait expiré. Rien n'a changé.");
define("_AM_FORMULIZE_UPDATE_TOKEN_RETRY", "Revenir à la page de mise à jour");
define("_AM_FORMULIZE_CODE_FILES_MISSING_TITLE", "Des fichiers de code sont manquants");
// suivi d'une liste d'identifiants (handles) d'éléments, puis de _AM_FORMULIZE_CODE_FILES_MISSING_FIX
define("_AM_FORMULIZE_CODE_FILES_MISSING", "Ces éléments gardent leur contenu dans des fichiers du dossier modules/formulize/code, mais aucun de leurs fichiers ne s'y trouve :");
define("_AM_FORMULIZE_CODE_FILES_MISSING_FIX", "Le dossier a peut-être été vidé, ou n'a pas été copié lors du déplacement ou de la restauration du site. Mettre à jour Formulize ne fera pas revenir les fichiers. Restaurez le dossier à partir d'une sauvegarde, ou saisissez de nouveau le contenu dans la page d'administration de chaque élément. D'ici là, ces éléments n'ont aucun contenu, et le code des formulaires et des écrans manque peut-être aussi.");

// Les questions de la mise à jour 8.30 sur Lyris
define("_AM_FORMULIZE_LYRIS_TITLE", "Mettre à jour Formulize");
define("_AM_FORMULIZE_LYRIS_UPDATE_BUTTON", "Commencer la mise à jour du thème");
define("_AM_FORMULIZE_LYRIS_INTRO", "Formulize a maintenant un nouveau thème, Lyris. Avant la mise à jour, vous pouvez choisir si votre site passe à ce thème. Rien ne change tant que vous n'avez pas cliqué sur <b>Mettre à jour Formulize maintenant</b> à la fin.");
define("_AM_FORMULIZE_LYRIS_STEP_THEME", "Formulize a un nouveau thème");
define("_AM_FORMULIZE_LYRIS_STEP_THEME_INTRO", "Lyris est le nouveau thème standard. Il fonctionne bien sur les téléphones, ouvre les entrées dans un tiroir à côté de la liste, et ses couleurs, ses polices et son logo se règlent tous dans Appearance. %s fonctionnera toujours, et vous pouvez changer à tout moment.");
define("_AM_FORMULIZE_LYRIS_PREVIEW_CURRENT", "%s, le thème qu'utilise votre site");
define("_AM_FORMULIZE_LYRIS_PREVIEW_NONE", "Le thème de votre site, %s, n'a pas d'écrans d'exemple à montrer à côté de ceux de Lyris.");
define("_AM_FORMULIZE_LYRIS_PREVIEW_LYRIS", "Lyris, le nouveau thème");
define("_AM_FORMULIZE_LYRIS_PREVIEW_SHOW", "Afficher :");
define("_AM_FORMULIZE_LYRIS_CHOICE_LEGEND", "Que voulez-vous faire ?");
define("_AM_FORMULIZE_LYRIS_CHOICE_SWITCH", "Passer mon site à Lyris");
define("_AM_FORMULIZE_LYRIS_CHOICE_SWITCH_DESC", "Tout le monde voit le site dans Lyris.");
define("_AM_FORMULIZE_LYRIS_CHOICE_TRY", "Essayer Lyris moi-même d'abord");
define("_AM_FORMULIZE_LYRIS_CHOICE_TRY_DESC", "Les webmestres voient le site dans Lyris, et tous les autres voient encore %s, jusqu'à ce que vous changiez le thème du site.");
define("_AM_FORMULIZE_LYRIS_CHOICE_KEEP", "Garder %s pour l'instant");
define("_AM_FORMULIZE_LYRIS_CHOICE_KEEP_DESC", "Le site reste tel quel. Vous pourrez changer plus tard.");
define("_AM_FORMULIZE_LYRIS_CHOICE_REQUIRED", "Choisissez l'une de ces options pour continuer.");
define("_AM_FORMULIZE_LYRIS_STEP_LOOK", "L'allure de Lyris");
define("_AM_FORMULIZE_LYRIS_STEP_LOOK_INTRO", "Choisissez le style avec lequel Lyris commence : ses couleurs et ses polices.");
define("_AM_FORMULIZE_LYRIS_LOOK_LEGEND", "Styles");
define("_AM_FORMULIZE_LYRIS_LOOK_PREVIOUS", "Style précédent");
define("_AM_FORMULIZE_LYRIS_LOOK_NEXT", "Style suivant");
define("_AM_FORMULIZE_LYRIS_USE_LOGO", "Lyris affichera votre logo actuel :");
define("_AM_FORMULIZE_LYRIS_USE_ICON", "Lyris affichera votre icône de navigateur actuelle :");
define("_AM_FORMULIZE_LYRIS_USE_LOGO_AND_ICON", "Lyris affichera votre logo et votre icône de navigateur actuels :");
define("_AM_FORMULIZE_LYRIS_USE_ICON_ALT", "Votre icône de navigateur actuelle");
define("_AM_FORMULIZE_LYRIS_USE_LOGO_ALT", "Votre logo actuel");
define("_AM_FORMULIZE_LYRIS_STEP_LOOK_LATER", "Vous pouvez changer le style et le logo à tout moment, dans Appearance.");
define("_AM_FORMULIZE_LYRIS_STEP_SETTINGS", "Les réglages d'écran de Lyris");
define("_AM_FORMULIZE_LYRIS_STEP_SETTINGS_INTRO", "Dans Lyris, les nouveaux écrans commencent avec ces réglages. Ces écrans ont encore les réglages avec lesquels ils ont commencé dans leur thème, et vous pouvez leur donner ceux de Lyris. Le tiroir fonctionne dans n'importe quel thème.");
define("_AM_FORMULIZE_LYRIS_STEP_SETTINGS_LATER", "Les écrans non cochés gardent leurs réglages. Vous pourrez changer les réglages de n'importe quel écran plus tard.");
define("_AM_FORMULIZE_LYRIS_STEP_TEMPLATES", "Écrans qui ont leurs propres templates");
define("_AM_FORMULIZE_LYRIS_STEP_TEMPLATES_INTRO", "Ces écrans ont des templates modifiés par rapport aux templates standard du thème qu'ils utilisent. Les écrans cochés reçoivent une copie de leurs templates pour Lyris : ceux qui ont été modifiés, et les templates standard de l'ancien thème pour les autres, pour que l'écran fonctionne comme avant. Les copies gardent le balisage de l'ancien thème, que Lyris ne mettra peut-être pas entièrement en forme. Les écrans non cochés utilisent les templates standard de Lyris.");
define("_AM_FORMULIZE_LYRIS_TEMPLATES_CHANGED", "Modifiés : %s");
define("_AM_FORMULIZE_LYRIS_SELECT_ALL", "Tout sélectionner");
define("_AM_FORMULIZE_LYRIS_SELECT_NONE", "Ne rien sélectionner");
define("_AM_FORMULIZE_LYRIS_STEP_TEMPLATES_LATER", "Les templates de n'importe quel écran peuvent être copiés plus tard, dans son onglet Templates.");
define("_AM_FORMULIZE_LYRIS_STEP_SUMMARY", "Prêt pour la mise à jour");
define("_AM_FORMULIZE_LYRIS_STEP_SUMMARY_INTRO", "La mise à jour fera ces changements :");
define("_AM_FORMULIZE_LYRIS_STEP_SUMMARY_KEEP", "Le thème reste tel quel : la mise à jour ne change rien à l'apparence ni au fonctionnement de votre site.");
define("_AM_FORMULIZE_LYRIS_STEP_SUMMARY_BACKUP", "La mise à jour modifie votre base de données et vos fichiers. Faites une sauvegarde de votre site avant de continuer.");
define("_AM_FORMULIZE_LYRIS_AFTER_TITLE", "Après la mise à jour");
define("_AM_FORMULIZE_LYRIS_AFTER_SWITCH", "Parcourez votre site dans Lyris. Vérifiez les écrans qui ont des templates personnalisés, et changez de style dans Appearance > Looks si vous le souhaitez. Pour revenir en arrière, allez dans Appearance > Settings.");
define("_AM_FORMULIZE_LYRIS_AFTER_TRY", "Parcourez votre site dans Lyris. Tous les autres voient encore %s. Quand vous serez prêt, choisissez Lyris comme thème par défaut dans Appearance > Settings.");
define("_AM_FORMULIZE_LYRIS_AFTER_KEEP", "Pour passer à Lyris plus tard, allez dans Appearance > Settings. Pour l'essayer d'abord, ne changez que le thème d'administration.");
define("_AM_FORMULIZE_LYRIS_SCREEN_WHERE", "%1\$s : %2\$s"); // %1$s est l'application, %2$s est le formulaire

// Les libellés des réglages d'écran de Lyris, proposés dans la mise à jour
define("_AM_FORMULIZE_LYRIS_SETTING_LISTOFENTRIES_EDITDESTINATION_DRAWER", "Ouvrir les entrées dans le tiroir");
define("_AM_FORMULIZE_LYRIS_SETTING_LISTOFENTRIES_USESEARCH_2", "Cacher les champs de recherche jusqu'à ce qu'on les ouvre");
define("_AM_FORMULIZE_LYRIS_SETTING_LISTOFENTRIES_ENTRIESPERPAGE", "Afficher %s entrées par page");
define("_AM_FORMULIZE_LYRIS_SETTING_MULTIPAGE_DISPLAYCOLUMNS_1", "Mettre les libellés au-dessus des champs");

// Ce que la mise à jour a fait, dans ses résultats
define("_AM_FORMULIZE_LYRIS_APPLY_NO_LYRIS", "Le thème Lyris n'est pas installé, rien n'a donc été changé à son sujet.");
define("_AM_FORMULIZE_LYRIS_APPLY_TEMPLATES_DONE", "Les templates de %s écrans ont été copiés pour Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_TEMPLATES_DONE_ONE", "Les templates d'un écran ont été copiés pour Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_TEMPLATES_FAILED", "Les templates de l'écran « %1\$s » n'ont pas pu être copiés depuis le thème %2\$s. Vérifiez que le serveur web peut écrire dans le dossier modules/formulize/templates/screens, puis relancez la mise à jour.");
define("_AM_FORMULIZE_LYRIS_APPLY_SETTINGS_DONE", "%s écrans ont reçu les réglages d'écran de Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_SETTINGS_DONE_ONE", "Un écran a reçu les réglages d'écran de Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_SETTINGS_FAILED", "Les réglages de l'écran « %s » n'ont pas pu être changés. Relancez la mise à jour.");
define("_AM_FORMULIZE_LYRIS_APPLY_IMAGES_DONE", "Lyris affiche maintenant le logo et l'icône de navigateur que vous avez repris.");
define("_AM_FORMULIZE_LYRIS_APPLY_SCREENS_FAILED", "Le thème de tous les écrans n'a pas pu être changé pour Lyris. Relancez la mise à jour.");
define("_AM_FORMULIZE_LYRIS_APPLY_SWITCHED", "Votre site utilise maintenant Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_ADMIN_SWITCHED", "Les webmestres voient maintenant le site dans Lyris.");
define("_AM_FORMULIZE_LYRIS_APPLY_NOTHING_CHOSEN", "Rien n'a été changé au thème. Un webmestre peut passer à Lyris dans Appearance > Settings.");

// Que faire après la mise à jour
define("_AM_FORMULIZE_LYRIS_NEXT_TITLE", "Et maintenant");
define("_AM_FORMULIZE_LYRIS_NEXT_SWITCHED_LOOK", "<a href='%s'>Parcourez votre site</a> dans Lyris.");
define("_AM_FORMULIZE_LYRIS_NEXT_SWITCHED_TEMPLATES", "Ces écrans ont des templates personnalisés qui n'ont pas été copiés, ils utilisent donc les templates standard de Lyris. Vous pouvez les copier dans l'onglet Templates de chaque écran :");
define("_AM_FORMULIZE_LYRIS_NEXT_LOOKS", "Changez les couleurs, les polices et le logo de Lyris dans <a href='%s'>Appearance > Looks</a>.");
define("_AM_FORMULIZE_LYRIS_NEXT_SWITCHED_BACK", "Pour revenir à %1\$s, changez le thème par défaut et le thème d'administration dans <a href='%2\$s'>Appearance > Settings</a>.");
define("_AM_FORMULIZE_LYRIS_NEXT_TRY", "Les webmestres voient maintenant le site dans Lyris, et tous les autres voient encore %s.");
define("_AM_FORMULIZE_LYRIS_NEXT_TRY_READY", "Quand vous serez prêt, choisissez Lyris comme thème par défaut dans <a href='%s'>Appearance > Settings</a>.");
define("_AM_FORMULIZE_LYRIS_NEXT_KEEP", "Pour passer à Lyris plus tard, changez le thème par défaut et le thème d'administration dans <a href='%s'>Appearance > Settings</a>. Pour l'essayer d'abord, ne changez que le thème d'administration.");
define("_AM_FORMULIZE_LYRIS_NEXT_KEEP_TEMPLATES", "Vous pouvez préparer des templates pour Lyris à l'avance, dans l'onglet Templates de n'importe quel écran.");
define("_AM_FORMULIZE_LYRIS_NEXT_DOCS", "En savoir plus sur <a href='%s' target='_blank'>le passage à Lyris</a> (en anglais).");

// Les questions sur Lyris dans Appearance > Settings, la première fois que le thème du site y est changé pour Lyris
define("_AM_FORMULIZE_LYRIS_SWITCH_TITLE", "Passer à Lyris");
define("_AM_FORMULIZE_LYRIS_SWITCH_INTRO", "Lyris n'a encore jamais été le thème de votre site : choisissez d'abord comment il commence. Rien ne change tant que vous n'avez pas cliqué sur <b>Passer à Lyris</b> à la fin.");
define("_AM_FORMULIZE_LYRIS_SWITCH_SUMMARY", "Prêt à passer à Lyris");
define("_AM_FORMULIZE_LYRIS_SWITCH_SUMMARY_INTRO", "Le passage à Lyris fera ces changements :");
define("_AM_FORMULIZE_LYRIS_SWITCH_SUMMARY_BACKUP", "La copie des templates et le changement des réglages d'écran ne peuvent pas être annulés ici. Si vous voudrez peut-être revenir à vos écrans tels qu'ils sont maintenant, faites une sauvegarde de votre site avant de continuer.");
define("_AM_FORMULIZE_LYRIS_SWITCH_AFTER_TITLE", "Après le passage à Lyris");
define("_AM_FORMULIZE_LYRIS_SWITCH_PLAIN", "Passer à Lyris sans ces changements");
define("_AM_FORMULIZE_LYRIS_SWITCH_BUTTON", "Passer à Lyris");
define("_AM_FORMULIZE_LYRIS_SWITCH_PROBLEMS", "Votre site n'est pas passé à Lyris");
define("_AM_FORMULIZE_LYRIS_SWITCH_NOT_SWITCHED", "Votre site utilise encore %s. Les autres changements ont été faits : quand vous réessaierez, seul ce qui reste à faire sera proposé.");
define("_AM_FORMULIZE_LYRIS_SWITCH_TEMPLATES_FAILED", "Les templates de l'écran « %1\$s » n'ont pas pu être copiés depuis le thème %2\$s. Vérifiez que le serveur web peut écrire dans le dossier modules/formulize/templates/screens.");
define("_AM_FORMULIZE_LYRIS_SWITCH_SETTINGS_FAILED", "Les réglages de l'écran « %s » n'ont pas pu être changés.");
define("_AM_FORMULIZE_LYRIS_SWITCH_NOT_ASKED", "Rien n'a été changé, car ces questions ne s'appliquent plus à votre site. Rechargez la page, puis enregistrez de nouveau vos réglages.");
define("_AM_FORMULIZE_LYRIS_SWITCH_TOKEN_FAILED", "Rien n'a été changé, car la page avait expiré. Rechargez la page, puis enregistrez de nouveau vos réglages.");
define("_AM_FORMULIZE_LYRIS_SWITCH_FAILED", "Lyris n'a pas pu être préparé : votre site n'est pas passé à ce thème.");
define("_AM_FORMULIZE_JS_LYRIS_SWITCH_UNREACHABLE", "Vos réponses n'ont pas pu être envoyées. Vérifiez votre connexion, puis réessayez.");

// Les mots des questions de la mise à jour, dans le script de la page
define("_AM_FORMULIZE_JS_LYRIS_CANCEL", "Annuler");
define("_AM_FORMULIZE_JS_LYRIS_BACK", "Retour");
define("_AM_FORMULIZE_JS_LYRIS_NEXT", "Suivant");
define("_AM_FORMULIZE_JS_LYRIS_UPDATE", "Mettre à jour Formulize maintenant");
define("_AM_FORMULIZE_JS_LYRIS_STEP", "Étape %s sur %s");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_SWITCH", "Votre site passe à Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TRY", "Les webmestres voient le site dans Lyris. Tous les autres voient encore %s.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_KEEP", "Les thèmes restent tels quels.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_LOOK", "Lyris commence avec le style %s.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_LOGO", "Lyris affiche votre logo actuel.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_ICON", "Lyris affiche votre icône de navigateur actuelle.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_LOGO_AND_ICON", "Lyris affiche votre logo et votre icône de navigateur actuels.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_SETTINGS", "%s écrans reçoivent les réglages d'écran de Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_SETTINGS_ONE", "1 écran reçoit les réglages d'écran de Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_SETTINGS_NONE", "Chaque écran garde ses réglages.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATES", "%s écrans reçoivent une copie de leurs templates pour Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATES_ONE", "1 écran reçoit une copie de ses templates pour Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATES_NONE", "Aucun écran ne reçoit de copie de ses templates pour Lyris.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATE_SCREENS", "%s écrans de type template reçoivent une copie de leur code et de leur template pour Lyris, car ils n'ont rien d'autre à utiliser dans ce thème.");
define("_AM_FORMULIZE_JS_LYRIS_SUMMARY_TEMPLATE_SCREENS_ONE", "1 écran de type template reçoit une copie de son code et de son template pour Lyris, car il n'a rien d'autre à utiliser dans ce thème.");
define("_AM_MAP_FILTER_BUTTON_DEFAULT", "Filtrer");
define("_AM_FORMULIZE_SCREEN_LOE_EDITDESTINATION", "Où l'icône de modification doit-elle ouvrir le formulaire de l'entrée ?");
define("_AM_FORMULIZE_SCREEN_LOE_EDITDESTINATION_DRAWER", "Dans le volet à droite");
define("_AM_FORMULIZE_SCREEN_LOE_EDITDESTINATION_SCREEN", "Sur l'écran complet du formulaire");
// les réglages des écrans de type carte, dans l'onglet Options de la carte
define("_AM_MAP_ELEMENTS_LEGEND", "Éléments de la carte");
define("_AM_MAP_LAT_ELEMENT_LABEL", "Élément de latitude");
define("_AM_MAP_LAT_ELEMENT_DESC", "L'élément du formulaire qui contient la latitude de chaque entrée.");
define("_AM_MAP_LNG_ELEMENT_LABEL", "Élément de longitude");
define("_AM_MAP_LNG_ELEMENT_DESC", "L'élément du formulaire qui contient la longitude de chaque entrée.");
define("_AM_MAP_LABEL_ELEMENT_LABEL", "Élément d'étiquette");
define("_AM_MAP_LABEL_ELEMENT_DESC", "L'élément du formulaire dont la valeur sert de titre dans la fenêtre de chaque entrée sur la carte.");
define("_AM_MAP_DESC_ELEMENT_LABEL", "Élément de description (facultatif)");
define("_AM_MAP_DESC_ELEMENT_DESC", "Un élément facultatif dont la valeur s'affiche en paragraphe sous l'étiquette, dans la fenêtre.");
define("_AM_MAP_SELECT_DEFAULT", "-- choisir --");
define("_AM_MAP_NONE_DEFAULT", "-- aucun --");
define("_AM_MAP_FILTERS_LEGEND", "Filtres");
define("_AM_MAP_FILTERS_INTRO", "Indiquez les éléments selon lesquels les utilisateurs peuvent filtrer, au-dessus de la carte. La colonne du terme de recherche remplit le filtre avec une valeur par défaut.");
define("_AM_MAP_ADD_FILTER_COLUMN", "Ajouter une colonne de filtre");
define("_AM_MAP_COLUMN_HEADING", "Colonne");
define("_AM_MAP_DEFAULT_SEARCH_TERM_HEADING", "Terme de recherche par défaut");
define("_AM_MAP_FILTER_TYPE_HEADING", "Type de filtre");
define("_AM_MAP_FUNDAMENTAL_FILTERS_HEADING", "Filtres fondamentaux");
define("_AM_MAP_FUNDAMENTAL_FILTERS_DESC", "Ces filtres s'appliquent toujours et ne sont jamais montrés aux utilisateurs. Les nouvelles entrées créées par cet écran reçoivent des valeurs selon les filtres « Correspond à tout » qui utilisent l'opérateur égal.");
define("_AM_MAP_ENTRY_SCREEN_LEGEND", "Écran de l'entrée");
define("_AM_MAP_VIEW_ENTRY_SCREEN_LABEL", "Écran pour voir l'entrée");
define("_AM_MAP_VIEW_ENTRY_SCREEN_DESC", "Quand un utilisateur clique sur « Voir l'entrée » dans une fenêtre, cet écran sert à afficher l'entrée. Laissez vide pour masquer le lien.");
define("_AM_MAP_SHOW_VIEW_ENTRY_LINK_LABEL", "Afficher le lien « Voir l'entrée » dans les fenêtres");
define("_AM_MAP_SHOW_VIEW_ENTRY_LINK_DESC", "Si coché, un lien « Voir l'entrée » s'affiche dans la fenêtre de chaque entrée sur la carte. Il faut qu'un écran pour voir l'entrée soit choisi ci-dessus.");
define("_AM_MAP_FILTER_BUTTON_LEGEND", "Bouton de filtre");
define("_AM_MAP_FILTER_BUTTON_TEXT", "Texte du bouton de filtre");
define("_AM_MAP_FILTER_BUTTON_TEXT_DESC", "Le texte du bouton qui applique les filtres. Laissez vide pour masquer le bouton.");
define("_AM_MAP_TILES_LEGEND", "Fond de carte");
define("_AM_MAP_TILESET_LABEL", "Couche de tuiles");
define("_AM_MAP_TILESET_OSM", "OpenStreetMap (routes)");
define("_AM_MAP_TILESET_TOPO", "OpenTopoMap (relief)");
define("_AM_MAP_TILESET_ESRI", "Esri World Imagery (satellite)");
define("_AM_ELE_USAGE_SECTION_MAP_SCREENS", "Sur ces écrans de carte");
// Why a screen could not be saved, for any kind of screen. Returned by the MCP tools, and shown in the admin
define("_AM_SCREEN_ERROR_FORM_NOT_LOADED", "Impossible de charger le formulaire %s, auquel appartient cet écran.");
define("_AM_SCREEN_ERROR_FORM_LOCKED", "Le formulaire est verrouillé, ses écrans ne peuvent donc pas être modifiés.");
define("_AM_SCREEN_ERROR_PERMISSION", "Accès refusé : vous n'avez pas la permission de modifier les écrans de ce formulaire.");
define("_AM_SCREEN_ERROR_DATABASE", "La base de données a refusé la modification : %s");
define("_AM_SCREEN_ERROR_COLUMN_NO_ELEMENT", "Chaque colonne doit indiquer un élément.");
define("_AM_SCREEN_ERROR_SEARCH_TYPE", "« %1\$s » n'est pas un search_type valide. Utilisez l'un des suivants : %2\$s.");
define("_AM_SCREEN_ERROR_SEARCH_VALUE", "La valeur default_search_value d'une colonne doit être du texte, mais %s a été fourni.");
define("_AM_SCREEN_ERROR_NOT_SAVED", "L'écran n'a pas pu être enregistré : %s");
// Why a form screen could not be saved. Returned by the MCP tools, and shown in the admin
define("_AM_FORM_SCREEN_ERROR_NOT_FORM", "L'écran %s n'est pas un écran de formulaire, il ne peut donc pas être enregistré comme tel.");
define("_AM_FORM_SCREEN_ERROR_NO_FORM", "Un écran de formulaire ne peut être créé que pour un formulaire qui existe.");
// Why a list screen could not be saved. Returned by the MCP tools
define("_AM_LIST_SCREEN_ERROR_NOT_LIST", "L'écran %s n'est pas un écran de liste, il ne peut donc pas être enregistré comme tel.");
define("_AM_LIST_SCREEN_ERROR_SORT", "« %s » n'est pas un sort_direction valide. Utilisez ASC, DESC ou off.");
define("_AM_LIST_SCREEN_ERROR_NO_FORM", "Un écran de liste ne peut être créé que pour un formulaire qui existe.");
// Why a map screen could not be saved. Shown in the admin when Map Options are saved, and returned by the MCP tools
define("_AM_MAP_SCREEN_ERROR_NOT_MAP", "L'écran %s n'est pas un écran de carte, il ne peut donc pas être enregistré comme tel.");
define("_AM_MAP_SCREEN_ERROR_NO_FORM", "Un écran de carte ne peut être créé que pour un formulaire qui existe.");
define("_AM_MAP_SCREEN_ERROR_FILTER_NO_ELEMENT", "Chaque filtre de recherche doit indiquer un élément.");
define("_AM_MAP_SCREEN_ERROR_ELEMENT_NOT_FOUND", "L'élément « %1\$s », indiqué pour « %2\$s », est introuvable.");
define("_AM_MAP_SCREEN_ERROR_ELEMENT_OTHER_FORM", "L'élément « %1\$s », indiqué pour « %2\$s », n'est pas dans le formulaire de cet écran. Un écran de carte ne peut utiliser que les éléments de son propre formulaire.");
define("_AM_MAP_SCREEN_ERROR_FILTER_ELEMENT_NOT_FOUND", "L'élément « %s », indiqué pour un filtre de recherche, est introuvable.");
define("_AM_MAP_SCREEN_ERROR_FILTER_ELEMENT_OTHER_FORM", "L'élément « %s », indiqué pour un filtre de recherche, n'est pas dans le formulaire de cet écran. Un écran de carte ne peut utiliser que les éléments de son propre formulaire.");
define("_AM_MAP_SCREEN_ERROR_TILESET", "« %1\$s » n'est pas un jeu de tuiles valide. Utilisez l'un des suivants : %2\$s.");
define("_AM_MAP_SCREEN_ERROR_TILE_URL", "« %s » n'est pas une adresse de tuiles utilisable par une carte. Elle doit commencer par https:// ou http://, et contenir {z}, {x} et {y} (ou {-y}) à l'endroit du niveau de zoom et de la position de la tuile, par exemple https://tiles.example.com/{z}/{x}/{y}.png");
define("_AM_MAP_SCREEN_ERROR_EDITDESTINATION", "« %s » n'est pas un endroit valide où ouvrir les entrées. Utilisez drawer ou screen.");
define("_AM_MAP_SCREEN_ERROR_PLOT_BY", "« %s » n'est pas une façon valide d'afficher les entrées sur une carte. Utilisez points ou shapes.");
define("_AM_MAP_SCREEN_ERROR_NOT_SHAPE_ELEMENT", "L'élément « %s » n'est pas un élément de forme sur une carte, il ne peut donc pas contenir les zones d'une carte. Utilisez un élément de forme sur une carte du formulaire de cet écran.");
define("_AM_MAP_TILESET_CUSTOM", "Personnalisé...");
define("_AM_MAP_TILESET_URL_LABEL", "Modèle d'adresse des tuiles");
define("_AM_MAP_TILESET_URL_DESC", "Modèle d'adresse Leaflet, par exemple https://tiles.example.com/{z}/{x}/{y}.png?key={key}. Mettez {key} là où votre clé d'API doit apparaître.");
define("_AM_MAP_TILESET_KEY_LABEL", "Clé d'API ou jeton d'accès");
define("_AM_MAP_TILESET_KEY_DESC", "Laissez vide si aucune clé n'est nécessaire. Elle remplace {key} dans l'adresse ci-dessus.");
define("_AM_MAP_TILESET_ATTRIBUTION_LABEL", "Attribution");
define("_AM_MAP_TILESET_ATTRIBUTION_DESC", "Le HTML d'attribution affiché sur la carte (exigé par la plupart des fournisseurs).");
define("_AM_MAP_TEMPLATES_THEME_LABEL", "Templates affichés pour ce thème :");
define("_AM_MAP_TEMPLATES_TOP_LEGEND", "Template du haut");
define("_AM_MAP_TEMPLATES_MAP_LEGEND", "Template de la carte");
define("_AM_MAP_TEMPLATES_BOTTOM_LEGEND", "Template du bas");
define("_AM_MAP_OPTIONS_TAB", "Options de la carte");
define("_AM_MAP_EDITDESTINATION_LABEL", "Où les entrées doivent-elles s'ouvrir ?");
define("_AM_MAP_EDITDESTINATION_DESC", "C'est là que le lien « Voir l'entrée » de chaque fenêtre ouvre l'entrée, et que le bouton d'ajout ouvre une nouvelle entrée.");
define("_AM_MAP_ADD_BUTTON_LEGEND", "Ajout d'entrées");
define("_AM_MAP_ADD_BUTTON_TEXT", "Texte du bouton d'ajout");
define("_AM_MAP_ADD_BUTTON_TEXT_DESC", "Le texte du bouton qui ajoute une entrée. On clique sur le bouton, puis sur la carte là où va la nouvelle entrée, ou aux coins de sa zone, et le formulaire s'ouvre avec ce point ou cette zone déjà rempli. Laissez vide pour ne pas avoir de bouton. Le bouton n'apparaît que pour les personnes qui peuvent ajouter des entrées à ce formulaire.");
define("_AM_MAP_ADD_BUTTON_DEFAULT", "Ajouter à la carte");
define("_AM_MAP_PLOT_BY_LABEL", "Afficher les entrées comme");
define("_AM_MAP_PLOT_BY_POINTS", "Des points, placés par un élément de latitude et un élément de longitude");
define("_AM_MAP_PLOT_BY_SHAPES", "Des zones, dessinées par un élément de forme sur une carte");
define("_AM_MAP_SHAPE_ELEMENT_LABEL", "Élément de forme sur une carte");
define("_AM_MAP_SHAPE_ELEMENT_DESC", "L'élément qui contient la zone de chaque entrée. Seuls les éléments de forme sur une carte de ce formulaire sont proposés. Si le formulaire n'en a aucun, vous pouvez en ajouter un ici : il est ajouté à l'enregistrement, avec le libellé Zone.");
define("_AM_MAP_SHAPE_ADD_NEW_OPTION", "Ajouter un nouvel élément de forme sur une carte au formulaire");
define("_AM_MAP_SHAPE_ADD_CAPTION_DEFAULT", "Zone");
define("_AM_MAP_SHAPE_ADD_FAILED", "Erreur : impossible d'ajouter l'élément de forme sur une carte : %s");
define("_AM_ELE_MAPSHAPE_HEIGHT", "Hauteur de la carte, en pixels");
define("_AM_ELE_MAPSHAPE_START", "Où la carte commence, pour une entrée qui n'a pas encore de zone");
define("_AM_ELE_MAPSHAPE_START_DESC", "La latitude et la longitude du centre de la carte, en degrés décimaux, et le niveau de zoom au départ, de 1 pour le monde entier à 19 pour un seul bâtiment. Laissez vide pour commencer avec le monde entier.");
define("_AM_ELE_MAPSHAPE_LAT", "Latitude");
define("_AM_ELE_MAPSHAPE_LNG", "Longitude");
define("_AM_ELE_MAPSHAPE_ZOOM", "Zoom");
define("_AM_ELE_MAPSHAPE_ERROR_NO_TILE_URL", "Un jeu de tuiles « custom » a besoin de customTileUrl, l'adresse du service de tuiles.");
define("_AM_ELE_MAPSHAPEAREA_SHAPE_ELEMENT", "Élément de forme sur une carte mesuré");
define("_AM_ELE_MAPSHAPEAREA_SHAPE_ELEMENT_DESC", "La superficie de la zone de cet élément est calculée chaque fois qu'une entrée est enregistrée.");
define("_AM_ELE_MAPSHAPEAREA_NO_SHAPE_ELEMENTS", "Ce formulaire n'a aucun élément de forme sur une carte");
define("_AM_ELE_MAPSHAPEAREA_NEEDS_SHAPE", "Erreur : la superficie d'une zone a besoin d'un élément de forme sur une carte du même formulaire à mesurer.");
define("_AM_ELE_MAPSHAPEAREA_UNIT", "Unité");
define("_AM_ELE_MAPSHAPEAREA_UNIT_HECTARES", "Hectares");
define("_AM_ELE_MAPSHAPEAREA_UNIT_ACRES", "Acres");
define("_AM_ELE_MAPSHAPEAREA_UNIT_SQUARE_KILOMETRES", "Kilomètres carrés");
define("_AM_ELE_MAPSHAPEAREA_UNIT_SQUARE_MILES", "Milles carrés");
define("_AM_ELE_MAPSHAPEAREA_UNIT_SQUARE_METRES", "Mètres carrés");
define("_AM_ELE_MAPSHAPEAREA_DECIMALS", "Décimales");
define("_AM_ELE_MAPSHAPEAREA_UPDATE_LEGEND", "La superficie des zones des entrées");
define("_AM_ELE_MAPSHAPEAREA_UPDATE", "Mettre à jour les superficies");
define("_AM_ELE_MAPSHAPEAREA_UPDATING", "Mise à jour des superficies...");
define("_AM_ELE_MAPSHAPEAREA_UPDATED", "Les superficies sont à jour.");
define("_AM_ELE_MAPSHAPEAREA_UPDATE_DESC", "La superficie de chaque entrée est calculée quand l'entrée est enregistrée. Après avoir changé l'unité ou les décimales, ou ajouté cet élément à un formulaire qui a déjà des zones, cliquez sur Mettre à jour les superficies pour toutes les recalculer. Sur un formulaire qui a beaucoup d'entrées, cela peut prendre un moment.");

// Onglet Listes d'activité d'un formulaire
define("_AM_APP_ACTIVITY", "Listes d'activité");
define("_AM_ELE_USAGE_SECTION_ACTIVITY_LISTS","Dans ces listes d'activité");
define("_AM_ACTIVITY_NONE", "Ce formulaire n'a aucune liste d'activité.");
define("_AM_ACTIVITY_ADD", "Ajouter une liste d'activité");
define("_AM_ACTIVITY_NEW_TITLE", "Nouvelle liste d'activité");
define("_AM_ACTIVITY_DELETE", "Supprimer cette liste d'activité");
define("_AM_ACTIVITY_DELETE_CONFIRM", "Supprimer cette liste d'activité ? Aucune entrée ne sera supprimée. Les autres modifications de cette page seront enregistrées.");
define("_AM_ACTIVITY_NAME", 'Nom'); // the box with a list's title and handle
define("_AM_ACTIVITY_TITLE", "Titre");
define("_AM_ACTIVITY_HANDLE", "Identifiant");
define("_AM_ACTIVITY_HANDLE_DESC", "Le nom qui désigne cette liste dans les écrans de type template. Si vous le changez, changez-le aussi dans les écrans de type template qui l'utilisent.");
define("_AM_ACTIVITY_ICON", 'Icône');
define("_AM_ACTIVITY_ICON_CLOCK", 'L\'horloge');
define("_AM_ACTIVITY_ICON_EMOJI", 'Un émoji');
define("_AM_ACTIVITY_ICON_FA", 'Une icône Font Awesome');
define("_AM_ACTIVITY_ICON_CHOSEN", 'Choisie :');
define("_AM_ACTIVITY_ICON_CHANGE", 'Changer');
define("_AM_ACTIVITY_ICON_SEARCH", 'Chercher parmi les icônes');
define("_AM_ACTIVITY_ICON_CHOICES", 'Icônes Font Awesome à choisir');
define("_AM_ACTIVITY_ICON_DESC", 'Affichée à côté du titre de la liste. Pour taper un émoji, appuyez sur Contrôle, Commande et Espace sur un Mac, ou sur la touche Windows et le point sous Windows.');
define("_AM_ACTIVITY_ICON_UNAVAILABLE", 'Les icônes Font Awesome n\'ont pas pu être chargées. Font Awesome vient de son propre site, alors vérifiez que cet ordinateur peut joindre use.fontawesome.com.');
define("_AM_ACTIVITY_ICON_SHOWING", '%1$s des %2$s icônes correspondantes sont affichées. Tapez davantage pour réduire la liste.');
define("_AM_ACTIVITY_ICON_NONE", 'Aucune icône ne correspond.');
define("_AM_ACTIVITY_GROUPS", "Quels groupes voient cette liste ?");
define("_AM_ACTIVITY_GROUPS_DESC", "Personne ne voit la liste tant que vous n'avez pas choisi de groupe. Chacun ne voit que les entrées qu'il a la permission de voir dans le formulaire. Les webmestres ne voient la liste que si l'un de leurs groupes est choisi.");
define("_AM_ACTIVITY_ENTRIES", "Quelles entrées sont dans la liste ?");
define("_AM_ACTIVITY_SHOW_NEW", "Nouvelles entrées");
define("_AM_ACTIVITY_SHOW_UPDATED", "Entrées modifiées");
define("_AM_ACTIVITY_SHOW_DELETED", "Entrées supprimées");
define("_AM_ACTIVITY_NEEDS_REVISIONS", "Activez l'historique des révisions de ce formulaire pour montrer les suppressions dans une liste d'activité.");
define("_AM_ACTIVITY_SECONDS_TO_CREATE", "Traiter plusieurs modifications d'une entrée comme une seule si elles ont lieu à moins de ce nombre de secondes les unes des autres :");
define("_AM_ACTIVITY_SECONDS_TO_CREATE_DESC", "Par exemple, quand une procédure modifie une entrée juste après sa création, la liste la montre toujours comme Nouveau, et non comme Modifié. Utilisez un nombre plus élevé si ce formulaire a des procédures qui prennent plus de temps.");
define("_AM_ACTIVITY_SCOPE", "Les entrées de qui ?");
define("_AM_ACTIVITY_SCOPE_ALL", "Toutes les entrées que la personne peut voir");
define("_AM_ACTIVITY_SCOPE_GROUP", "Les entrées des groupes de la personne");
define("_AM_ACTIVITY_SCOPE_MINE", "Les entrées de la personne elle-même");
define("_AM_ACTIVITY_SCOPE_CHOICE", "Laisser les gens choisir les entrées de qui la liste montre");
define("_AM_ACTIVITY_SCOPE_CHOICE_DESC", "La liste commence avec les entrées choisies ci-dessus, et a un menu dans son coin pour montrer les entrées de la personne elle-même, celles de ses groupes, ou toutes les entrées qu'elle peut voir. Elle n'offre que ce que les permissions du formulaire lui permettent de voir : une personne qui ne peut voir que ses propres entrées n'a pas de menu.");
define("_AM_ACTIVITY_CONDITIONS", "Les entrées doivent-elles remplir des conditions ?");
define("_AM_ACTIVITY_UNSEEN_ONLY", "Ne montrer que les entrées que l'utilisateur n'a pas encore vues");
define("_AM_ACTIVITY_UNSEEN_ONLY_DESC", "Un utilisateur a vu une entrée quand il l'ouvre, ou quand il marque la liste comme vue. Si quelqu'un d'autre modifie l'entrée, elle est de nouveau non vue. Les modifications qu'un utilisateur fait lui-même comptent comme vues.");
define("_AM_ACTIVITY_SEEN_BEFORE", "Compter comme vues toutes les entrées antérieures à cette date :");
define("_AM_ACTIVITY_SEEN_BEFORE_TIME", "Heure");
define("_AM_ACTIVITY_SEEN_BEFORE_CLEAR", "Effacer");
define("_AM_ACTIVITY_SEEN_BEFORE_DESC", "Si vous ne choisissez pas de date, toutes les entrées existantes du formulaire seront considérées comme non vues par les utilisateurs.");
define("_AM_ACTIVITY_CONDITIONS_INTRO", "Ne montrer que les entrées qui remplissent ces conditions :");
define("_AM_ACTIVITY_CONDITIONS_DESC", "Utilisez {USER} pour la personne qui regarde la liste, par exemple quand le superviseur est {USER}.");
define("_AM_ACTIVITY_COLUMNS", "Quels éléments sont montrés dans la liste ?");
define("_AM_ACTIVITY_COLUMNS_DESC", "Chaque entrée est nommée par l'identifiant principal du formulaire. Les éléments que vous choisissez ici sont montrés sous le nom, sauf aux personnes qui ne peuvent pas les voir dans le formulaire. Le nom d'un élément est son en-tête de colonne, ou son libellé s'il n'a pas d'en-tête de colonne.");
define("_AM_ACTIVITY_SHOW_VALUE", "Montrer seulement la valeur de l'élément"); // heads a column of checkboxes, one for each element
define("_AM_ACTIVITY_SHOW_NAME_AND_VALUE", "Montrer le nom et la valeur de l'élément");
define("_AM_ACTIVITY_DISPLAY", "Comment fonctionne la liste ?");
define("_AM_ACTIVITY_ENTRY_LIMIT", "Nombre maximum d'entrées à montrer");
define("_AM_ACTIVITY_DAY_LIMIT", "Ne montrer que les entrées de ce nombre de jours");
define("_AM_ACTIVITY_DAY_LIMIT_DESC", "Laissez ce champ vide pour montrer les entrées quel que soit leur âge, par exemple dans une liste de ce qui doit être approuvé.");
define("_AM_ACTIVITY_ENTRY_SCREEN", "Les entrées s'ouvrent dans");
define("_AM_ACTIVITY_LIST_SCREEN", "« Tout voir » mène à");
define("_AM_ACTIVITY_LIST_SCREEN_DESC", "« Tout voir » ouvre l'écran tel quel, sans les conditions ci-dessus. Si cette liste a des conditions, choisissez un écran qui a les mêmes.");
define("_AM_ACTIVITY_DEFAULT_FORM_SCREEN", "L'écran de formulaire par défaut du formulaire");
define("_AM_ACTIVITY_DEFAULT_LIST_SCREEN", "L'écran de liste par défaut du formulaire");
define("_AM_ACTIVITY_ON_HOMEPAGE", "Montrer cette liste sur la page Toutes les applications");
define("_AM_ACTIVITY_TEMPLATE_CODE", "Pour montrer cette liste dans un écran de type template, mettez ce code PHP dans la section Custom code de l'écran :");
define("_AM_ACTIVITY_TEMPLATE_VARIABLE", "Mettez ensuite ceci dans la section Template, à l'endroit où la liste doit apparaître :");
define("_AM_ACTIVITY_TEMPLATE_SAME_NAME", 'Le nom qui suit le $ doit être le même aux deux endroits.');
define("_AM_ACTIVITY_ERROR_SAVE", "Erreur : la liste d'activité « %s » n'a pas pu être enregistrée.");
define("_AM_ACTIVITY_ERROR_NOT_FOUND", "Il n'y a pas de liste d'activité avec l'identifiant %s.");
define("_AM_ACTIVITY_ERROR_NO_FORM", "Il n'y a pas de formulaire avec l'identifiant %s.");
define("_AM_ACTIVITY_ERROR_TABLE_FORM", "Ce formulaire est fait à partir d'une table que Formulize n'a pas créée, il ne peut donc pas avoir de listes d'activité. Ses entrées n'ont pas de dates de création ni de modification.");
define("_AM_ACTIVITY_ERROR_FORM_LOCKED", "Le formulaire est verrouillé, ses listes d'activité ne peuvent donc pas être modifiées.");
define("_AM_ACTIVITY_ERROR_PERMISSION", "Permission refusée : vous n'avez pas la permission de modifier les listes d'activité de ce formulaire.");
define("_AM_ACTIVITY_ERROR_ELEMENT", "L'élément %1\$s n'est pas un des éléments du formulaire « %2\$s » qui contiennent une valeur, la liste ne peut donc pas le montrer.");
define("_AM_ACTIVITY_ERROR_CONDITION_ELEMENT", "Les conditions ne peuvent utiliser que les éléments du formulaire de la liste, « %2\$s », et l'élément %1\$s n'en fait pas partie.");
define("_AM_ACTIVITY_ERROR_ENTRY_SCREEN", "L'écran %1\$s n'est pas un écran de formulaire du formulaire « %2\$s », les entrées ne peuvent donc pas s'y ouvrir.");
define("_AM_ACTIVITY_ERROR_VIEW_ALL_SCREEN", "L'écran %1\$s n'est pas un écran de liste, de calendrier, de carte ou de gabarit du formulaire « %2\$s », Tout voir ne peut donc pas y mener.");
define("_AM_ACTIVITY_ERROR_DELETED", "Une liste ne peut montrer les entrées supprimées que si le formulaire garde l'historique des révisions. Activez-le d'abord dans les paramètres du formulaire.");
define("_AM_ACTIVITY_ERROR_SEEN_BEFORE", "Erreur : « %s » n'est pas une date. Tapez la date sous la forme 2026-12-31, ou avec une heure, 2026-12-31 14:30.");
define("_AM_ACTIVITY_ERROR_DELETE", "Erreur : la liste d'activité « %s » n'a pas pu être supprimée.");

include_once XOOPS_ROOT_PATH.'/modules/formulize/language/english/admin.php'; // just to catch whatever constants might be missing
