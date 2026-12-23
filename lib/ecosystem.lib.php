<?php

/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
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
 * \file    lib/ecosystem.lib.php
 * \ingroup saturne
 * \brief   Modules published by Evarisk and Eoxia, shown by admin/information.php with their state on this installation.
 *
 * Only the modules with a published release that runs on the supported versions of Dolibarr are listed. No version is
 * written here: it is read in the module installed, and the release to download is the last one of the repository.
 */

/**
 * Editors of the ecosystem, with their modules in the order of their page
 *
 * The logo of an editor is an image in the img directory of Saturne, and leads to its website.
 *
 * Keys of a module:
 * - name:        name shown
 * - descriptors: class of the descriptor by directory of the module. Several when the module changed name: an
 *                installation not upgraded yet still has the former one
 * - repository:  repository on GitHub
 * - logo:        image, in the img directory of Saturne
 * - icon:        classes of a Font Awesome icon, for a module without a logo
 * - wiki:        page of the Dolibarr wiki, for a module that has one
 *
 * The purpose of a module is the translation SaturneEcosystem<Name of the descriptor without mod>.
 *
 * @return array<string, array{name: string, logo: string, website: string, email: string, github: string, modules: array<string, array{name: string, descriptors: array<string, string>, repository: string, logo?: string, icon?: string, wiki?: string}>}>
 */
function saturne_ecosystem_editors(): array
{
    return [
        'evarisk' => [
            'name'    => 'Evarisk',
            'logo'    => 'ecosystem/evarisk.png',
            'website' => 'https://evarisk.com',
            'email'   => 'technique@evarisk.com',
            'github'  => 'https://github.com/Evarisk',
            'modules' => [
                'digiriskdolibarr' => [
                    'name'        => 'Digirisk',
                    'descriptors' => ['digiriskdolibarr' => 'modDigiriskDolibarr'],
                    'repository'  => 'Evarisk/Digirisk',
                    'logo'        => 'ecosystem/digiriskdolibarr.png',
                    'wiki'        => 'Module_DigiriskDolibarr',
                ],
                'digiquali' => [
                    'name'        => 'DigiQuali',
                    'descriptors' => ['digiquali' => 'modDigiQuali'],
                    'repository'  => 'Evarisk/digiquali',
                    'logo'        => 'ecosystem/digiquali.png',
                    'wiki'        => 'Module_DigiQuali',
                ],
                'doliopi' => [
                    'name'        => 'Doliopi',
                    'descriptors' => ['doliopi' => 'modDoliopi', 'dolimeet' => 'modDoliMeet'],
                    'repository'  => 'Evarisk/doliopi',
                    'logo'        => 'ecosystem/doliopi.png',
                    'wiki'        => 'Module_DoliMeet',
                ],
                'dolisirh' => [
                    'name'        => 'DoliSIRH',
                    'descriptors' => ['dolisirh' => 'modDoliSIRH'],
                    'repository'  => 'Evarisk/DoliSIRH',
                    'logo'        => 'ecosystem/dolisirh.png',
                    'wiki'        => 'Module_DoliSIRH',
                ],
                'dolicar' => [
                    'name'        => 'DoliCar',
                    'descriptors' => ['dolicar' => 'modDoliCar'],
                    'repository'  => 'Evarisk/dolicar',
                    'logo'        => 'ecosystem/dolicar.png',
                    'wiki'        => 'Module_DoliCar',
                ],
                'gmao' => [
                    'name'        => 'GMAO',
                    'descriptors' => ['gmao' => 'modGMAO'],
                    'repository'  => 'Evarisk/gmao',
                    'logo'        => 'ecosystem/gmao.png',
                    'wiki'        => 'Module_GMAO',
                ],
                'digiboard' => [
                    'name'        => 'DigiBoard',
                    'descriptors' => ['digiboard' => 'modDigiBoard'],
                    'repository'  => 'Evarisk/digiboard',
                    'logo'        => 'ecosystem/digiboard.png',
                    'wiki'        => 'Module_DigiBoard',
                ],
                'dolisecu' => [
                    'name'        => 'DoliSecu',
                    'descriptors' => ['dolisecu' => 'modDoliSecu'],
                    'repository'  => 'Evarisk/DoliSecu',
                    'logo'        => 'ecosystem/dolisecu.png',
                    'wiki'        => 'Module_DoliSecu',
                ],
                'saturne' => [
                    'name'        => 'Saturne',
                    'descriptors' => ['saturne' => 'modSaturne'],
                    'repository'  => 'Evarisk/Saturne',
                    'logo'        => 'saturne_color.png',
                    'wiki'        => 'Module_Saturne',
                ],
            ],
        ],
        'eoxia' => [
            'name'    => 'Eoxia',
            'logo'    => 'ecosystem/eoxia.svg',
            'website' => 'https://www.eoxia.com',
            'email'   => 'technique@eoxia.com',
            'github'  => 'https://github.com/Eoxia',
            'modules' => [
                'reedcrm' => [
                    'name'        => 'ReedCRM',
                    'descriptors' => ['reedcrm' => 'modReedCRM'],
                    'repository'  => 'Eoxia/reedcrm',
                    'logo'        => 'ecosystem/reedcrm.png',
                    'wiki'        => 'Module_ReedCRM',
                ],
                'doliletter' => [
                    'name'        => 'DoliLetter',
                    'descriptors' => ['doliletter' => 'modDoliLetter'],
                    'repository'  => 'Eoxia/doliletter',
                    'logo'        => 'ecosystem/doliletter.png',
                    'wiki'        => 'Module_DoliLetter',
                ],
                'easyurl' => [
                    'name'        => 'EasyURL',
                    'descriptors' => ['easyurl' => 'modEasyURL'],
                    'repository'  => 'Eoxia/EasyURL',
                    'logo'        => 'ecosystem/easyurl.png',
                    'wiki'        => 'Module_EasyURL',
                ],
                'fraispro' => [
                    'name'        => 'Frais pro',
                    'descriptors' => ['fraispro' => 'modFraispro'],
                    'repository'  => 'Eoxia/fraispro',
                    'logo'        => 'ecosystem/fraispro.png',
                ],
                'ezcompta' => [
                    'name'        => 'EzCompta',
                    'descriptors' => ['ezcompta' => 'modEzCompta'],
                    'repository'  => 'Eoxia/ezcompta',
                    'icon'        => 'fas fa-book',
                ],
                'priseo' => [
                    'name'        => 'Priseo',
                    'descriptors' => ['priseo' => 'modPriseo'],
                    'repository'  => 'Eoxia/priseo',
                    'logo'        => 'ecosystem/priseo.png',
                    'wiki'        => 'Module_Priseo',
                ],
                'doliwpshop' => [
                    'name'        => 'DoliWPshop',
                    'descriptors' => ['doliwpshop' => 'modDoliWPshop'],
                    'repository'  => 'Eoxia/doliwpshop',
                    'logo'        => 'ecosystem/doliwpshop.png',
                    'wiki'        => 'Module_DoliWPshop',
                ],
            ],
        ],
    ];
}

/**
 * Address of a setup page as a descriptor gives it in config_page_url
 *
 * @param  mixed  $configPageUrl Value of the descriptor: 'setup.php@module', or a list of them
 * @param  string $directory     Directory of the module, for a page given without it
 * @return string                Path under the root of the modules, empty for a module without a setup page
 */
function saturne_ecosystem_setup_path($configPageUrl, string $directory): string
{
    $page = is_array($configPageUrl) ? reset($configPageUrl) : $configPageUrl;
    if (!is_string($page) || $page === '') {
        return '';
    }

    $parts = explode('@', $page, 2);

    return '/' . ($parts[1] ?? $directory) . '/admin/' . $parts[0];
}

/**
 * State of a module on this installation, for the current entity
 *
 * @param  DoliDB                                    $db     Database handler
 * @param  array{descriptors: array<string, string>} $module Module of saturne_ecosystem_editors()
 * @return array{installed: bool, enabled: bool, version: string, setupUrl: string, className: string}
 */
function saturne_ecosystem_module_state(DoliDB $db, array $module): array
{
    $state = ['installed' => false, 'enabled' => false, 'version' => '', 'setupUrl' => '', 'className' => ''];

    foreach ($module['descriptors'] as $directory => $className) {
        $descriptor = dol_buildpath('/' . $directory . '/core/modules/' . $className . '.class.php');
        if (!is_readable($descriptor)) {
            continue;
        }

        $enabled = isModEnabled($directory);
        if ($state['installed'] && !$enabled) {
            continue;
        }

        $state = ['installed' => true, 'enabled' => $enabled, 'version' => '', 'setupUrl' => '', 'className' => $className];

        // A module broken or half copied must not take this page down: its card shows without a version
        try {
            require_once $descriptor;
            $modModule = new $className($db);
            $setupPath = saturne_ecosystem_setup_path($modModule->config_page_url ?? '', $directory);

            $state['version']  = (string) ($modModule->version ?? '');
            $state['setupUrl'] = $setupPath !== '' ? dol_buildpath($setupPath, 1) : '';
        } catch (Throwable $exception) {
            dol_syslog(__FUNCTION__ . ' ' . $className . ' ' . $exception->getMessage(), LOG_ERR);
        }

        if ($enabled) {
            break;
        }
    }

    return $state;
}

/**
 * How to contribute to Saturne, for the contribution page
 *
 * The code, the names and the commands stand as they are typed; the rest is a key of translation. The steps follow one
 * real change, whose pull request is the example.
 *
 * @return array{example: string, steps: list<array{label: string, help: string, code: string}>, types: list<array{codes: list<string>, help: string}>, labels: list<array{codes: list<string>, help: string}>, rules: list<string>, naming: list<array{label: string, form: string, example: string}>, checks: list<array{command: string, help: string}>, blocks: list<array{name: string, icon: string, help: string, path: string}>}
 */
function saturne_contributing_guide(): array
{
    return [
        'example' => 'https://github.com/Evarisk/Saturne/pull/2174',
        'steps'   => [
            ['label' => 'SaturneContributingStepIssue', 'help' => 'SaturneContributingStepIssueHelp', 'code' => '[Liste] Un champ à choix non renseigné affiche la première valeur'],
            ['label' => 'SaturneContributingStepBranch', 'help' => 'SaturneContributingStepBranchHelp', 'code' => 'fix/2173-inline-select-empty'],
            ['label' => 'SaturneContributingStepCommit', 'help' => 'SaturneContributingStepCommitHelp', 'code' => '#2173 [List] fix: un champ à choix non renseigné reste vide'],
            ['label' => 'SaturneContributingStepPullRequest', 'help' => 'SaturneContributingStepPullRequestHelp', 'code' => 'Closes #2173'],
            ['label' => 'SaturneContributingStepMerge', 'help' => 'SaturneContributingStepMergeHelp', 'code' => 'phpcs, jshint, phpstan, phan, phpunit'],
            ['label' => 'SaturneContributingStepRelease', 'help' => 'SaturneContributingStepReleaseHelp', 'code' => 'develop → main → X.Y.Z'],
        ],
        'types'   => [
            ['codes' => ['fix'], 'help' => 'SaturneContributingTypeFix'],
            ['codes' => ['feat', 'add'], 'help' => 'SaturneContributingTypeFeat'],
            ['codes' => ['rework'], 'help' => 'SaturneContributingTypeRework'],
            ['codes' => ['style'], 'help' => 'SaturneContributingTypeStyle'],
            ['codes' => ['docs'], 'help' => 'SaturneContributingTypeDocs'],
            ['codes' => ['ci', 'chore'], 'help' => 'SaturneContributingTypeChore'],
        ],
        'labels'  => [
            ['codes' => ['Bug', 'Enhancement'], 'help' => 'SaturneContributingLabelKind'],
            ['codes' => ['1', '2', '3', '5', '8'], 'help' => 'SaturneContributingLabelPoints'],
            ['codes' => ['P1', 'P2', 'P3', 'P4'], 'help' => 'SaturneContributingLabelPriority'],
            ['codes' => ['IHM', 'JS', 'Translation'], 'help' => 'SaturneContributingLabelDomain'],
        ],
        'rules'   => [
            'SaturneContributingRuleReuse',
            'SaturneContributingRuleCompatibility',
            'SaturneContributingRuleInline',
            'SaturneContributingRuleSeparation',
            'SaturneContributingRuleTranslation',
            'SaturneContributingRuleToken',
            'SaturneContributingRuleComment',
        ],
        'naming'  => [
            ['label' => 'SaturneContributingNamingClass', 'form' => 'PascalCase', 'example' => 'SaturneObject'],
            ['label' => 'SaturneContributingNamingMethod', 'form' => 'camelCase', 'example' => 'fetchSignatories()'],
            ['label' => 'SaturneContributingNamingVariable', 'form' => 'camelCase', 'example' => '$moduleName'],
            ['label' => 'SaturneContributingNamingFunction', 'form' => 'snake_case', 'example' => 'saturne_check_access()'],
            ['label' => 'SaturneContributingNamingAttribute', 'form' => 'snake_case', 'example' => '$object->date_creation'],
            ['label' => 'SaturneContributingNamingAction', 'form' => 'snake_case', 'example' => 'add_signature'],
            ['label' => 'SaturneContributingNamingFile', 'form' => 'snake_case', 'example' => 'saturne_functions.lib.php'],
            ['label' => 'SaturneContributingNamingScript', 'form' => 'camelCase', 'example' => 'mediaGallery.js'],
        ],
        'checks'  => [
            ['command' => 'npm run build', 'help' => 'SaturneContributingCheckBuild'],
            ['command' => 'phpcs --standard=.phpcs.xml --extensions=php --ignore=vendor,node_modules,css,js .', 'help' => 'SaturneContributingCheckStyle'],
            ['command' => 'php dev/ci/csrf-token.php', 'help' => 'SaturneContributingCheckToken'],
            ['command' => 'npx jshint js/modules/*.js', 'help' => 'SaturneContributingCheckScript'],
            ['command' => 'vendor/bin/phpstan analyse --memory-limit=512M', 'help' => 'SaturneContributingCheckAnalysis'],
            ['command' => 'vendor/bin/phpunit --configuration tests/phpunit/phpunittest.xml', 'help' => 'SaturneContributingCheckTests'],
        ],
        'blocks'  => [
            ['name' => 'SaturneObject', 'icon' => 'fas fa-cube', 'help' => 'SaturneContributingBlockObject', 'path' => 'class/saturneobject.class.php'],
            ['name' => 'SaturneDocuments', 'icon' => 'fas fa-file-pdf', 'help' => 'SaturneContributingBlockDocuments', 'path' => 'class/saturnedocuments.class.php'],
            ['name' => 'SaturneSignature', 'icon' => 'fas fa-signature', 'help' => 'SaturneContributingBlockSignature', 'path' => 'class/saturnesignature.class.php'],
            ['name' => 'SaturneSchedules', 'icon' => 'fas fa-clock', 'help' => 'SaturneContributingBlockSchedules', 'path' => 'class/saturneschedules.class.php'],
            ['name' => 'SaturneDashboard', 'icon' => 'fas fa-chart-pie', 'help' => 'SaturneContributingBlockDashboard', 'path' => 'class/saturnedashboard.class.php'],
            ['name' => 'SaturneApi', 'icon' => 'fas fa-plug', 'help' => 'SaturneContributingBlockApi', 'path' => 'class/saturneapi.class.php'],
            ['name' => 'SaturneListXlsxExport', 'icon' => 'fas fa-file-excel', 'help' => 'SaturneContributingBlockExport', 'path' => 'class/saturnelistxlsxexport.class.php'],
            ['name' => 'view/', 'icon' => 'fas fa-window-maximize', 'help' => 'SaturneContributingBlockViews', 'path' => 'view'],
            ['name' => 'medias.lib.php', 'icon' => 'fas fa-camera', 'help' => 'SaturneContributingBlockMedias', 'path' => 'lib/medias.lib.php'],
            ['name' => 'feature.lib.php', 'icon' => 'fas fa-puzzle-piece', 'help' => 'SaturneContributingBlockFeatures', 'path' => 'lib/feature.lib.php'],
            ['name' => 'css/scss/theme/', 'icon' => 'fas fa-palette', 'help' => 'SaturneContributingBlockTheme', 'path' => 'css/scss/theme'],
        ],
    ];
}
