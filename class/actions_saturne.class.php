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
 * \file    class/actions_saturne.class.php
 * \ingroup saturne
 * \brief   Saturne hook overload.
 */

// Load Saturne Libraries
require_once __DIR__ . '/../lib/object.lib.php';

/**
 * Class ActionsSaturne
 */
class ActionsSaturne
{
    /**
     * @var DoliDB|null Database handler (null only when neither the hook manager nor the page has one).
     */
    public ?DoliDB $db = null;

    /**
     * @var string Error code (or message)
     */
    public string $error = '';

    /**
     * @var array Errors
     */
    public array $errors = [];

    /**
     * @var array Hook results. Propagated to $hookmanager->resArray for later reuse
     */
    public array $results = [];

    /**
     * @var string|null String displayed by executeHook() immediately after return
     */
    public ?string $resprints;

    /**
     * Constructor
     *
     * Saturne hooks the 'all' context, so this class is built in the hook contexts of every module, with the database
     * handler of their hook manager. A module that builds one without database handler must not end the page on a
     * TypeError: the handler of the page is used instead (#2124).
     *
     * @param DoliDB|null $db Database handler of the hook manager
     */
    public function __construct($db = null)
    {
        if (!$db instanceof DoliDB) {
            $db = $GLOBALS['db'] ?? null;
        }
        $this->db = $db instanceof DoliDB ? $db : null;
    }

    /**
     *  Overloading the printMainArea function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadatas (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function printMainArea(array $parameters): int
    {
        global $conf, $mysoc;

        // Do something only for the current context
        if (strpos($parameters['context'], 'saturnepublicinterface') !== false) {
            if (!empty($conf->global->SATURNE_SHOW_COMPANY_LOGO)) {
                // Define logo and logosmall
                $logosmall = $mysoc->logo_small;
                $logo      = $mysoc->logo;
                // Define urllogo
                $urllogo = '';
                if (!empty($logosmall) && is_readable($conf->mycompany->dir_output . '/logos/thumbs/' . $logosmall)) {
                    $urllogo = DOL_URL_ROOT . '/viewimage.php?modulepart=mycompany&amp;entity=' . $conf->entity . '&amp;file=' . urlencode('logos/thumbs/' . $logosmall);
                } elseif (!empty($logo) && is_readable($conf->mycompany->dir_output . '/logos/' . $logo)) {
                    $urllogo = DOL_URL_ROOT . '/viewimage.php?modulepart=mycompany&amp;entity=' . $conf->entity . '&amp;file=' . urlencode('logos/' . $logo);
                }
                // Output html code for logo
                if ($urllogo) {
                    print '<div class="center signature-logo maxwidth300">';
                    print '<img src="' . $urllogo . '" height="96px" alt="">';
                    print '</div>';
                }
            }
        }

        return 0;
    }

    /**
     * Overloading the emailElementlist function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadatas (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function emailElementlist(array $parameters): int
    {
        global $user, $langs;
        if (strpos($parameters['context'], 'emailtemplates') !== false) {
            if (isModEnabled('saturne') && $user->hasRight('saturne', 'adminpage', 'read')) {
                $pictopath = dol_buildpath('/saturne/img/saturne_color.png', 1);
                $picto     = img_picto('', $pictopath, '', 1, 0, 0, '', 'pictoModule');

                foreach (['saturne', 'saturne_document', 'saturne_signature'] as $key) {
                    $value[$key] = $picto . dol_escape_htmltag($langs->trans('Saturne'));
                }
                $this->results = $value;
            }
        }

        return 0;
    }

    /**
     * Overloading the saturneEmailTemplateSettings function : replacing the parent's function with the one below
     *
     * Declares the Saturne settings designating an email template, shown by their label in the "Used by" column of the
     * email templates overview (admin/emailtemplates.php). A module declares its own the same way, in the
     * 'emailtemplates' context: ['CONSTANT_NAME' => ['label' => 'What the setting sends', 'url' => 'Page setting it',
     * 'type' => 'Element whose templates it picks from, optional']]
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneEmailTemplateSettings(array $parameters): int
    {
        global $langs;

        $langs->loadLangs(['ticket', 'saturne@saturne']);

        // Constant => [section, recipient] language keys, as on the setup page
        $ticketSettings = [
            'SATURNE_TICKET_CREATE_MAIL_MODEL_ADMIN'      => ['TicketMailModelCreateSection', 'TicketCreateMailModelAdmin'],
            'SATURNE_TICKET_CREATE_MAIL_MODEL_CUSTOMER'   => ['TicketMailModelCreateSection', 'TicketCreateMailModelCustomer'],
            'SATURNE_TICKET_CREATE_MAIL_MODEL_ASSIGNEE'   => ['TicketMailModelCreateSection', 'TicketCreateMailModelAssignee'],
            'SATURNE_TICKET_CLOSE_MAIL_MODEL_ADMIN'       => ['TicketMailModelCloseSection', 'TicketCloseMailModelAdmin'],
            'SATURNE_TICKET_CLOSE_MAIL_MODEL_CUSTOMER'    => ['TicketMailModelCloseSection', 'TicketCloseMailModelCustomer'],
            'SATURNE_TICKET_ASSIGNED_MAIL_MODEL_ASSIGNEE' => ['TicketMailModelAssignedSection', 'TicketAssignedMailModelAssignee'],
            'SATURNE_TICKET_ASSIGNED_MAIL_MODEL_CUSTOMER' => ['TicketMailModelAssignedSection', 'TicketAssignedMailModelCustomer'],
        ];

        $this->results = [];
        foreach ($ticketSettings as $name => $labelKeys) {
            $this->results[$name] = [
                'label' => $langs->transnoentities('Ticket') . ' · ' . $langs->transnoentities($labelKeys[0]) . ' · ' . $langs->transnoentities($labelKeys[1]),
                'url'   => dol_buildpath('/saturne/admin/setup.php', 1),
                'type'  => 'ticket',
            ];
        }

        // Written on module activation, set nowhere in the interface
        $this->results['SATURNE_EMAIL_TEMPLATE_SIGNATURE']        = ['label' => $langs->transnoentities('EmailTemplatesSettingSignature'), 'url' => ''];
        $this->results['SATURNE_EMAIL_TEMPLATE_GLOBAL_SIGNATURE'] = ['label' => $langs->transnoentities('EmailTemplatesSettingGlobalSignature'), 'url' => ''];

        return 0;
    }

    /**
     * Overloading the completeTabsHead function : replacing the parent's function with the one below
     *
     * Removes the tabs leading to a feature that is off (admin/modules.php), on the pages of the modules as well as on the
     * native cards they add tabs to.
     *
     * Adds the email templates overview (admin/emailtemplates.php) to the email setup tabs, right before the core
     * "Email templates" tab. Dolibarr only completes these tabs in 'remove' mode, a module descriptor cannot add one
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function completeTabsHead(array $parameters): int
    {
        global $langs, $user;

        // The hook manager merges $this->results into the tabs: a value left by a previous hook would become a tab
        $this->results = [];

        if (($parameters['mode'] ?? '') !== 'remove' || !is_array($parameters['head'] ?? null)) {
            return 0;
        }

        // 'head' is a reference to the tabs of complete_head_from_modules()
        require_once __DIR__ . '/../lib/feature.lib.php';
        $parameters['head'] = saturne_feature_filter_head($parameters['head']);

        if (empty($user->admin)) {
            return 0;
        }

        $head = array_values($parameters['head']);
        foreach ($head as $position => $tab) {
            if (($tab[2] ?? '') === 'templates' && strpos($tab[0] ?? '', '/admin/mails_templates.php') !== false) {
                $langs->load('saturne@saturne');
                array_splice($head, $position, 0, [[dol_buildpath('/saturne/admin/emailtemplates.php', 1), $langs->trans('EmailTemplatesOverview'), 'saturneemailtemplates']]);

                $parameters['head'] = $head;
                break;
            }
        }

        return 0;
    }

    /**
     * Overloading the addHtmlHeader function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function addHtmlHeader(array $parameters): int
    {
        global $langs;

        $langs->load('saturne@saturne');

        require_once __DIR__ . '/../lib/asset.lib.php';
        require_once __DIR__ . '/../lib/quickevent.lib.php';

        $saturne_js_url = saturne_asset_full_url('/saturne/js/saturne.min.js');

        if (strpos($parameters['context'], 'usercard') !== false) {
            $resourcesRequired = [
                'css'       => saturne_asset_full_url('/saturne/css/saturne.min.css'),
                'js'        => $saturne_js_url,
                'signature' => saturne_asset_full_url('/saturne/js/includes/signature-pad.min.js')
            ];

            $out  = '<!-- Includes CSS added by module saturne -->';
            $out .= '<link rel="stylesheet" type="text/css" href="' . $resourcesRequired['css'] . '">';
            $out .= '<!-- Includes JS added by module saturne -->';
            $out .= '<script src="' . $resourcesRequired['js'] . '"></script>';
            $out .= '<script src="' . $resourcesRequired['signature'] . '"></script>';

            $this->resprints = $out;
        } elseif (strpos($parameters['context'], 'emailtemplates')) {
            $resourcesRequired = [
                'js'        => $saturne_js_url,
            ];

            $out  = '<!-- Includes JS added by module saturne -->';
            $out .= '<script src="' . $resourcesRequired['js'] . '"></script>';

            $this->resprints = $out;
        } elseif (saturne_quick_event_get_context($parameters) !== '') {
            global $user;

            require_once __DIR__ . '/../lib/ticket.lib.php';

            // The status list of the ticket badge and the quick event modal are built on the Saturne dropdown and modal
            $ticketStatus = $this->isTicketCard($parameters) && saturne_ticket_can_manage_status($user);
            // The whole stylesheet restyles the page: a card that only has the quick event gets its modal alone
            $stylesheet = $this->isTicketCard($parameters) ? '/saturne/css/saturne.min.css' : '/saturne/css/saturne-quick-event.min.css';
            if ($ticketStatus || (isModEnabled('agenda') && $user->hasRight('agenda', 'myactions', 'create'))) {
                $out  = '<!-- Includes CSS added by module saturne -->';
                $out .= '<link rel="stylesheet" type="text/css" href="' . saturne_asset_full_url($stylesheet) . '">';
                $out .= '<!-- Includes JS added by module saturne -->';
                $out .= '<script src="' . $saturne_js_url . '"></script>';

                $this->resprints = $out;
            }
        }

        $out = isset($this->resprints) ? $this->resprints : '';
        $out .= "\n" . '<!-- Config Saturne injected by addHtmlHeader -->';
        $out .= "\n" . '<script>';
        $out .= "\n" . 'window.saturne = window.saturne || {};';
        $out .= "\n" . 'window.saturne.config = window.saturne.config || {};';
        $out .= "\n" . 'window.saturne.config.enableMaxlengthCounter = ' . getDolGlobalInt('SATURNE_ENABLE_MAXLENGTH_COUNTER', 0) . ';';
        // Shown by js/modules/session.js when an AJAX request gets the login page
        $out .= "\n" . 'window.saturne.config.sessionExpired = \'' . dol_escape_js($langs->transnoentities('SessionExpiredNothingSaved')) . '\';';
        // Set before the body is parsed: a reduced left menu is drawn reduced at once (js/modules/menu.js)
        if ($this->hasLeftMenuToggle()) {
            $out .= "\n" . 'document.documentElement.classList.add(\'saturne-menu-collapsible\');';
        }
        $out .= "\n" . '</script>' . "\n";
        $this->resprints = $out;

        return 0;
    }

    /**
     * Overloading the llxHeader function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadatas (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function llxHeader(array $parameters): int
    {
        require_once __DIR__ . '/../lib/asset.lib.php';

        saturne_version_llxheader_assets($parameters);

        // Opportunity statuses renamed in the dictionary: the screens printed after the header show the new labels
        if (isModEnabled('project') && getDolGlobalString('PROJECT_USE_OPPORTUNITIES')) {
            $this->getOppStatuses();
        }

        return 0;
    }

    /**
     * Overloading the printCommonFooter function : replacing the parent's function with the one below
     *
     * @param  array     $parameters Hook metadatas (context, etc...)
     * @return int                   0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printCommonFooter(array $parameters): int
    {
        global $langs, $user, $object, $db;


        if (strpos($parameters['context'], 'usercard') !== false) {
            $id = GETPOSTINT('id');

            // The user being created has no id yet
            if ($id <= 0) {
                return 0;
            }

            require_once __DIR__ . '/saturnesignature.class.php';

            $signatory = new SaturneSignature($this->db);

            // Read in every entity : the signature belongs to the user, not to the entity he works in
            $result = $signatory->fetchUserSignatory($id);
            if ($result < 0) {
                return 0;
            }

            $hasSignature = $result > 0 && SaturneSignature::isValidSignatureData((string) $signatory->signature);

            $out = '<div class="user-signature">';
            if ($hasSignature) {
                $out .= '<div class="user-signature__preview">';
                $out .= '<img src="' . dol_escape_htmltag($signatory->signature) . '" alt="' . dol_escape_htmltag($langs->trans('ElectronicSignature')) . '">';
                $out .= '</div>';
            } else {
                $out .= '<div class="user-signature__preview user-signature__preview--empty">';
                $out .= '<i class="fas fa-signature"></i>';
                $out .= '<span>' . dol_escape_htmltag($langs->trans('UserSignatureNone')) . '</span>';
                $out .= '</div>';
            }
            $out .= '<div class="user-signature__side">';
            if ($hasSignature && !empty($signatory->signature_date)) {
                $out .= '<span class="user-signature__date opacitymedium">' . dol_escape_htmltag($langs->trans('UserSignatureDate', dol_print_date($signatory->signature_date, 'dayhour', 'tzuserrel'))) . '</span>';
            }
            // A signature is personal : only its owner can draw it, even an administrator cannot sign for him
            if ($user->id == $id) {
                $out .= '<div class="wpeo-button button-blue button-size-small modal-open user-signature__button">';
                $out .= '<input type="hidden" class="modal-options" data-modal-to-open="modal-signature-user">';
                $out .= '<i class="fas fa-pen"></i><span>' . dol_escape_htmltag($langs->trans($hasSignature ? 'UserSignatureChange' : 'Sign')) . '</span>';
                $out .= '</div>';
            }
            $out .= '</div>';
            $out .= '</div>';

            if ($user->id == $id) { ?>
                <div class="modal-signature">
                    <input type="hidden" name="token" value="<?php echo newToken(); ?>">
                    <div class="wpeo-modal modal-signature user-signature-modal" id="modal-signature-user">
                        <div class="modal-container wpeo-modal-event">
                            <div class="modal-header">
                                <h2 class="modal-title"><?php echo $langs->trans('ElectronicSignature'); ?></h2>
                                <div class="modal-close"><i class="fas fa-times"></i></div>
                            </div>
                            <div class="modal-content">
                                <canvas class="canvas-container canvas-signature"></canvas>
                            </div>
                            <div class="modal-footer">
                                <div class="signature-erase wpeo-button button-grey"><i class="fas fa-eraser"></i> <?php echo $langs->trans('Erase'); ?></div>
                                <div class="signature-validate wpeo-button button-disable"><i class="fas fa-check"></i> <?php echo $langs->trans('Validate'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
            } ?>
            <script>
                $('.user_extras_electronic_signature').html(<?php echo json_encode($out); ?>);
            </script>
            <?php
        } elseif (
            strpos($_SERVER['PHP_SELF'], '/document.php') !== false ||
                    strpos($_SERVER['PHP_SELF'], '/saturne_document.php') !== false
        ) {
            // A page stopped before loading its object (access denied, Saturne#2045) has no file to list
            if (!is_object($object) || empty($object->id)) {
                return 0;
            }

            require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmfiles.class.php';
            require_once DOL_DOCUMENT_ROOT . '/core/class/link.class.php';
            $file    = new EcmFiles($db);
            $tmpFile = new EcmFiles($db);
            $file->fetchAll('', '', 0, 0, '(t.src_object_type:=:\'' . $object->table_element . '\') AND (t.src_object_id:=:' . $object->id . ')');
            $favoritesFiles = [];
            foreach ($file->lines as $singleFile) {
                $tmpFile->id = $singleFile->id;
                $tmpFile->fetch_optionals();
                if (!empty($tmpFile->array_options['options_favorite'])) {
                    $favoritesFiles[] = (int) $tmpFile->id;
                }
            }

            $link = new Link($db);
            $links = [];
            $link->fetchAll($links, $object->element, $object->id);

            $favoritesLinks = [];
            foreach ($links as $singleLink) {
                $singleLink->fetch_optionals();
                if (!empty($singleLink->array_options['options_favorite'])) {
                    $favoritesLinks[] = $singleLink->id;
                }
            }

            print "
                <script>
                        var favoritesFiles = " . json_encode($favoritesFiles) . ";
                        var favoritesLinks = " . json_encode($favoritesLinks) . ";

                        $(document).ready(function() {
                            $('.liste_titre').closest('table').each(function() {
                                var isFile = $(this).attr('id') == 'tablelines';
                                $(this).find('tr.oddeven').each(function() {

                                    var fileId = -1;
                                    if ($(this).attr('id') != undefined) {
                                        fileId = parseInt($(this).attr('id').substring(4)); // Remove 'row-' prefix to get the ID
                                    } else {
                                        var href = $(this).find('.right').last().find('a').first().attr('href');
                                        if (href) {
                                            fileId = parseInt(new URLSearchParams(href).get('linkid'));
                                        }
                                    }

                                    var isFavorite = false;
                                    var starColor = '#6c757d'; // Default gray color

                                    if (fileId !== -1) {
                                        if (isFile && favoritesFiles.includes(fileId)) {
                                            isFavorite = true;
                                            starColor = '#ffc107'; // Yellow for favorites
                                        } else if (!isFile && favoritesLinks.includes(fileId)) {
                                            isFavorite = true;
                                            starColor = '#ffc107'; // Yellow for favorites
                                        }
                                    }

                                    var title = isFavorite ? '" . $langs->trans("RemoveFromFavorites") . "' : '" . $langs->trans("AddToFavorites") . "';
                                    $(this).find('.right').last().prepend('<span class=\"file-favorite file-action\" title=\"' + title + '\" data-favorite=\"' + isFavorite + '\" style=\"color: ' + starColor + '; cursor: pointer; margin-right: 5px;\"><i class=\"fas fa-star\"></i></span>');
                                });
                            });

                            // Handle star click to toggle favorite
                            $(document).on('click', '.file-favorite', function() {
                                var star = $(this);

                                var isFile = $(this).closest('table').attr('id') == 'tablelines';
                                var fileId = -1;
                                var isFavorite = $(this).data('favorite') ? 1 : 0;
                                if ($(this).closest('tr').attr('id') != undefined) {
                                    fileId = $(this).closest('tr').attr('id').substring(4); // Remove 'row-' prefix to get the ID
                                } else {
                                    fileId = new URLSearchParams($(this).parent().find('a').first().attr('href')).get('linkid');
                                }
                                let params = new URLSearchParams(window.location.search);
                                params.append('isFavorite', isFavorite ? 0 : 1);
                                params.append('isFile', isFile ? 1 : 0);
                                params.append('fileId', fileId);
                                params.append('action', 'toggle_favorite');
                                params.set('token', '" . newToken() . "');

                                $.ajax({
                                    url: '" . dol_buildpath('/saturne/core/ajax/favorite.php', 1) . "?' + params.toString(),
                                    method: 'POST',
                                    contentType: 'application/json charset=utf-8',
                                    success: function(response) {
                                        var data = JSON.parse(response);
                                        if (data.error) {
                                            $.jnotify(data.message, 'error');
                                        } else {
                                            $.jnotify(data.message, 'success');
                                            if (isFavorite) {
                                                star.css('color', '#6c757d');
                                                star.data('favorite', false);
                                                star.attr('title', '" . $langs->trans("AddToFavorites") . "');
                                            } else {
                                                star.css('color', '#ffc107');
                                                star.data('favorite', true);
                                                star.attr('title', '" . $langs->trans("RemoveFromFavorites") . "');
                                            }
                                        }
                                    }
                                });
                            });

                        });
                </script>
            ";
        } elseif (strpos($parameters['context'], 'emailtemplates')) {
            ?>
            <script>
                window.saturne.emailTemplate.updateSub.call($('#type_template'))
                $('#type_template').on('change', window.saturne.emailTemplate.updateSub)
            </script>

            <?php
        } elseif (($quickEventCard = $this->getQuickEventCard($parameters, $object)) !== null) {
            global $action, $form;

            if (!saturne_quick_event_can_add($user, $object) || in_array($action, ['create', 'edit'], true)) {
                return 0;
            }

            if (!is_object($form)) {
                require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
                $form = new Form($this->db);
            }

            $langs->load('saturne@saturne');

            $quickEventTypes = saturne_quick_event_get_types($langs);

            require __DIR__ . '/../core/tpl/agenda/quick_event_modal.tpl.php';
        }

        return 0;
    }

    /**
     * Overloading the moreHtmlStatus function : replacing the parent's function with the one below
     *
     * Turns the status badge of the ticket card banner into the list of the statuses the ticket can switch to
     *
     * @param  array  $parameters Hook metadata (context, etc...)
     * @param  object $object     The object shown in the banner
     * @return int                0 < on error, 0 on success, 1 to replace standard code
     */
    public function moreHtmlStatus(array $parameters, $object): int
    {
        global $action, $langs, $user;

        if (!$this->isTicketCard($parameters) || !$object instanceof Ticket || empty($object->id) || in_array($action, ['create', 'edit'], true)) {
            return 0;
        }

        require_once __DIR__ . '/../lib/ticket.lib.php';

        if (!saturne_ticket_can_manage_status($user)) {
            return 0;
        }

        $statusChoices = saturne_ticket_get_status_choices($object, $langs);
        if (empty($statusChoices)) {
            return 0;
        }

        $langs->load('saturne@saturne');

        $statusHtml = (string) ($parameters['morehtmlstatus'] ?? '');

        ob_start();
        require __DIR__ . '/../core/tpl/ticket/ticket_status_dropdown.tpl.php';
        $this->resprints = ob_get_clean();

        return 1;
    }

    /**
     * Overloading the addMoreActionsButtons function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object      $object     The object to process
     * @param  string|null $action     Current action (if set). Generally create or edit or null
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     */
    public function addMoreActionsButtons(array $parameters, $object, ?string $action): int
    {
        global $langs, $user;

        if ($this->getQuickEventCard($parameters, $object) !== null && saturne_quick_event_can_add($user, $object)) {
            $langs->load('saturne@saturne');

            // The card does not print what the hooks return here
            require __DIR__ . '/../core/tpl/agenda/quick_event_button.tpl.php';
        }

        return 0;
    }

    /**
     * Overloading the doActions function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object      $object     The object to process
     * @param  string|null $action     Current action (if set). Generally create or edit or null
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function doActions(array $parameters, $object, ?string $action): int
    {
        global $user;

        if ($this->isTicketCard($parameters) && $object instanceof Ticket) {
            require_once __DIR__ . '/../lib/ticket.lib.php';

            // Posted by js/modules/ticket.js, which updates the card in place from the JSON answer
            if ($action === SATURNE_TICKET_STATUS_ACTION) {
                $this->setTicketStatus($object);
            }
        }

        if ($this->getQuickEventCard($parameters, $object) !== null) {
            // Posted by js/modules/quickEvent.js, which reads the events of the card again from the JSON answer
            if ($action === SATURNE_QUICK_EVENT_ACTION) {
                $this->addQuickEvent($object);
            }
        }

        if (strpos($parameters['context'], 'usercard') !== false) {
            global $langs;

            // The extrafield labels and the widget printed in the footer live in the signature domain
            $langs->load('signature@saturne');
        }

        if (strpos($parameters['context'], 'usercard') !== false && $action == 'add_signature') {
            global $langs;

            $id = GETPOSTINT('id');

            require_once __DIR__ . '/saturnesignature.class.php';

            $signatory = new SaturneSignature($this->db);
            $data      = json_decode(file_get_contents('php://input'), true);
            $signature = (is_array($data) && is_string($data['signature'] ?? null)) ? $data['signature'] : '';

            // Without this check, any user could overwrite the signature of another one by changing the id
            if ($id <= 0 || $user->id != $id) {
                setEventMessages($langs->trans('ErrorUserSignatureNotOwner'), [], 'errors');
                http_response_code(403);
                exit;
            }
            if (!SaturneSignature::isValidSignatureData($signature)) {
                setEventMessages($langs->trans('ErrorUserSignatureInvalid'), [], 'errors');
                http_response_code(400);
                exit;
            }

            if ($signatory->saveUserSignature($user, $id, $signature) > 0) {
                setEventMessages($langs->trans('UserSignatureSaved'), []);
                exit;
            }

            setEventMessages($signatory->error ?: $langs->trans('Error'), $signatory->errors, 'errors');
            http_response_code(500);
            exit;
        } elseif (strpos($parameters['context'], 'categorycard') !== false) {
            global $langs;

            $elementId = GETPOST('element_id');
            $type      = GETPOST('type');

            // Temporary exclude DoliMeet and native Dolibarr objects
            if ($type == 'meeting' || $type == 'audit' || $type == 'trainingsession' || !empty(saturne_get_objects_metadata($type))) {
                return 0;
            }

            $objects = saturne_fetch_all_object_type($type);
            if (is_array($objects) && !empty($objects)) {
                $newObject = $objects[$elementId];
                if (GETPOST('action') == 'addintocategory') {
                    $result = $object->add_type($newObject, $type);
                    if ($result >= 0) {
                        setEventMessages($langs->trans("WasAddedSuccessfully", $newObject->ref), array());
                    } else {
                        if ($object->error == 'DB_ERROR_RECORD_ALREADY_EXISTS') {
                            setEventMessages($langs->trans("ObjectAlreadyLinkedToCategory"), array(), 'warnings');
                        } else {
                            setEventMessages($object->error, $object->errors, 'errors');
                        }
                    }
                } elseif (GETPOST('action') == 'delintocategory') {
                    $result = $object->del_type($newObject, $type);
                    if ($result < 0) {
                        dol_print_error(null, $object->error);
                    }
                }
            }
        } elseif (strpos($parameters['context'], 'emailtemplates') && $action == 'updateSub') {
            $templateType = GETPOST('type_template');
            if (str_ends_with($templateType, '_send')) {
                $templateType = substr($templateType, 0, -5);
            }

            $objectMeta = saturne_get_objects_metadata();
            $tmpObj = null;

            foreach ($objectMeta as $key => $value) {
                if (str_contains($key, $templateType) || $value['table_element'] == $templateType) {
                    $tmpObj = $value['object'];
                    break;
                }
            }

            $extrafields = [];
            if (!empty($tmpObj)) {
                $tmpObj->fetch_optionals();
                $extrafields = array_keys($tmpObj->array_options);
                $extrafields = array_map(fn($s) => '__EXTRAFIELD_' . dol_strtoupper(preg_replace('/^options_/', '', $s)) . '__', $extrafields);
            }

            print_r(json_encode($extrafields));
            exit;
        }

        return 0;
    }

    /**
     * Overloading the getElementProperties function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function getElementProperties(array $parameters): int
    {
        if (isModEnabled('stock') && $parameters['elementType'] == 'stockmouvement') {
            $parameters['elementProperties'] = [
                'module'        => 'stock',
                'element'       => 'stock',
                'table_element' => 'stock_mouvement',
                'subelement'    => 'mouvement',
                'classpath'     => 'product/stock/class',
                'classfile'     => 'mouvementstock',
                'classname'     => 'MouvementStock'
            ];

            $this->results = $parameters['elementProperties'];
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the replaceThirdparty function : called by Societe::mergeCompany() once the core objects are moved,
     * before the absorbed thirdparty is deleted. Moves the objects of Saturne and of the modules built on it to the kept
     * thirdparty, from the thirdparty card as from the API (Saturne hooks the "all" context).
     *
     * @param  array       $parameters Hook metadatas, soc_origin is the absorbed thirdparty and soc_dest the kept one
     * @param  object|null $object     Kept thirdparty
     * @param  string|null $action     Current action, null when the merge comes from the API
     * @return int                     0 < on error, 0 on success
     */
    public function replaceThirdparty(array $parameters, $object, ?string $action): int
    {
        require_once __DIR__ . '/../lib/thirdparty.lib.php';

        $this->errors = [];

        $result = saturne_replace_thirdparty($this->db, (int) ($parameters['soc_origin'] ?? 0), (int) ($parameters['soc_dest'] ?? 0), $this->errors);
        if ($result < 0) {
            $this->error = implode(', ', $this->errors);
            return -1;
        }

        return 0;
    }

    /**
     * Labels of the opportunity statuses as Dolibarr installs them, by code (WIN was renamed WON by an upgrade)
     */
    private const OPP_STATUS_STOCK_LABELS = [
        'PROSP'   => ['Prospection'],
        'QUAL'    => ['Qualification'],
        'PROPO'   => ['Proposal'],
        'NEGO'    => ['Negotiation'],
        'PENDING' => ['Pending'],
        'WON'     => ['Won', 'Win'],
        'LOST'    => ['Lost'],
    ];

    /**
     * Opportunity statuses of the dictionary, read once per request, in the order of their position
     *
     * The list of projects reads them for its fields, then for every row of the fk_opp_status column: the dictionary
     * does not depend on the row. Inactive statuses are kept, a project may still carry one. Private on purpose, so
     * that the hook manager never takes it for a hook.
     *
     * @return CLeadStatus[] Statuses, empty when the dictionary cannot be read
     */
    private function getOppStatuses(): array
    {
        static $oppStatuses = null;

        if ($oppStatuses === null) {
            require_once DOL_DOCUMENT_ROOT . '/core/class/cleadstatus.class.php';
            $leadStatus = new CLeadStatus($this->db);
            // Without a sort field, fetchAll() returns the statuses in the order they were created
            $leadStatus->fetchAll('ASC', 't.position,t.rowid');
            $oppStatuses = is_array($leadStatus->records) ? $leadStatus->records : [];
            $this->applyOppStatusLabels($oppStatuses);
        }

        return $oppStatuses;
    }

    /**
     * Make the labels typed in the dictionary win over the translations of Dolibarr
     *
     * Dolibarr prints the translation of "OppStatus<code>" whenever it exists (list and card of projects, boxes,
     * statistics...), so a status renamed in the dictionary, QUAL to "Qualification à MT ou LT" for instance, keeps
     * showing "Qualification". The key takes the label of the dictionary, unless the label is still the one Dolibarr
     * installs: the language files translate that one. A language file loaded later keeps it, a key already known is
     * never replaced. Private on purpose, so that the hook manager never takes it for a hook.
     *
     * @param  CLeadStatus[] $oppStatuses Statuses of the dictionary
     * @return void
     */
    private function applyOppStatusLabels(array $oppStatuses): void
    {
        global $langs;

        if (!is_object($langs)) {
            return;
        }

        foreach ($oppStatuses as $oppStatus) {
            $code  = (string) $oppStatus->code;
            $label = trim((string) $oppStatus->label);
            if ($code === '' || $label === '' || in_array($label, self::OPP_STATUS_STOCK_LABELS[$code] ?? [], true)) {
                continue;
            }
            // trans() runs the translation through sprintf(), a percent sign of the label must stay one
            $langs->tab_translate['OppStatus' . $code] = str_replace('%', '%%', $label);
        }
    }

    /**
     * Label of an opportunity status, as Dolibarr prints it
     *
     * @param  CLeadStatus $oppStatus Status of the dictionary
     * @return string                 Label, not escaped
     */
    private function getOppStatusLabel(CLeadStatus $oppStatus): string
    {
        global $langs;

        $transKey   = 'OppStatus' . $oppStatus->code;
        $transLabel = $langs->transnoentitiesnoconv($transKey);

        return $transLabel !== $transKey ? $transLabel : (string) $oppStatus->label;
    }

    /**
     * Tell whether the hook runs on the ticket card (ticket/card.php). Private on purpose, so that the hook manager
     * never takes it for a hook.
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return bool              True on the ticket card
     */
    private function isTicketCard(array $parameters): bool
    {
        return in_array('ticketcard', explode(':', (string) ($parameters['context'] ?? '')), true);
    }

    /**
     * Tell whether the left menu of the page carries the button that reduces it (entry added by modSaturne to the
     * menu of each module). Known before the page is drawn: main.inc.php loaded the entries of the user, and the left
     * menu shows those of $_SESSION['mainmenu'] (print_left_eldy_menu). Private on purpose, so that the hook manager
     * never takes it for a hook.
     *
     * @return bool True if the left menu has the button
     */
    private function hasLeftMenuToggle(): bool
    {
        global $menumanager;

        if (!is_object($menumanager) || empty($menumanager->tabMenu) || !is_array($menumanager->tabMenu)) {
            return false;
        }

        $mainMenu = $_SESSION['mainmenu'] ?? '';
        foreach ($menumanager->tabMenu as $menuEntry) {
            if (($menuEntry['fk_mainmenu'] ?? '') === $mainMenu && !empty($menuEntry['enabled']) && !empty($menuEntry['perms']) && strpos((string) ($menuEntry['prefix'] ?? ''), 'saturne-toggle-menu') !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Return the quick event card the hook runs on (lib/quickevent.lib.php). Private, so that the hook manager never
     * takes it for a hook.
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object|null $object     Object given to the hook
     * @return array{class: string, zones: string[]}|null Card, null on another page or another object
     */
    private function getQuickEventCard(array $parameters, $object): ?array
    {
        require_once __DIR__ . '/../lib/quickevent.lib.php';

        return saturne_quick_event_get_card($parameters, $object);
    }

    /**
     * Date typed in the quick event modal of a card, in the timezone of the user
     *
     * @return int Timestamp, 0 when the date is missing or invalid
     */
    private function getQuickEventDate(): int
    {
        return (int) dol_mktime(GETPOSTINT('quickeventdatehour'), GETPOSTINT('quickeventdatemin'), 0, GETPOSTINT('quickeventdatemonth'), GETPOSTINT('quickeventdateday'), GETPOSTINT('quickeventdateyear'), 'tzuserrel');
    }

    /**
     * Apply the status picked in the list of the badge of the ticket card, then answer in JSON
     *
     * @param  Ticket $ticket Ticket shown on the card
     * @return void
     */
    private function setTicketStatus(Ticket $ticket): void
    {
        global $langs, $user;

        $langs->load('saturne@saturne');

        if (!saturne_ticket_can_manage_status($user)) {
            $this->sendJson(['error' => true, 'messages' => [$langs->trans('NotEnoughPermissions')]], 403);
        }

        $status = GETPOSTINT('new_status');
        $errors = [];
        if (saturne_ticket_set_status($ticket, $user, $langs, $status, $errors) < 0) {
            $this->sendJson(['error' => true, 'messages' => $errors], 400);
        }

        // trans() escapes its parameters: the label goes in raw, or its accents show as entities
        $statusLabel = $langs->transnoentitiesnoconv((string) ($ticket->labelStatusShort[$status] ?? ''));
        $this->sendJson(['error' => false, 'message' => $langs->trans('TicketStatusChanged', $statusLabel)]);
    }

    /**
     * Create the event posted by the quick event modal of a card, then answer in JSON
     *
     * @param  object $object Object shown on the card
     * @return void
     */
    private function addQuickEvent($object): void
    {
        global $langs, $user;

        $langs->load('saturne@saturne');

        if (!saturne_quick_event_can_add($user, $object)) {
            $this->sendJson(['error' => true, 'messages' => [$langs->trans('NotEnoughPermissions')]], 403);
        }

        $errors = [];
        $result = saturne_quick_event_add($object, $user, $langs, GETPOST('quickeventtype', 'aZ09'), $this->getQuickEventDate(), GETPOST('quickeventlabel', 'alphanohtml'), GETPOST('quickeventdescription', 'restricthtml'), $errors);
        if ($result < 0) {
            $this->sendJson(['error' => true, 'messages' => $errors], 400);
        }

        $this->sendJson(['error' => false, 'message' => $langs->trans('QuickEventCreated')]);
    }

    /**
     * Answer an action of a card in JSON and stop there, before the core actions and the page
     *
     * @param  array<string, mixed> $response Answer: error, then message on success or messages on error
     * @param  int                  $httpCode HTTP status code
     * @return void
     */
    private function sendJson(array $response, int $httpCode = 200): void
    {
        top_httphead('application/json');
        http_response_code($httpCode);
        echo json_encode($response);
        exit;
    }

    /**
     * Add or modify fields definition for the list
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @param  object &$object    The object to process
     * @param  string &$action    Current action
     * @param  HookManager $hookmanager
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneListAddCustomFields(array $parameters, &$object, &$action, $hookmanager): int
    {
        global $db, $langs;

        if (isset($object->element) && $object->element === 'project') {
            // Hide the custom "Opportunité" extrafield
            if (isset($object->fields['opportunity_details'])) {
                $object->fields['opportunity_details']['visible'] = 0;
            }

            // Unhide standard opportunity fields if they are present
            if (isset($object->fields['fk_opp_status'])) {
                $object->fields['fk_opp_status']['visible'] = 1;
                $object->fields['fk_opp_status']['searchall'] = 1;
                $object->fields['fk_opp_status']['csslist'] = 'center';

                // Add arrayofkeyval to fk_opp_status so it natively renders as an inline select in Saturne

                $arrayofkeyval = [];
                $langs->load('projects');

                $arrayofkeyval[''] = '';

                // Active statuses only, as the select of Dolibarr
                foreach ($this->getOppStatuses() as $line) {
                    if (!empty($line->active)) {
                        $arrayofkeyval[$line->id] = $this->getOppStatusLabel($line);
                    }
                }
                $object->fields['fk_opp_status']['arrayofkeyval'] = $arrayofkeyval;
            }
            if (isset($object->fields['opp_percent'])) {
                $object->fields['opp_percent']['visible'] = 1;
                $object->fields['opp_percent']['searchall'] = 1;
                $object->fields['opp_percent']['csslist'] = 'center';
            }
            if (isset($object->fields['opp_amount'])) {
                $object->fields['opp_amount']['visible'] = 1;
                $object->fields['opp_amount']['searchall'] = 1;
                $object->fields['opp_amount']['csslist'] = 'center';
            }
        }
        return 0;
    }

    /**
     * Custom print for field value in list
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @param  object &$object    The object to process
     * @param  string &$action    Current action
     * @param  HookManager $hookmanager
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturnePrintFieldListLoopObject(array $parameters, &$object, &$action, $hookmanager): int
    {
        global $langs, $conf, $db;

        if (isset($object->element) && $object->element === 'project') {
            $key = $parameters['key'];
            $val = $parameters['val'];

            if ($key === 'fk_opp_status' || $key === 'p.fk_opp_status' || $key === 'project.fk_opp_status') {
                $ceElement = $object->element;
                $ceTable   = $object->table_element;


                $html = '';
                static $saturneOppJsAdded = false;
                if (!$saturneOppJsAdded) {
                    $saturneOppJsAdded = true;
                    $mapping = [];
                    foreach ($this->getOppStatuses() as $line) {
                        $mapping[$line->id] = (float) $line->percent;
                    }
                    $html .= '<script>
                    window.saturneOppStatusMapping = ' . json_encode($mapping) . ';
                    $(document).off("change.oppSync").on("change.oppSync", ".saturne-inline-select[data-field=\'fk_opp_status\']", function() {
                        var statusId = $(this).val();
                        if (window.saturneOppStatusMapping[statusId] !== undefined) {
                            var newPct = window.saturneOppStatusMapping[statusId];
                            var $tr = $(this).closest("tr");
                            var $pctField = $tr.find(".contenteditable[data-field=\'opp_percent\']");
                            if ($pctField.length) {
                                $pctField.text(newPct).data("changed", true).trigger("blur");
                                
                                var $badge = $pctField.closest(".saturne-inline-percent");
                                if (newPct >= 50) {
                                    $badge.removeClass("badge-status3").addClass("badge-status4");
                                } else {
                                    $badge.removeClass("badge-status4").addClass("badge-status3");
                                }
                            }
                        }
                    });
                    </script>';
                }

                // Render the inline select for the row with ONLY the real statuses
                $html .= '<select class="saturne-inline-select" data-field="fk_opp_status" data-element="' . $ceElement . '" data-id="' . $object->id . '">';
                $html .= '<option value="">&nbsp;</option>';
                foreach ($this->getOppStatuses() as $line) {
                    $isCurrent = ($object->fk_opp_status == $line->id);
                    // An inactive status is offered only to the project that still carries it
                    if (empty($line->active) && !$isCurrent) {
                        continue;
                    }
                    $selected = $isCurrent ? ' selected' : '';
                    $html .= '<option value="' . $line->id . '"' . $selected . '>' . dol_escape_htmltag($this->getOppStatusLabel($line)) . '</option>';
                }
                $html .= '</select>';

                $this->results[$key] = $html;
                return 1;
            } elseif ($key === 'opp_percent' || $key === 'p.opp_percent' || $key === 'project.opp_percent') {
                $ceElement = $object->element;
                $ceTable   = $object->table_element;
                $ceLabel   = dol_escape_htmltag($langs->transnoentities(!empty($val['label']) ? $val['label'] : 'Percentage'));

                $percent = (float) $object->opp_percent;
                if ($percent > 100) {
                    $percent = 100;
                }

                if ($percent >= 50) {
                    $badgeClass = 'badge-status4'; // Green
                } else {
                    $badgeClass = 'badge-status3'; // Orange
                }

                // Colored badge container for inline editing
                $html = '<div class="saturne-inline-percent badge ' . $badgeClass . '" style="display: inline-flex; align-items: center; justify-content: center; padding: 3px 6px;">';
                $html .= '<div class="contenteditable" contenteditable="true" role="textbox" aria-label="' . $ceLabel . '" data-field="opp_percent" data-id="' . $object->id . '" data-element="' . $ceElement . '" data-table="' . $ceTable . '" data-type="number" data-success="' . dol_escape_htmltag($langs->transnoentities('InlineEditSaved')) . '" data-error="' . dol_escape_htmltag($langs->transnoentities('InlineEditMaxPercent')) . '" data-validate-pattern="^(100([.,]0+)?|\d{1,2}([.,]\d+)?)$" ondblclick="event.stopPropagation();" onblur="var v=parseFloat(this.innerText.replace(\',\',\'.\')); if(v>100) this.innerText=\'100\';">';
                $html .= price($percent, 0, '', 0, -1, -1, '');
                $html .= '</div><span class="saturne-inline-percent-suffix" style="margin-left: 2px;">%</span>';
                $html .= '</div>';

                $this->results[$key] = $html;
                return 1;
            } elseif ($key === 'opp_amount' || $key === 'p.opp_amount' || $key === 'project.opp_amount') {
                $ceElement = $object->element;
                $ceTable   = $object->table_element;
                $ceLabel   = dol_escape_htmltag($langs->transnoentities(!empty($val['label']) ? $val['label'] : 'Amount'));

                $currencySymbol = $langs->getCurrencySymbol($conf->currency);

                $html = '<div class="saturne-inline-amount" style="display: flex; align-items: center; justify-content: center; gap: 4px;">';
                $html .= '<div class="contenteditable" contenteditable="true" role="textbox" aria-label="' . $ceLabel . '" data-field="opp_amount" data-id="' . $object->id . '" data-element="' . $ceElement . '" data-table="' . $ceTable . '" data-type="number" data-success="' . dol_escape_htmltag($langs->transnoentities('InlineEditSaved')) . '" data-error="' . dol_escape_htmltag($langs->transnoentities('InlineEditInvalidFormat')) . '" ondblclick="event.stopPropagation();">';
                $html .= price($object->opp_amount, 0, '', 0, -1, -1, '');
                $html .= '</div>';
                $html .= '<span class="saturne-inline-amount-suffix">' . $currencySymbol . '</span>';
                $html .= '</div>';

                $this->results[$key] = $html;
                return 1;
            }
        }
        return 0;
    }

    /**
     * Custom print for field search input in list
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @param  object &$object    The object to process
     * @param  string &$action    Current action
     * @param  HookManager $hookmanager
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturnePrintFieldListSearch(array $parameters, &$object, &$action, $hookmanager): int
    {
        if (isset($object->element) && $object->element === 'project') {
            $key = $parameters['key'];
            $search = $parameters['search'];

            if ($key === 'opp_percent' || $key === 'p.opp_percent' || $key === 'project.opp_percent') {
                $searchVal = GETPOST('search_opp_percent', 'alpha');
                if (empty($searchVal) && isset($search['opp_percent'])) {
                    $searchVal = $search['opp_percent'];
                }
                $this->results[$key] = '<input type="text" class="flat maxwidth50" name="search_opp_percent" value="' . dol_escape_htmltag($searchVal) . '">';
                return 1;
            } elseif ($key === 'opp_amount' || $key === 'p.opp_amount' || $key === 'project.opp_amount') {
                $searchVal = GETPOST('search_opp_amount', 'alpha');
                if (empty($searchVal) && isset($search['opp_amount'])) {
                    $searchVal = $search['opp_amount'];
                }
                $this->results[$key] = '<input type="text" class="flat maxwidth50" name="search_opp_amount" value="' . dol_escape_htmltag($searchVal) . '">';
                return 1;
            }
        }

        return 0;
    }
}
