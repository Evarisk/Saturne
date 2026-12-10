<?php

/* Copyright (C) 2022-2023 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    lib/user.lib.php
 * \ingroup saturne
 * \brief   Library files with common functions for Saturne User
 */

/**
 *  Return a link to the user card (with optionaly the picto)
 *  Use this->id,this->lastname, this->firstname
 *
 * @param  User   $object                User object
 * @param  int    $withpictoimg          Include picto in link (0=No picto, 1=Include picto into link, 2=Only picto, -1=Include photo into link, -2=Only picto photo, -3=Only photo very small)
 * @param  string $option                On what the link point to ('leave', 'nolink', )
 * @param  int    $infologin             0=Add default info tooltip, 1=Add complete info tooltip, -1=No info tooltip
 * @param  int    $notooltip             1=Disable tooltip on picto and name
 * @param  int    $maxlen                Max length of visible username
 * @param  int    $hidethirdpartylogo    Hide logo of thirdparty if user is external user
 * @param  string $mode                  ''=Show firstname and lastname, 'firstname'=Show only firstname, 'firstelselast'=Show firstname or lastname if not defined, 'login'=Show login
 * @param  string $morecss               Add more css on link
 * @param  int    $save_lastsearch_value -1=Auto, 0=No save of lastsearch_values when clicking, 1=Save lastsearch_values whenclicking
 * @param  int    $display_initials      Show only initials for firstname/lastname of user
 * @return string                        String with URL
 */
function get_nom_url_user(User $object, $withpictoimg = 0, $option = '', $infologin = 0, $notooltip = 0, $maxlen = 24, $hidethirdpartylogo = 0, $mode = '', $morecss = '', $save_lastsearch_value = -1, $display_initials = 1)
{
    global $langs, $conf, $db, $hookmanager, $dolibarr_main_demo;
    global $menumanager;
    if (! empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER) && $withpictoimg) {
        $withpictoimg = 0;
    }

    $result = '';
    $label = '';
    if (! empty($object->photo)) {
        $label .= '<div class="photointooltip">';
        // Force height to 60 so we total height of tooltip can be calculated and collision can be managed
        $label .= Form::showphoto('userphoto', $object, 0, 60, 0, 'photowithmargin photologintooltip', 'small', 0, 1);
        $label .= '</div><div style="clear: both;"></div>';
    }

    // Info Login
    $company = '';
    $companylink = '';
    $label                               .= '<div class="centpercent">';
    $label                               .= '<u>' . $langs->trans("User") . '</u><br>';
    $label                               .= '<b>' . $langs->trans('Name') . ':</b> ' . $object->getFullName($langs, '');
    if (! empty($object->login)) {
        $label .= '<br><b>' . $langs->trans('Login') . ':</b> ' . $object->login;
    }
    if (! empty($object->job)) {
        $label   .= '<br><b>' . $langs->trans("Job") . ':</b> ' . $object->job;
    }
    $label                               .= '<br><b>' . $langs->trans("Email") . ':</b> ' . $object->email;
    if (! empty($object->phone)) {
        $label .= '<br><b>' . $langs->trans("Phone") . ':</b> ' . $object->phone;
    }
    if (! empty($object->admin)) {
        $label                           .= '<br><b>' . $langs->trans("Administrator") . '</b>: ' . yn($object->admin);
    }
    // Add thirdparty for external users
    if (! empty($object->socid)) {
        $thirdpartystatic = new Societe($db);
        $result = $thirdpartystatic->fetch((int) $object->socid);
        if ($result > 0) {
            // picto only of company
            if (empty($hidethirdpartylogo)) {
                $companylink = ' ' . $thirdpartystatic->getNomUrl(2, (($option == 'nolink') ? 'nolink' : ''));
            }
            $company = ' (' . $langs->trans("Company") . ': ' . $thirdpartystatic->name . ')';
        }
    }
    $type   = ($object->socid ? $langs->trans("External") . $company : $langs->trans("Internal"));
    $label .= '<br><b>' . $langs->trans("Type") . ':</b> ' . $type;
    $label .= '<br><b>' . $langs->trans("Status") . '</b>: ' . $object->getLibStatut(4);
    $label .= '</div>';
    if ($infologin > 0) {
        $label                                                        .= '<br>';
        $label                                                        .= '<br><u>' . $langs->trans("Session") . '</u>';
        $label                                                        .= '<br><b>' . $langs->trans("IPAddress") . '</b>: ' . $_SERVER["REMOTE_ADDR"];
        if (! empty($conf->global->MAIN_MODULE_MULTICOMPANY)) {
            $label .= '<br><b>' . $langs->trans("ConnectedOnMultiCompany") . ':</b> ' . $conf->entity . ' (user entity ' . $object->entity . ')';
        }
        $label                                                        .= '<br><b>' . $langs->trans("AuthenticationMode") . ':</b> ' . $_SESSION["dol_authmode"] . (empty($dolibarr_main_demo) ? '' : ' (demo)');
        $label                                                        .= '<br><b>' . $langs->trans("ConnectedSince") . ':</b> ' . dol_print_date($object->datelastlogin, "dayhour", 'tzuser');
        $label                                                        .= '<br><b>' . $langs->trans("PreviousConnexion") . ':</b> ' . dol_print_date($object->datepreviouslogin, "dayhour", 'tzuser');
        $label                                                        .= '<br><b>' . $langs->trans("CurrentTheme") . ':</b> ' . $conf->theme;
        $label                                                        .= '<br><b>' . $langs->trans("CurrentMenuManager") . ':</b> ' . $menumanager->name;
        $s                                                             = picto_from_langcode($langs->getDefaultLang());
        $label                                                        .= '<br><b>' . $langs->trans("CurrentUserLanguage") . ':</b> ' . ($s ? $s . ' ' : '') . $langs->getDefaultLang();
        $label                                                        .= '<br><b>' . $langs->trans("Browser") . ':</b> ' . $conf->browser->name . ($conf->browser->version ? ' ' . $conf->browser->version : '') . ' (' . $_SERVER['HTTP_USER_AGENT'] . ')';
        $label                                                        .= '<br><b>' . $langs->trans("Layout") . ':</b> ' . $conf->browser->layout;
        $label                                                        .= '<br><b>' . $langs->trans("Screen") . ':</b> ' . $_SESSION['dol_screenwidth'] . ' x ' . $_SESSION['dol_screenheight'];
        if ($conf->browser->layout == 'phone') {
            $label                 .= '<br><b>' . $langs->trans("Phone") . ':</b> ' . $langs->trans("Yes");
        }
        if (! empty($_SESSION["disablemodules"])) {
            $label             .= '<br><b>' . $langs->trans("DisabledModules") . ':</b> <br>' . join(', ', explode(',', $_SESSION["disablemodules"]));
        }
    }
    if ($infologin < 0) {
        $label = '';
    }

    $url                         = DOL_URL_ROOT . '/user/card.php?id=' . $object->id;
    if ($option == 'leave') {
        $url = DOL_URL_ROOT . '/holiday/list.php?id=' . $object->id;
    }

    // Add param to save lastsearch_values or not
    if ($option != 'nolink') {
        $add_save_lastsearch_values                                                                                      = ($save_lastsearch_value == 1 ? 1 : 0);
        if ($save_lastsearch_value == -1 && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) {
            $add_save_lastsearch_values = 1;
        }
        if ($add_save_lastsearch_values) {
            $url                                                                           .= '&save_lastsearch_values=1';
        }
    }

    $linkclose = "";
    if ($option == 'blank') {
        $linkclose .= ' target=_blank';
    }
    $linkstart = '<a href="' . $url . '"';
    if (empty($notooltip)) {
        if (! empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
            $langs->load("users");
            $label      = $langs->trans("ShowUser");
            $linkclose .= ' alt="' . dol_escape_htmltag($label, 1) . '"';
        }
        $linkclose .= ' title="' . dol_escape_htmltag($label, 1) . '"';
        $linkclose .= ' class="classfortooltip' . ($morecss ? ' ' . $morecss : '') . '"';
    /*
      $hookmanager->initHooks(array('userdao'));
         $parameters=array('id'=>$object->id);
      $reshook=$hookmanager->executeHooks('getnomurltooltip',$parameters,$object,$action);    // Note that $action and $object may have been modified by some hooks
      if ($reshook > 0) $linkclose = $hookmanager->resPrint;
         */
    }

    $linkstart .= $linkclose . '>';
    $linkend    = '</a>';
    //if ($withpictoimg == -1) $result.='<div class="nowrap">';
    $result .= (($option == 'nolink') ? '' : $linkstart);
    if ($withpictoimg) {
        $paddafterimage                              = '';
        if (abs($withpictoimg) == 1) {
            $paddafterimage = 'style="margin-' . ($langs->trans("DIRECTION") == 'rtl' ? 'left' : 'right') . ': 3px;"';
        }
        // Only picto
        if ($withpictoimg > 0) {
            $picto = '<!-- picto user --><span class="nopadding userimg' . ($morecss ? ' ' . $morecss : '') . '">' . img_object('', 'user', $paddafterimage . ' ' . ($notooltip ? '' : 'class="paddingright classfortooltip"'), 0, 0, $notooltip ? 0 : 1) . '</span>';
        } else {
            // Picto must be a photo
            $picto = '<!-- picto photo user --><span class="nopadding userimg' . ($morecss ? ' ' . $morecss : '') . '"' . ($paddafterimage ? ' ' . $paddafterimage : '') . '>' . Form::showphoto('userphoto', $object, 0, 0, 0, 'userphoto' . ($withpictoimg == -3 ? 'small' : ''), 'mini', 0, 1) . '</span>';
        }
        $result    .= $picto;
    }

    if ($withpictoimg > -2 && $withpictoimg != 2 && $display_initials) {
        $initials = '';
        if (dol_strlen($object->firstname)) {
            $initials .= str_split($object->firstname, 1)[0];
        }
        if (dol_strlen($object->lastname)) {
            $initials .= str_split($object->lastname, 1)[0];
        }
        if (empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
            $result .= '<span class=" nopadding usertext' . (( ! isset($object->statut) || $object->statut) ? '' : ' strikefordisabled') . ($morecss ? ' ' . $morecss : '') . '">';
        }
        if ($mode == 'login') {
            $result                                  .= $initials;
        } else {
            $result                                                   .= $initials;
        }
        if (empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
            $result .= '</span>';
        }
    } elseif ($display_initials == 0) {
        if (empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
            $result .= '<span class="nopadding usertext' . (( ! isset($object->statut) || $object->statut) ? '' : ' strikefordisabled') . ($morecss ? ' ' . $morecss : '') . '">';
        }
        if ($mode == 'login') {
            $result .= dol_string_nohtmltag(dol_trunc($object->login, $maxlen));
        } else {
            $result .= dol_string_nohtmltag($object->getFullName($langs, '', ($mode == 'firstelselast' ? 3 : ($mode == 'firstname' ? 2 : -1)), $maxlen));
        }
        if (empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
            $result .= '</span>';
        }
    }
    $result .= (($option == 'nolink') ? '' : $linkend);
    //if ($withpictoimg == -1) $result.='</div>';

    $result .= $companylink;
    global $action;
    $hookmanager->initHooks(array('userdao'));
    $parameters               = array('id' => $object->id, 'getnomurluser' => $result);
    $reshook                  = $hookmanager->executeHooks('getNomUrlUser', $parameters, $object, $action);
    if ($reshook > 0) {
        $result = $hookmanager->resPrint;
    } else {
        $result             .= $hookmanager->resPrint;
    }

    return $result;
}

/**
 * Return whether a user may create users, with the check of the user card of Dolibarr (user/card.php).
 *
 * In the transverse mode of Multicompany a user reaches an entity through their groups in it only: the new
 * user has to be put in a group of the current entity, so the author must also be allowed to edit groups.
 *
 * @param  User $user User to check, the logged-in user in general
 * @return bool       True if the user may create a user from the current entity
 */
function saturne_user_can_create_user(User $user): bool
{
    if (!empty($user->socid) || (empty($user->admin) && !$user->hasRight('user', 'user', 'write'))) {
        return false;
    }

    if (isModEnabled('multicompany') && getDolGlobalInt('MULTICOMPANY_TRANSVERSE_MODE') && getDolGlobalString('MAIN_USE_ADVANCED_PERMS')) {
        return !empty($user->admin) || $user->hasRight('user', 'group_advance', 'write');
    }

    return true;
}

/**
 * Create a user from a name only, for the quick creation of a user from a user select.
 *
 * The login is built as Dolibarr suggests it on its user card (dol_buildlogin()), followed by a number when
 * it is already taken. The entity is the one the user card of Dolibarr would give.
 *
 * @param  User     $author    User creating the account, also checked for the permission
 * @param  string   $lastname  Last name, required
 * @param  string   $firstname First name
 * @param  string   $email     Email address, may be empty
 * @param  int      $groupId   Group of the current entity to put the user in, required in the transverse mode of Multicompany
 * @param  array    $errors    Translated error messages, filled on failure
 * @return int                 Id of the new user, < 0 on error
 */
function saturne_create_user_from_name(User $author, string $lastname, string $firstname = '', string $email = '', int $groupId = 0, array &$errors = []): int
{
    global $conf, $db, $langs;

    require_once DOL_DOCUMENT_ROOT . '/core/lib/functions2.lib.php';
    require_once DOL_DOCUMENT_ROOT . '/user/class/usergroup.class.php';

    $langs->loadLangs(['users', 'errors']);

    $lastname  = trim($lastname);
    $firstname = trim($firstname);
    $email     = preg_replace('/\s+/', '', $email);

    if (!saturne_user_can_create_user($author)) {
        $errors[] = $langs->trans('NotEnoughPermissions');
        return -1;
    }

    if ($lastname === '') {
        $errors[] = $langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('LastName'));
    }
    if ($email !== '' && !isValidEmail($email)) {
        $errors[] = $langs->trans('ErrorBadEMail', $email);
    }

    $transverseMode = isModEnabled('multicompany') && getDolGlobalInt('MULTICOMPANY_TRANSVERSE_MODE');
    $group          = new UserGroup($db);
    if ($groupId > 0) {
        // Only a group of the current entity may be given: the list of the form shows no other
        if ($group->fetch($groupId) <= 0 || !in_array((int) $group->entity, array_map('intval', explode(',', getEntity('usergroup'))), true)) {
            $errors[] = $langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('Group'));
        }
    } elseif ($transverseMode) {
        $errors[] = $langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('Group'));
    }

    $newUser = new User($db);
    if (!empty($conf->file->main_limit_users) && $newUser->getNbOfUsers('active') >= $conf->file->main_limit_users) {
        $errors[] = $langs->trans('YourQuotaOfUsersIsReached');
    }

    if (!empty($errors)) {
        return -1;
    }

    // All users are in the master entity in the transverse mode, as on the user card of Dolibarr
    $newUser->entity    = $transverseMode ? 1 : (int) $conf->entity;
    $newUser->lastname  = $lastname;
    $newUser->firstname = $firstname;
    $newUser->email     = $email;

    // A name with no latin letter leaves the built login empty
    $baseLogin = dol_buildlogin($lastname, $firstname) ?: 'user';
    $login     = $baseLogin;
    $userTmp   = new User($db);
    for ($i = 2; $userTmp->fetch(0, $login, '', 0, $newUser->entity) > 0; $i++) {
        $login   = $baseLogin . $i;
        $userTmp = new User($db);
    }
    $newUser->login = $login;

    $db->begin();

    $result = $newUser->create($author);
    if ($result > 0 && $groupId > 0 && $newUser->SetInGroup($groupId, $conf->entity) < 0) {
        $result = -1;
    }
    if ($result <= 0) {
        $db->rollback();
        $errors[] = $langs->trans($newUser->error ?: 'Error');
        $errors   = array_merge($errors, $newUser->errors);
        return -1;
    }

    $db->commit();

    return $newUser->id;
}

/**
 * Return the label a user has in the lists of Form::select_dolusers(), without the details in brackets.
 *
 * @param  User   $user User to show
 * @return string       Full name in the order of the MAIN_FIRSTNAME_NAME_POSITION setting
 */
function saturne_get_user_select_label(User $user): string
{
    global $langs;

    $label = $user->getFullName($langs, getDolGlobalString('MAIN_FIRSTNAME_NAME_POSITION') ? 0 : 1, -1);

    return $label !== '' ? $label : $user->login;
}

/**
 * Return the "+" button and the quick creation form of a user, to print right after a user select.
 *
 * The button opens, under the select, a form asking the last name, the first name and optionally the email;
 * the user created is added to the select and selected (js/modules/userQuickCreate.js). A search of the
 * select that finds nobody offers to create the person searched for. Nothing is returned to a user who may
 * not create users.
 *
 * The fields have no name: the form is printed inside the form of the page and must not post with it.
 *
 * @param  string $selectId Id of the user select (the htmlname given to selectarray() or select_dolusers())
 * @param  array  $args     Options: 'defaultGroupId' (int) group preselected in the transverse mode of Multicompany
 * @return string           HTML of the button and of the form
 */
function saturne_get_user_quick_create_html(string $selectId, array $args = []): string
{
    global $conf, $db, $form, $langs, $user;

    if (!saturne_user_can_create_user($user)) {
        return '';
    }

    $langs->load('users');

    if (!is_object($form)) {
        require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
        $form = new Form($db);
    }

    $panelId = 'saturne-user-quick-create-' . dol_sanitizeFileName($selectId);

    $out  = ' <span class="saturne-user-quick-create-open fas fa-plus-circle valignmiddle paddingleft cursorpointer" data-panel="' . dol_escape_htmltag($panelId) . '" title="' . dol_escape_htmltag($langs->transnoentities('UserQuickCreate')) . '" role="button" tabindex="0"></span>';
    $out .= '<div class="saturne-user-quick-create hidden" id="' . dol_escape_htmltag($panelId) . '"';
    $out .= ' data-select-id="' . dol_escape_htmltag($selectId) . '"';
    $out .= ' data-firstname-first="' . (getDolGlobalString('MAIN_FIRSTNAME_NAME_POSITION') ? 0 : 1) . '"';
    $out .= ' data-offer-label="' . dol_escape_htmltag($langs->transnoentities('UserQuickCreateOffer', '%s')) . '"';
    $out .= ' data-lastname-required="' . dol_escape_htmltag($langs->transnoentities('ErrorFieldRequired', $langs->transnoentitiesnoconv('LastName'))) . '"';
    $out .= ' data-created-label="' . dol_escape_htmltag($langs->transnoentities('UserQuickCreateCreated', '%s')) . '">';
    $out .= '<div class="saturne-user-quick-create__title">' . img_picto('', 'user', 'class="pictofixedwidth"') . $langs->trans('UserQuickCreateTitle') . '</div>';
    $out .= '<div class="saturne-user-quick-create__fields">';
    $out .= '<input type="text" class="flat saturne-user-quick-create__lastname" placeholder="' . dol_escape_htmltag($langs->transnoentities('LastName')) . ' *" aria-label="' . dol_escape_htmltag($langs->transnoentities('LastName')) . '" autocomplete="off">';
    $out .= '<input type="text" class="flat saturne-user-quick-create__firstname" placeholder="' . dol_escape_htmltag($langs->transnoentities('FirstName')) . '" aria-label="' . dol_escape_htmltag($langs->transnoentities('FirstName')) . '" autocomplete="off">';
    $out .= '<input type="email" class="flat saturne-user-quick-create__email" placeholder="' . dol_escape_htmltag($langs->transnoentities('UserQuickCreateEmailOptional')) . '" aria-label="' . dol_escape_htmltag($langs->transnoentities('Email')) . '" autocomplete="off">';
    if (isModEnabled('multicompany') && getDolGlobalInt('MULTICOMPANY_TRANSVERSE_MODE')) {
        // Without a group in the entity, the user would not be listed in the selects of this entity
        $out .= '<span class="saturne-user-quick-create__group">' . $langs->trans('Group') . ' * ';
        $out .= $form->select_dolgroups((int) ($args['defaultGroupId'] ?? 0), $panelId . '-group', 1, '', 0, '', [], (string) $conf->entity, false, 'minwidth200');
        $out .= '</span>';
    }
    $out .= '</div>';
    $out .= '<div class="saturne-user-quick-create__existing hidden"><span class="opacitymedium">' . $langs->trans('UserQuickCreateExisting') . '</span> <span class="saturne-user-quick-create__existing-list"></span></div>';
    $out .= '<div class="saturne-user-quick-create__error hidden"></div>';
    $out .= '<div class="saturne-user-quick-create__actions">';
    $out .= '<button type="button" class="button small saturne-user-quick-create__submit">' . $langs->trans('UserQuickCreateSubmit') . '</button>';
    $out .= '<button type="button" class="button button-cancel small saturne-user-quick-create__cancel">' . $langs->trans('Cancel') . '</button>';
    $out .= '</div>';
    $out .= '</div>';

    return $out;
}
