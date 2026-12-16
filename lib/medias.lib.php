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
 * \file    lib/medias.lib.php
 * \ingroup saturne
 * \brief   Library files with common functions for Saturne Medias
 */

include_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
include_once DOL_DOCUMENT_ROOT . '/core/lib/images.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';

// Load Saturne libraries
require_once __DIR__ . '/dolibarr.lib.php';

/**
 * Print medias from media gallery
 *
 * @param string $moduleName Module name
 * @param string $modulepart Submodule name
 * @param string $sdir       Directory path
 * @param string $size       Media size
 * @param int    $maxHeight  Media max height
 * @param int    $maxWidth   Media max width
 * @param int    $offset     Media gallery offset page
 */
function saturne_show_medias(string $moduleName, string $modulepart = 'ecm', string $sdir = '', string $size = '', int $maxHeight = 80, int $maxWidth = 80, int $offset = 1): void
{
    global $conf, $langs, $user, $moduleNameLowerCase;

    $sortfield = 'date';
    $sortorder = 'desc';
    $dir       = $sdir . '/';

    $nbphoto = 0;

    $filearray = dol_dir_list($dir, 'files', 0, '', '(\.meta|_preview.*\.png)$', $sortfield, (strtolower($sortorder) == 'desc' ? SORT_DESC : SORT_ASC));

    if (!empty($user->conf->SATURNE_MEDIA_GALLERY_SHOW_TODAY_MEDIAS)) {
        $yesterdayTimeStamp = dol_time_plus_duree(dol_now(), -1, 'd');
        $filearray = array_filter($filearray, function ($file) use ($yesterdayTimeStamp) {
            return $file['date'] > $yesterdayTimeStamp;
        });
    }
    if (getDolGlobalInt('SATURNE_MEDIA_GALLERY_SHOW_ALL_MEDIA_INFOS') && !empty($user->conf->SATURNE_MEDIA_GALLERY_SHOW_UNLINKED_MEDIAS)) {
        $moduleObjectMedias = dol_dir_list($conf->$moduleNameLowerCase->multidir_output[$conf->entity ?? 1], 'files', 1, '', '.odt|.pdf|barcode|_mini|_medium|_small|_large');
        $filearray          = array_filter($filearray, function ($file) use ($conf, $moduleNameLowerCase, $moduleObjectMedias) {
            $fileExists = array_search($file['name'], array_column($moduleObjectMedias, 'name'));
            return !$fileExists;
        });
    }
    $filearray = array_values($filearray);

    $j         = 0;

    if (count($filearray)) {
        print '<div class="wpeo-gridlayout grid-5 grid-gap-3 grid-margin-2 ecm-photo-list ecm-photo-list">';

        if ($sortfield && $sortorder) {
            $filearray = dol_sort_array($filearray, $sortfield, $sortorder);
        }

        $moduleImageNumberPerPageConf = strtoupper($moduleName) . '_DISPLAY_NUMBER_MEDIA_GALLERY';
        $limit = !empty($conf->global->$moduleImageNumberPerPageConf) ? $conf->global->$moduleImageNumberPerPageConf : 50;
        $currentDate = '';
        for ($i = (($offset - 1) * $limit); $i < ($limit + (($offset - 1) * $limit)); $i++) {
            if (empty($filearray[$i])) {
                break;
            }
            $fileName = $filearray[$i]['name'];
            if (image_format_supported($fileName) >= 0) {
                $nbphoto++;
                $fileDate = ucfirst(dol_print_date($filearray[$i]['date'], '%a %d %b'));
                if ($fileDate != $currentDate) {
                    print '<div class="media-date-header-container" style="width: 100%;"><h3 class="media-date-header">' . $fileDate . '</h3></div>';
                    $currentDate = $fileDate;
                }

                if ($size == 'mini' || $size == 'small') {   // Format vignette
                    $relativepath = $moduleName . '/medias/thumbs';
                    $modulepart   = 'ecm';
                    $path         = DOL_URL_ROOT . '/document.php?modulepart=' . $modulepart . '&attachment=0&file=' . str_replace('/', '%2F', $relativepath);

                    $file_infos = pathinfo($fileName);

                    // svg files aren't handled by vignette functions in images.lib, so they don't have thumbs
                    if ($file_infos['extension'] == 'svg') {
                        $path = preg_replace('/\/thumbs/', '', $path);
                        $shownFileName = $file_infos['filename'] . '.' . $file_infos['extension'];
                    } else {
                        $shownFileName = $file_infos['filename'] . '_' . $size . '.' . $file_infos['extension'];
                    }

                    ?>

                    <div class="center clickable-photo clickable-photo<?php echo $j; ?>" value="<?php echo $j; ?>">
                        <figure class="photo-image">
                            <?php
                            if (file_exists($filearray[$i]['path'] . '/thumbs/' . $shownFileName)) {
                                $advancedPreviewUrl = getAdvancedPreviewUrl($modulepart, $moduleName . '/medias/' . urlencode($fileName), 0, 'entity=' . $conf->entity);
                                $fullpath           = $path . '/' . urlencode($shownFileName) . '&entity=' . $conf->entity;
                                // The editor works on the original, the thumb only feeds the tile
                                $originalPath = DOL_URL_ROOT . '/document.php?modulepart=' . $modulepart . '&attachment=0&file=' . str_replace('/', '%2F', $moduleName . '/medias') . '/' . urlencode($fileName) . '&entity=' . $conf->entity;
                                print '<input class="filename" type="hidden" value="' . $fileName . '">';

                                  print '<div class="photo-selector"><i class="far fa-square unselected-icon"></i><i class="fas fa-check-square selected-icon"></i></div>';
                                print '<img class="photo photo' . $j . ' open-media-editor" data-filepath="' . htmlspecialchars($relativepath) . '" data-filename="' . htmlspecialchars($fileName) . '" data-fullsrc="' . dol_escape_htmltag($originalPath) . '" width="' . $maxWidth . '" height="' . $maxHeight . '" data-src="' . $fullpath . '" loading="lazy" style="cursor: pointer;">';
                            } else {
                                print '<input type="hidden" class="fullname" data-fullname="' . $filearray[$i]['fullname'] . '">';
                                print '<i class="clicked-photo-preview regenerate-thumbs fas fa-redo"></i>';
                                  print '<div class="photo-selector"><i class="far fa-square unselected-icon"></i><i class="fas fa-check-square selected-icon"></i></div>';
                                print '<img class="photo photo' . $j . ' open-media-editor" data-filepath="' . htmlspecialchars($relativepath) . '" data-filename="' . htmlspecialchars($fileName) . '" width="' . $maxWidth . '" height="' . $maxHeight . '" data-src="' . DOL_URL_ROOT . '/public/theme/common/nophoto.png" loading="lazy" style="cursor: pointer;">';
                            } ?>
                        </figure>
                        <?php
                        if (getDolGlobalInt('SATURNE_MEDIA_GALLERY_SHOW_ALL_MEDIA_INFOS')) {
                            print saturne_get_media_linked_elements($moduleName, $fileName);
                        }
                        ?>
                        <div class="title"><?php echo $fileName; ?></div>
                    </div><?php
                    $j++;
                }
            }
        }
        print '</div>';
    } else {
        print '<br>';
        print '<div class="ecm-photo-list ecm-photo-list">';
        print $langs->trans('EmptyMediaGallery');
        print '</div>';
    }
}

/**
 * Show medias linked to an object
 *
 * @param  string      $modulepart           Submodule name
 * @param  string      $sdir                 Directory path
 * @param  int|string  $size                 Medias size
 * @param  int|string  $nbmax                Max number of medias shown per page
 * @param  int         $nbbyrow              Number of images per row
 * @param  int         $showfilename         Show filename under image
 * @param  int         $showaction           Show icon with action links
 * @param  int         $maxHeight            Media max height
 * @param  int         $maxWidth             Media max width
 * @param  int         $nolink               Do not add href link to image
 * @param  int         $notitle              Do not add title tag on image
 * @param  int         $usesharelink         Use the public shared link of image (if not available, the 'nophoto' image will be shown instead)
 * @param  string      $subdir               Subdir for file
 * @param  object|null $object               Object linked to show medias of
 * @param  string      $favorite_field       Name of favorite sql field of object
 * @param  int         $show_favorite_button Show or hide favorite button
 * @param  int         $show_unlink_button   Show or hide unlink button
 * @param  int         $use_mini_format      Use media mini format instead of small
 * @param  int         $show_only_favorite   Show only object favorite media
 * @param  string      $morecss              Add more CSS on link
 * @param  int         $showdiv              Add div with "media-container" class
 * @param  array       $moreParams           More parameters:
 *                                             - filter      (string) Name filter forwarded to dol_dir_list()
 *                                             - useAi       (bool)   Show the AI generation button on the medias
 *                                             - hideNoPhoto (bool)   Skip the "no photo yet" placeholder: a creation
 *                                                                    form has an empty folder by construction
 *                                             - defer_images (bool)  Load the medias only when their modal opens,
 *                                                                    see saturne_media_image_source()
 * @return string      $return               Show medias linked
 */
function saturne_show_medias_linked(string $modulepart, string $sdir, $size = 0, $nbmax = 0, int $nbbyrow = 5, int $showfilename = 0, int $showaction = 0, int $maxHeight = 120, int $maxWidth = 160, int $nolink = 0, int $notitle = 0, int $usesharelink = 0, string $subdir = '', ?object $object = null, string $favorite_field = 'photo', int $show_favorite_button = 1, int $show_unlink_button = 1, int $use_mini_format = 0, int $show_only_favorite = 0, string $morecss = '', int $showdiv = 1, array $moreParams = []): string
{
    global $conf, $langs, $moduleNameUpperCase;

    $sortfield = 'position_name';
    $sortorder = 'desc';

    //  $dir  = $sdir . '/' . (dol_strlen($object->ref) > 0 ? $object->ref . '/' : '');
    //  $pdir = $subdir . '/' . (dol_strlen($object->ref) > 0 ? $object->ref . '/' : '');

    $dir  = $sdir . (substr($sdir, -1) == '/' ? '' : '/');
    $pdir = $subdir . (substr($subdir, -1) == '/' ? '' : '/');

    $dirthumb  = $dir . 'thumbs/';
    $pdirthumb = $pdir . 'thumbs/';

    $return  = '<!-- Photo -->' . "\n";
    $nbphoto = 0;

    // Medias rendered inside a modal wait for it to open, see saturne_media_image_source()
    $deferImages = !empty($moreParams['defer_images']);

    // Medias of a same record form one set, whichever call rendered them: the banner photo and
    // the media row are two calls, and a click on either opens every media of that record
    $galleryId = (is_object($object) && $object->id > 0)
        ? 'saturne-media-' . substr(md5($object->element . '|' . $object->id . '|' . $favorite_field), 0, 12)
        : 'saturne-media-' . substr(md5($sdir . '|' . $subdir . '|' . $size), 0, 12);

    // Listing then sorting a whole directory to keep the single file whose name is already known
    // is a scandir per object: an element tree renders one media per GP/UT, on every page
    $favoriteName = (is_object($object) && !empty($favorite_field) && !empty($object->$favorite_field)) ? $object->$favorite_field : '';
    $knownFavorite = $show_only_favorite && !empty($favoriteName) && empty($moreParams['filter']);

    if ($knownFavorite) {
        $filearray = dol_is_file($dir . $favoriteName) ? [['name' => $favoriteName, 'path' => rtrim($dir, '/'), 'fullname' => $dir . $favoriteName]] : [];
    } else {
        $filearray = dol_dir_list($dir, 'files', 0, $moreParams['filter'] ?? '', '(\.meta|_preview.*\.png)$', $sortfield, (strtolower($sortorder) == 'desc' ? SORT_DESC : SORT_ASC), 1);
    }

    $i = 0;
    if (count($filearray)) {
        if (!$knownFavorite && $sortfield && $sortorder) {
            $filearray = dol_sort_array($filearray, $sortfield, $sortorder);
        }
        $favoriteExists = 0;
        foreach ($filearray as $file) {
            if ($file['name'] == (is_object($object) ? $object->$favorite_field : '')) {
                $favoriteExists = 1;
            }
        }

        foreach ($filearray as $file) {
            $photo    = '';
            $fileName = $file['name'];
            $filePath = $file['path'];

            // A favorite media that no longer exists in the folder must not fall back on another file,
            // it would show a media unrelated to the object
            if (($show_only_favorite && ((is_object($object) ? $object->$favorite_field : '') == $fileName || empty((is_object($object) ? $object->$favorite_field : '')))) || !$show_only_favorite) {
                if ($showdiv) {
                    $return .= '<div class="media-container">';
                }

                $return .= '<input hidden class="file-path" value="' . $filePath . '">';
                $return .= '<input hidden class="file-name" value="' . $fileName . '">';
                if (image_format_supported($fileName) >= 0) {
                    $nbphoto++;
                    $photo        = $fileName;
                    $viewfilename = $fileName;

                    if ($size == 1 || $size == 'small') {   // Format vignette
                        // Find name of thumb file
                        $thumbType      = $use_mini_format ? '_mini' : '_small';
                        $photo_vignette = basename(getImageFileNameForSize($dir . $fileName, $thumbType));

                        // Medias added outside the gallery have no thumb, generate it on the fly so the original
                        // file is never served at full resolution in a thumb slot
                        if (!dol_is_file($dirthumb . $photo_vignette)) {
                            $thumbWidth  = getDolGlobalInt($moduleNameUpperCase . '_MEDIA_MAX_WIDTH' . dol_strtoupper($thumbType), getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH' . dol_strtoupper($thumbType)));
                            $thumbHeight = getDolGlobalInt($moduleNameUpperCase . '_MEDIA_MAX_HEIGHT' . dol_strtoupper($thumbType), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT' . dol_strtoupper($thumbType)));
                            if ($thumbWidth > 0 && $thumbHeight > 0) {
                                saturne_vignette($dir . $fileName, $thumbWidth, $thumbHeight, $thumbType);
                            }

                            // Thumb generation may still fail (unsupported format, memory limit), fall back on the original
                            if (!dol_is_file($dirthumb . $photo_vignette)) {
                                $photo_vignette = '';
                            }
                        }

                        // Reading the header of the original is one file access per media, and its size only
                        // feeds the title: skip it when the caller wants no title and a thumb is available
                        $imgarray = (empty($notitle) || empty($photo_vignette)) ? dol_getImageSize($dir . $photo) : [];

                        if ($nbbyrow > 0) {
                            if ($nbphoto == 1) {
                                $return .= '<table class="valigntop center centpercent" style="border: 0; padding: 2px; border-spacing: 2px; border-collapse: separate;">';
                            }

                            if ($nbphoto % $nbbyrow == 1) {
                                $return .= '<tr class="center valignmiddle" style="border: 1px">';
                            }
                            $return                               .= '<td style="width: ' . ceil(100 / $nbbyrow) . '%" class="photo">';
                        } elseif ($nbbyrow < 0) {
                            $return .= '<div class="inline-block">';
                        }

                        $return .= "\n";

                        $mediaEntity = (is_object($object) && !empty($object->entity)) ? (int) $object->entity : (int) $conf->entity;

                        $relativefile = preg_replace('/^\//', '', $pdir . $photo);
                        if (empty($nolink)) {
                            $relativefile              = preg_replace("/'/", "\\'", $relativefile);
                            $return .= saturne_media_editor_link($modulepart, $pdir . $photo, $galleryId, (is_object($object) ? (int) $object->id : 0), $mediaEntity);
                        }

                        // The thumb is served as soon as the original does not fit in the requested box, and
                        // whenever the original was not measured: a thumb only exists at the module thumb size
                        $showThumb = !empty($photo_vignette) && (empty($maxHeight) || empty($imgarray) || $imgarray['height'] > $maxHeight);

                        // Composing the title reads the header of the file too, only do it when it is rendered
                        $alt = '';
                        if (empty($notitle)) {
                            $alt = $langs->transnoentitiesnoconv('File') . ': ' . $relativefile;
                            if ($showThumb) {
                                // Title must give the size of the file really served, the original one is only informative
                                $thumbarray = dol_getImageSize($dirthumb . $photo_vignette);
                                $alt       .= ' - ' . $langs->transnoentitiesnoconv('Size') . ': ' . $thumbarray['width'] . 'x' . $thumbarray['height'];
                                $alt       .= ' - ' . $langs->transnoentitiesnoconv('OriginalSize') . ': ' . $imgarray['width'] . 'x' . $imgarray['height'];
                            } else {
                                $alt .= ' - ' . $langs->transnoentitiesnoconv('Size') . ': ' . $imgarray['width'] . 'x' . $imgarray['height'];
                            }
                        }

                        if ($usesharelink) {
                            if ($showThumb) {
                                $return .= '<!-- Show thumb file -->';
                                $return .= '<img width="' . $maxWidth . '" height="' . $maxHeight . '" class="photo ' . $morecss . ' photowithmargin" height="' . $maxHeight . '"' . saturne_media_image_source(dol_buildpath('/saturne/utils/viewimage.php', 1) . '?modulepart=' . $modulepart . '&entity=' . $mediaEntity . '&file=' . urlencode($pdirthumb . $photo_vignette), $dirthumb . $photo_vignette, $deferImages) . ' title="' . dol_escape_htmltag($alt) . '" data-object-id="' . (is_object($object) ? $object->id : 0) . '" loading="lazy" decoding="async">';
                            } else {
                                $return .= '<!-- Show original file -->';
                                $return .= '<img width="' . $maxWidth . '" height="' . $maxHeight . '" class="photo ' . $morecss . ' photowithmargin"' . saturne_media_image_source(dol_buildpath('/saturne/utils/viewimage.php', 1) . '?modulepart=' . $modulepart . '&entity=' . $mediaEntity . '&file=' . urlencode($pdir . $photo), $dir . $photo, $deferImages) . ' title="' . dol_escape_htmltag($alt) . '" data-object-id="' . (is_object($object) ? $object->id : 0) . '" loading="lazy" decoding="async">';
                            }
                        } else {
                            if ($showThumb) {
                                $return .= '<!-- Show thumb file -->';
                                $return .= '<img width="' . $maxWidth . '" height="' . $maxHeight . '" class="photo ' . $morecss . '" ' . saturne_media_image_source(DOL_URL_ROOT . '/viewimage.php?modulepart=' . $modulepart . '&entity=' . $mediaEntity . '&file=' . urlencode($pdirthumb . $photo_vignette), $dirthumb . $photo_vignette, $deferImages) . ' title="' . dol_escape_htmltag($alt) . '" data-object-id="' . (is_object($object) ? $object->id : 0) . '" loading="lazy" decoding="async">';
                            } else {
                                $return .= '<!-- Show original file -->';
                                $return .= '<img width="' . $maxWidth . '" height="' . $maxHeight . '" class="photo ' . $morecss . ' photowithmargin" height="' . $maxHeight . '"' . saturne_media_image_source(DOL_URL_ROOT . '/viewimage.php?modulepart=' . $modulepart . '&entity=' . $mediaEntity . '&file=' . urlencode($pdir . $photo), $dir . $photo, $deferImages) . ' title="' . dol_escape_htmltag($alt) . '" data-object-id="' . (is_object($object) ? $object->id : 0) . '" loading="lazy" decoding="async">';
                            }
                        }

                        if (empty($nolink)) {
                            $return .= '</a>';
                        }
                        $return                     .= "\n";
                        if ($showfilename) {
                            $return  .= '<br>' . $viewfilename;
                        }
                        if ($showaction) {
                            $return .= '<br>';
                            if ($photo_vignette && (image_format_supported($photo) > 0) && ((is_object($object) ? $object->imgWidth : 0) > $maxWidth || (is_object($object) ? $object->imgHeight : 0) > $maxHeight)) {
                                $return .= '<a href="' . $_SERVER['PHP_SELF'] . '?id=' . (is_object($object) ? $object->id : 0) . '&amp;action=addthumb&amp;token=' . newToken() . '&amp;file=' . urlencode($pdir . $viewfilename) . '">' . img_picto($langs->trans('GenerateThumb'), 'refresh') . '&nbsp;&nbsp;</a>';
                            }
                        }
                        $return .= "\n";

                        if ($nbbyrow > 0) {
                            $return                                 .= '</td>';
                            if (($nbphoto % $nbbyrow) == 0) {
                                $return .= '</tr>';
                            }
                        } elseif ($nbbyrow < 0) {
                            $return .= '</td>';
                        }
                    }

                    $mediaEntity = (is_object($object) && !empty($object->entity)) ? (int) $object->entity : (int) $conf->entity;

                    if (empty($size)) {
                        // Format origine
                        $return .= '<img class="photo photowithmargin"' . saturne_media_image_source(DOL_URL_ROOT . '/viewimage.php?modulepart=' . $modulepart . '&entity=' . $mediaEntity . '&file=' . urlencode($pdir . $photo), $dir . $photo, $deferImages) . ' data-object-id="' . (is_object($object) ? $object->id : 0) . '" loading="lazy" decoding="async">';
                        if ($showfilename) {
                            $return .= '<br>' . $viewfilename;
                        }
                    }

                    if ($size == 'large' || $size == 'medium') {
                        $relativefile = preg_replace('/^\//', '', $pdir . $photo);
                        if (empty($nolink)) {
                            $return .= saturne_media_editor_link($modulepart, $pdir . $photo, $galleryId, (is_object($object) ? (int) $object->id : 0), $mediaEntity);
                        }
                        // The size of the module, else the one of Saturne, as for the thumbs above: a page without
                        // module, or a module without these constants, read an undefined property. A size set nowhere
                        // leaves the image its own size, as the empty attribute did
                        $imageWidth  = getDolGlobalInt($moduleNameUpperCase . '_MEDIA_MAX_WIDTH_' . strtoupper($size), getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . strtoupper($size)));
                        $imageHeight = getDolGlobalInt($moduleNameUpperCase . '_MEDIA_MAX_HEIGHT_' . strtoupper($size), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . strtoupper($size)));
                        $return .= '<img' . ($imageWidth > 0 ? ' width="' . $imageWidth . '"' : '') . ($imageHeight > 0 ? ' height="' . $imageHeight . '"' : '') . ' class="photo photowithmargin"' . saturne_media_image_source(DOL_URL_ROOT . '/viewimage.php?modulepart=' . $modulepart . '&entity=' . $mediaEntity . '&file=' . urlencode($pdir . $photo), $dir . $photo, $deferImages) . ' data-object-id="' . (is_object($object) ? $object->id : 0) . '" loading="lazy" decoding="async">';
                        if ($showfilename) {
                            $return .= '<br>' . $viewfilename;
                        }
                    }
                }

                if ($show_favorite_button) {
                    $favorite = (((is_object($object) ? $object->$favorite_field : '') == '' || $favoriteExists == 0) && $i == 0) ? 'favorite' : ((is_object($object) ? $object->$favorite_field : '') == $photo ? 'favorite' : '');
                    $return .=
                        '<div class="wpeo-button button-square-50 button-blue ' . (is_object($object) ? $object->element : '') . ' media-gallery-favorite ' . $favorite . '" value="' . (is_object($object) ? $object->id : 0) . '">
							<input class="element-linked-id" type="hidden" value="' . ((is_object($object) ? $object->id : 0) > 0 ? (is_object($object) ? $object->id : 0) : 0) . '">
							<input class="filename" type="hidden" value="' . $photo . '">
							<i class="' . ($favorite == 'favorite' ? 'fas' : 'far') . ' fa-star button-icon"></i>
						</div>';
                }
                if ($show_unlink_button) {
                    $confirmationParams = [
                        'picto'             => 'fontawesome_fa-unlink_fas_#e05353',
                        'color'             => '#e05353',
                        'confirmationTitle' => 'ConfirmUnlinkMedia',
                        'buttonParams'      => ['No' => 'button-blue marginrightonly confirmation-close', 'Yes' => 'button-red confirmation-delete']
                    ];
                    require __DIR__ . '/../core/tpl/utils/confirmation_view.tpl.php';
                    $return .=
                        '<div class="wpeo-button button-square-50 button-grey ' . (is_object($object) ? $object->element : '') . ' media-gallery-unlink" value="' . (is_object($object) ? $object->id : 0) . '">
							<input class="element-linked-id" type="hidden" value="' . ((is_object($object) ? $object->id : 0) > 0 ? (is_object($object) ? $object->id : 0) : 0) . '">
							<input class="filename" type="hidden" value="' . $photo . '">
							<i class="fas fa-unlink button-icon"></i>
						</div>';
                }

                // ADDED_FOR_AI
                if (!empty($moreParams['useAi']) && saturne_media_ai_enabled()) {
                    $return .=
                        '<div class="wpeo-button button-square-50 button-blue ' . (is_object($object) ? $object->element : '') . ' media-gallery-ai" value="' . (is_object($object) ? $object->id : 0) . '">
							<input class="element-linked-id" type="hidden" value="' . ((is_object($object) ? $object->id : 0) > 0 ? (is_object($object) ? $object->id : 0) : 0) . '">
							<input class="filename" type="hidden" value="' . $photo . '">
							<i class="fas fa-magic button-icon"></i>
						</div>';
                }
                if ($showdiv) {
                    $return .= "</div>\n";
                }

                // On continue ou on arrete de boucler ?
                if ($nbmax && $nbphoto >= $nbmax) {
                    break;
                }

                $i++;
            }
        }

        if ($size == 1 || $size == 'small') {
            if ($nbbyrow > 0) {
                // Ferme tableau
                while ($nbphoto % $nbbyrow) {
                    $return .= '<td style="width: ' . ceil(100 / $nbbyrow) . '%">&nbsp;</td>';
                    $nbphoto++;
                }

                if ($nbphoto) {
                    $return .= '</table>';
                }
            }
        }
    }

    // Nothing shown because the folder is empty, or because the favorite media it holds has been deleted
    if (empty($nbphoto) && ($show_only_favorite || empty($filearray)) && empty($moreParams['hideNoPhoto'])) {
        $return .= '<img  width="' . $maxWidth . '" height="' . $maxHeight . '" class="photo ' . $morecss . ' photowithmargin" src="' . DOL_URL_ROOT . '/public/theme/common/nophoto.png" title="' . $langs->trans('NoPhotoYet') . '">';
    }

    if (is_object($object)) {
        $object->nbphoto = $nbphoto;
    }

    // The editor markup lives in a template the host page does not always include:
    // render it here so every clickable media can open it
    if (empty($nolink) && $nbphoto > 0) {
        $return .= saturne_photo_editor_modal();
    }

    return $return;
}

/**
 * Source attribute of a media image: cache key, and loading held back until its modal opens
 *
 * The cache key is the modification time of the file served. Both viewimage.php wrappers then let
 * the browser keep the image, and an edited photo, saved under the same name, gets a new URL.
 * A deferred image carries its URL in data-deferred-src rather than src, so the browser does not
 * request it before window.saturne.modal.loadDeferredImages() runs, when its modal opens: a closed
 * modal stays laid out under opacity 0, which is why loading="lazy" alone does not hold it back.
 *
 * @param  string $url      URL of the image, without cache key
 * @param  string $filePath Path of the file served, empty when it is unknown
 * @param  bool   $defer    Hold the image back until its modal opens
 * @return string           src or data-deferred-src attribute, with its leading space
 */
function saturne_media_image_source(string $url, string $filePath = '', bool $defer = false): string
{
    $modificationTime = ($filePath !== '' && is_file($filePath)) ? filemtime($filePath) : false;
    if ($modificationTime) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . 'cache=' . $modificationTime;
    }

    return ' ' . ($defer ? 'data-deferred-src' : 'src') . '="' . dol_escape_htmltag($url) . '"';
}

/**
 * Build the opening anchor handing a media over to the Saturne photo editor
 *
 * The native Dolibarr preview dialog is deliberately left aside: a click opens the module
 * editor instead. The href keeps a direct link to the file so a middle click, or a page
 * loaded without the editor script, still shows the original image.
 *
 * @param  string $modulepart Module part serving the file
 * @param  string $file       File path relative to the module part root
 * @param  string $galleryId  Id shared by every media of the same set, so the editor opens
 *                            the whole set and starts on the one that was clicked
 * @param  int    $objectId   Record the media belongs to, so a media rendered outside the media
 *                            block can still be traced back to it
 * @return string             Opening <a> tag
 */
function saturne_media_editor_link(string $modulepart, string $file, string $galleryId, int $objectId = 0, int $entity = 0): string
{
    global $conf;

    $entity = ($entity > 0 ? $entity : (int) $conf->entity);
    $url = DOL_URL_ROOT . '/viewimage.php?modulepart=' . $modulepart . '&entity=' . $entity . '&file=' . urlencode($file);

    return '<a class="aphoto open-media-editor-linked" href="' . dol_escape_htmltag($url) . '" data-url="' . dol_escape_htmltag($url) . '" data-gallery="' . dol_escape_htmltag($galleryId) . '" data-object-id="' . $objectId . '">';
}

/**
 * Render the record holding a media as the link Dolibarr shows everywhere else
 *
 * A media folder is named after an element type, and a module names its class file after that
 * same type, so the class is found by walking the class folder once. When no class answers for
 * the folder, the caller falls back on a plain badge.
 *
 * @param  string $moduleName Module owning the record
 * @param  string $element    Element type, as the media folder names it
 * @param  string $ref        Reference of the record
 * @return string             Link to the record, empty when it cannot be resolved
 */
function saturne_media_record_link(string $moduleName, string $element, string $ref): string
{
    static $renderedLinks = [];

    $cacheKey = dol_strtolower($moduleName) . '|' . $element . '|' . $ref;

    if (isset($renderedLinks[$cacheKey])) {
        return $renderedLinks[$cacheKey];
    }

    $record = saturne_media_record_object($moduleName, $element, $ref);

    $renderedLinks[$cacheKey] = ($record !== null && method_exists($record, 'getNomUrl')) ? $record->getNomUrl(1) : '';

    return $renderedLinks[$cacheKey];
}

/**
 * Load the record a media folder belongs to
 *
 * A media folder is named after an element type, and a module names its class file after that
 * same type, so the class is found by walking the class folder once.
 *
 * @param  string      $moduleName Module owning the record
 * @param  string      $element    Element type, as the media folder names it
 * @param  string      $ref        Reference of the record
 * @param  bool        $classFound Set to true when a class answers for that folder, whether the record
 *                                 still exists or not: a folder left by a deleted record is told apart
 *                                 from a folder no class knows
 * @return object|null             The record, null when no class answers for that folder or no record
 *                                 holds that reference any more
 */
function saturne_media_record_object(string $moduleName, string $element, string $ref, bool &$classFound = false)
{
    global $db;

    static $moduleClasses = [];
    static $records       = [];

    $classFound = false;
    $recordKey  = dol_strtolower($moduleName) . '|' . $element . '|' . $ref;

    $moduleNameLowerCase = dol_strtolower($moduleName);

    if (!isset($moduleClasses[$moduleNameLowerCase])) {
        $classDir                            = dol_buildpath('/' . $moduleNameLowerCase . '/class/');
        $moduleClasses[$moduleNameLowerCase] = dol_is_dir($classDir) ? dol_dir_list($classDir, 'files', 1, '\.class\.php$') : [];
    }

    $classKey = array_search($element . '.class.php', array_column($moduleClasses[$moduleNameLowerCase], 'name'));

    if ($classKey !== false) {
        require_once $moduleClasses[$moduleNameLowerCase][$classKey]['fullname'];

        $className = ucfirst($element);
    } else {
        // A module also holds medias of records it does not own, such as a contract or a product:
        // those classes live in Dolibarr itself, the objects metadata say where
        require_once __DIR__ . '/object.lib.php';

        $elementMetadata = saturne_get_objects_metadata($element);

        if (empty($elementMetadata['class_name']) || empty($elementMetadata['class_path'])) {
            return null;
        }

        dol_include_once('/' . $elementMetadata['class_path']);

        $className = $elementMetadata['class_name'];
    }

    if (!class_exists($className)) {
        return null;
    }

    $classFound = true;

    if (!array_key_exists($recordKey, $records)) {
        $record = new $className($db);

        // Some folders are named after the id of the record rather than its reference (the photos of a
        // DigiQuali control, the trips of DoliCar)
        $found = $record->fetch(0, $ref) > 0 || (preg_match('/^\d+$/', $ref) && $record->fetch((int) $ref) > 0);

        $records[$recordKey] = $found ? $record : null;
    }

    return $records[$recordKey];
}

/**
 * Settings a module gives to its media library through the saturneMediaLibraryFolders hook
 *
 * A module may keep medias of its records outside its own folder (Digirisk keeps the photos of its
 * tickets in the ticket folder of Dolibarr), and may hold folders whose medias stay out of a library
 * everyone can browse, such as personal documents or the work folders of its forms.
 *
 * @param  string $moduleName Module owning the library
 * @return array              'folders': element => absolute folder holding one <ref>/ folder per record,
 *                            'excluded': names of the folders, at any depth, kept out of the library,
 *                            'favorite_fields': element => field of the record naming the media it
 *                            shows, when it is not 'photo'
 */
function saturne_get_media_library_settings(string $moduleName): array
{
    global $hookmanager;

    $settings = ['folders' => [], 'excluded' => [], 'favorite_fields' => []];

    if (!is_object($hookmanager)) {
        return $settings;
    }

    $hookmanager->initHooks(['saturnemedialibrary']);
    $parameters = ['moduleName' => dol_strtolower($moduleName)];
    $hookmanager->executeHooks('saturneMediaLibraryFolders', $parameters);

    if (is_array($hookmanager->resArray)) {
        $settings['folders']         = (array) ($hookmanager->resArray['folders'] ?? []);
        $settings['excluded']        = (array) ($hookmanager->resArray['excluded'] ?? []);
        $settings['favorite_fields'] = (array) ($hookmanager->resArray['favorite_fields'] ?? []);
    }

    return $settings;
}

/**
 * Menu entry a module gives to its media library, as its descriptor declares it
 *
 * A module has a library once its descriptor offers the library page in a menu: that entry is the only
 * way in, so it also says who may read the library. The descriptor is read rather than the menu table,
 * which only holds the entry in the entities where the module was activated since.
 *
 * @param  string     $moduleName Module owning the library
 * @return array|null             Menu entry of the library, null when the module offers none
 */
function saturne_get_media_library_menu(string $moduleName): ?array
{
    global $db;

    static $menus = [];

    $moduleNameLowerCase = dol_strtolower($moduleName);

    if (array_key_exists($moduleNameLowerCase, $menus)) {
        return $menus[$moduleNameLowerCase];
    }

    $menus[$moduleNameLowerCase] = null;

    $descriptorFiles = glob(dol_buildpath('/' . $moduleNameLowerCase . '/core/modules', 0) . '/mod*.class.php') ?: [];
    foreach ($descriptorFiles as $descriptorFile) {
        $className = basename($descriptorFile, '.class.php');

        include_once $descriptorFile;

        if (!class_exists($className)) {
            continue;
        }

        $descriptor = new $className($db);

        if (dol_strtolower($descriptor->rights_class ?? '') !== $moduleNameLowerCase) {
            continue;
        }

        foreach ((array) ($descriptor->menu ?? []) as $menu) {
            if (strpos($menu['url'] ?? '', '/saturne/view/saturne_medias.php?module_name=' . $moduleNameLowerCase) !== false) {
                $menus[$moduleNameLowerCase] = $menu + ['module_label' => $descriptor->getName()];
                break 2;
            }
        }
    }

    return $menus[$moduleNameLowerCase];
}

/**
 * Tell whether a module has a media library
 *
 * Medias sent by the blocks of a module without one would pile up in a library nobody can open.
 *
 * @param  string $moduleName Module
 * @return bool               True when the module offers its library in a menu
 */
function saturne_media_library_enabled(string $moduleName): bool
{
    return saturne_get_media_library_menu($moduleName) !== null;
}

/**
 * Tell whether the user may read or change the media library of a module
 *
 * Reading asks for the right the menu entry of the library asks for. Changing it, adding medias, giving
 * them to records or removing them, asks for a right to write on the module.
 *
 * @param  string $moduleName Module owning the library
 * @param  string $mode       'read' or 'write'
 * @return bool               True when allowed
 */
function saturne_media_library_can(string $moduleName, string $mode = 'read'): bool
{
    global $user;

    $moduleNameLowerCase = dol_strtolower($moduleName);
    $menu                = saturne_get_media_library_menu($moduleNameLowerCase);

    if (!is_object($user) || empty($user->id) || $menu === null || !isModEnabled($moduleNameLowerCase)) {
        return false;
    }

    if (!empty($user->admin)) {
        return true;
    }

    $canRead = empty($menu['perms']) ? !empty($user->rights->$moduleNameLowerCase) : (bool) verifCond($menu['perms']);
    if ($mode == 'read' || !$canRead) {
        return $canRead;
    }

    // Any right to write on one of the objects of the module
    $hasWriteRight = function ($rights) use (&$hasWriteRight): bool {
        foreach ((array) $rights as $name => $value) {
            if ((is_object($value) || is_array($value)) && $hasWriteRight($value)) {
                return true;
            }
            if (in_array($name, ['write', 'creer', 'create'], true) && !empty($value) && !is_object($value)) {
                return true;
            }
        }

        return false;
    };

    return $hasWriteRight($user->rights->$moduleNameLowerCase ?? []);
}

/**
 * Element types the medias of a library may be given to
 *
 * Only the records of the module, and the ones whose medias it keeps in a folder it declares (Digirisk
 * keeps the photos of its tickets in the ticket folder of Dolibarr): a media given to a record of
 * another module would land in a folder that module never reads.
 *
 * @param  string $moduleName Module owning the library
 * @return array              Objects metadata, by key, of the types a media may be given to
 */
function saturne_get_media_library_targets(string $moduleName): array
{
    require_once __DIR__ . '/object.lib.php';

    $moduleNameLowerCase = dol_strtolower($moduleName);
    $settings            = saturne_get_media_library_settings($moduleNameLowerCase);
    $targets             = [];

    foreach (saturne_get_objects_metadata() as $objectKey => $objectMetadata) {
        if (!empty($objectMetadata['alias_of'])) {
            continue;
        }
        if (strpos($objectKey, $moduleNameLowerCase . '_') === 0 || array_key_exists($objectKey, $settings['folders'])) {
            $targets[$objectKey] = $objectMetadata;
        }
    }

    return $targets;
}

/**
 * Folder holding the medias of a record of a library module
 *
 * A record keeps its medias in <element>/<ref>/ under the module folder, or in <ref>/ under the folder
 * the module declares for its element. A module showing the medias of a record elsewhere (a sub folder,
 * another record) says so through the saturneMediaAssignTarget hook.
 *
 * @param  string       $moduleName Module owning the library
 * @param  CommonObject $object     Record receiving the medias
 * @param  string       $objectKey  Key of its type in the objects metadata
 * @return array                    'object': record that holds the medias, 'dir': their folder,
 *                                  'favorite_field': field naming the media it shows
 */
function saturne_media_library_target(string $moduleName, CommonObject $object, string $objectKey): array
{
    global $conf, $hookmanager;

    $moduleNameLowerCase = dol_strtolower($moduleName);
    $settings            = saturne_get_media_library_settings($moduleNameLowerCase);
    $target              = ['object' => $object, 'dir' => '', 'favorite_field' => 'photo'];

    if (is_object($hookmanager)) {
        $hookmanager->initHooks(['saturnemediaassign']);
        $parameters = ['targetType' => $objectKey, 'moduleName' => $moduleNameLowerCase];
        $reshook    = $hookmanager->executeHooks('saturneMediaAssignTarget', $parameters, $object);
        if ($reshook > 0 && is_array($hookmanager->resArray)) {
            if (isset($hookmanager->resArray['object']) && is_object($hookmanager->resArray['object'])) {
                $target['object'] = $hookmanager->resArray['object'];
            }
            $target['dir']            = (string) ($hookmanager->resArray['dir'] ?? '');
            $target['favorite_field'] = (string) ($hookmanager->resArray['favorite_field'] ?? $target['favorite_field']);
        }
    }

    $element = $target['object']->element;

    if (dol_strlen($target['dir']) == 0) {
        if (!empty($settings['folders'][$element])) {
            $target['dir'] = $settings['folders'][$element] . '/' . dol_sanitizeFileName($target['object']->ref);
        } else {
            $target['dir'] = ($conf->$moduleNameLowerCase->multidir_output[$conf->entity] ?? saturne_default_documents_dir($moduleNameLowerCase, (int) $conf->entity)) . '/' . $element . '/' . dol_sanitizeFileName($target['object']->ref);
        }
    }

    if (!empty($settings['favorite_fields'][$element])) {
        $target['favorite_field'] = $settings['favorite_fields'][$element];
    }

    return $target;
}

/**
 * Name an uploaded file is stored under, the way dol_add_file_process() writes it
 *
 * The thumbs, the library copy and the agenda must use that name: an accent goes and the extension is
 * lowercased, so a phone shot named IMG_0001.JPG is stored as IMG_0001.jpg.
 *
 * @param  string $fileName Name the browser sent
 * @return string           Name of the stored file
 */
function saturne_media_stored_name(string $fileName): string
{
    $info = pathinfo(trim($fileName));

    return dol_string_nohtmltag(dol_sanitizeFileName($info['filename'] . (!empty($info['extension']) ? '.' . strtolower($info['extension']) : '')));
}

/**
 * Whether a file is a sound the media block lists and plays
 *
 * A browser records WebM (Chrome, Firefox) or MP4 (Safari, stored as m4a): both are listed with the usual formats
 *
 * @param  string $fileName File name
 * @return bool             True for a sound
 */
function saturne_is_audio_file(string $fileName): bool
{
    return (bool) preg_match('/\.(wav|mp3|ogg|m4a|webm)$/i', $fileName);
}

/**
 * Extension a recorded sound is stored under, from the type read in its content
 *
 * The name the browser sends says nothing of the content: the recorder names every record .wav. An audio-only WebM or
 * MP4 may also be reported as a video, it is kept as a sound
 *
 * @param  string $mimeType Type read from the content (finfo)
 * @return string           Extension, empty when the content is not a sound
 */
function saturne_audio_extension(string $mimeType): string
{
    $extensions = [
        'audio/webm'     => 'webm',
        'video/webm'     => 'webm',
        'audio/ogg'      => 'ogg',
        'video/ogg'      => 'ogg',
        'audio/mp4'      => 'm4a',
        'audio/x-m4a'    => 'm4a',
        'video/mp4'      => 'm4a',
        'audio/mpeg'     => 'mp3',
        'audio/wav'      => 'wav',
        'audio/x-wav'    => 'wav',
        'audio/vnd.wave' => 'wav'
    ];

    return $extensions[$mimeType] ?? '';
}

/**
 * Path the ECM index keeps for the medias of a library: from the documents root, so the entity folder
 * comes first outside the main entity
 *
 * @param  string $moduleName Module owning the library
 * @param  int    $entity     Entity, the current one when left out
 * @return string             Path as llx_ecm_files.filepath holds it
 */
function saturne_media_library_index_path(string $moduleName, int $entity = 0): string
{
    global $conf;

    $entity = $entity > 0 ? $entity : (int) $conf->entity;

    return saturne_media_origin_path(($conf->ecm->multidir_output[$entity] ?? saturne_default_documents_dir('ecm', $entity)) . '/' . dol_strtolower($moduleName) . '/medias');
}

/**
 * Folder of the default layout of the documents, for an entity
 *
 * Stands in for the configured folder of a module while it is being activated: a module activated
 * from a disabled state has no configuration loaded yet.
 *
 * @param  string $folder Folder of the module in the documents
 * @param  int    $entity Entity
 * @return string         Absolute path of the folder
 */
function saturne_default_documents_dir(string $folder, int $entity): string
{
    return DOL_DATA_ROOT . ($entity > 1 ? '/' . $entity : '') . '/' . $folder;
}

/**
 * Path of a file from the documents root, as the library keeps where its medias came from
 *
 * @param  string $filePath Absolute path of the file
 * @return string           Path from the documents root
 */
function saturne_media_origin_path(string $filePath): string
{
    return ltrim(preg_replace('/^' . preg_quote(DOL_DATA_ROOT, '/') . '/', '', str_replace('\\', '/', $filePath)), '/');
}

/**
 * List the medias the records of a module hold, wherever the module keeps them
 *
 * A record keeps its medias in <element>/<ref>/ under the module folder, or in <ref>/ under a folder
 * the module declares for one element: the relative name starts with the element either way, so both
 * read the same. Documents and generated codes are left out, thumbs too.
 *
 * @param  string $moduleName Module owning the records
 * @param  array  $folders    Element => absolute folder holding one <ref>/ folder per record
 * @param  int    $entity     Entity, the current one when left out
 * @return array              Files as dol_dir_list() lists them, oldest first
 */
function saturne_get_record_medias(string $moduleName, array $folders = [], int $entity = 0): array
{
    global $conf;

    $entity              = $entity > 0 ? $entity : (int) $conf->entity;
    $moduleNameLowerCase = dol_strtolower($moduleName);
    // Thumb suffixes are anchored on the extension: a media named largeur-frigo.jpg holds _large
    // and a loose filter would read it as a thumb
    $excludedFiles = '\.odt$|\.pdf$|barcode|qrcode|(_mini|_small|_medium|_large)\.[^.]+$';

    $roots = ['' => $conf->$moduleNameLowerCase->multidir_output[$entity] ?? saturne_default_documents_dir($moduleNameLowerCase, $entity)];
    foreach ($folders as $element => $folder) {
        $roots[$element . '/'] = $folder;
    }

    $medias = [];
    foreach ($roots as $prefix => $root) {
        if (dol_strlen($root) == 0 || !dol_is_dir($root)) {
            continue;
        }

        foreach (dol_dir_list($root, 'files', 1, '', $excludedFiles) as $media) {
            $media['relativename'] = $prefix . $media['relativename'];
            $medias[]              = $media;
        }
    }

    usort($medias, function ($a, $b) {
        return $a['date'] <=> $b['date'];
    });

    return $medias;
}

/**
 * Where the library medias that came from a record were taken from: media name => path of the record
 * media from the documents root
 *
 * A record media differing from the library one of the same name is kept under a free name: only the
 * origin the ECM index keeps (fullpath_orig) ties it back to its record.
 *
 * @param  string $moduleName Module owning the library
 * @param  int    $entity     Entity, the current one when left out
 * @return array              Origins by media name
 */
function saturne_get_library_media_origins(string $moduleName, int $entity = 0): array
{
    global $conf, $db;

    $entity              = $entity > 0 ? $entity : (int) $conf->entity;
    $moduleNameLowerCase = $db->escape(dol_strtolower($moduleName));
    $origins             = [];

    // The index keeps the path from the documents root, entity folder included
    $sql  = 'SELECT filename, fullpath_orig FROM ' . MAIN_DB_PREFIX . 'ecm_files';
    $sql .= ' WHERE entity = ' . $entity;
    $sql .= " AND filepath IN ('ecm/" . $moduleNameLowerCase . "/medias', '" . $entity . '/ecm/' . $moduleNameLowerCase . "/medias')";
    $sql .= " AND fullpath_orig LIKE '%/%'";

    $resql = $db->query($sql);
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $origins[$obj->filename] = $obj->fullpath_orig;
        }
    }

    return $origins;
}

/**
 * List the medias of the module library
 *
 * A media counts as used as soon as a record holds a file of the same name, which is how the gallery
 * already tells linked medias apart, or when it came from a record still holding it. Each entry
 * carries what the list view shows: its name, its weight, its date and the description held by the
 * ECM index.
 *
 * @param  string $moduleName  Module owning the library
 * @param  bool   $onlyPending Keep only the medias no object uses yet
 * @return array               Medias of the library, newest first
 */
function saturne_get_library_medias(string $moduleName, bool $onlyPending = true): array
{
    global $conf, $db;

    $moduleNameLowerCase = dol_strtolower($moduleName);
    $entity              = $conf->entity ?? 1;
    $libraryDir          = $conf->ecm->multidir_output[$entity] . '/' . $moduleNameLowerCase . '/medias';

    if (!dol_is_dir($libraryDir)) {
        return [];
    }

    $libraryFiles = dol_dir_list($libraryDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'date', SORT_DESC);

    // One listing of the record folders answers for every media at once: it tells both which medias
    // are still pending and which records hold the others
    $settings     = saturne_get_media_library_settings($moduleNameLowerCase);
    $objectMedias = saturne_get_record_medias($moduleNameLowerCase, $settings['folders'], $entity);
    // Work folders carry no record, a media waiting there is still pending, whether the folder sits
    // at the root of the module or under an element (<element>/tmp/, for a record being created)
    $workFolders  = array_merge(['temp', 'tmp'], $settings['excluded']);

    // A media sits in <element>/<ref>/, which names the record holding it
    $recordsByMedia = [];
    $recordsByPath  = [];
    foreach ($objectMedias as $objectMedia) {
        $segments = explode('/', $objectMedia['relativename']);

        if (count($segments) < 3 || !empty(array_intersect(array_slice($segments, 0, -1), $workFolders))) {
            continue;
        }

        // The folder of a deleted record, or a folder named like one, holds the media of no record: the
        // media stays pending rather than given to a record nobody can open
        $classFound = false;
        if (saturne_media_record_object($moduleNameLowerCase, $segments[0], $segments[1], $classFound) === null && $classFound) {
            continue;
        }

        $record = ['element' => $segments[0], 'ref' => $segments[1]];

        $recordsByMedia[$objectMedia['name']][$segments[0] . '/' . $segments[1]] = $record;
        $recordsByPath[saturne_media_origin_path($objectMedia['fullname'])]       = $record;
    }

    $origins = saturne_get_library_media_origins($moduleNameLowerCase, $entity);

    require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmfiles.class.php';

    $ecmFile   = new EcmFiles($db);
    $indexPath = saturne_media_library_index_path($moduleNameLowerCase, (int) $entity);
    $medias    = [];

    foreach ($libraryFiles as $file) {
        $records = $recordsByMedia[$file['name']] ?? [];

        // A media kept under a free name is tied to its record by its origin only
        if (isset($origins[$file['name']], $recordsByPath[$origins[$file['name']]])) {
            $record = $recordsByPath[$origins[$file['name']]];

            $records[$record['element'] . '/' . $record['ref']] = $record;
        }
        $records = array_values($records);

        if (image_format_supported($file['name']) < 0 || ($onlyPending && !empty($records))) {
            continue;
        }

        $ecmFile->description = '';
        // The index keeps the path from the documents root, the entity folder and the ecm/ prefix included
        $ecmFile->fetch(0, '', $indexPath . '/' . $file['name']);

        $medias[] = [
            'name'        => $file['name'],
            'date'        => $file['date'],
            'size'        => !empty($file['size']) ? $file['size'] : dol_filesize($libraryDir . '/' . $file['name']),
            'description' => $ecmFile->description ?? '',
            'records'     => $records,
        ];
    }

    return $medias;
}

/**
 * Put a media into the module library
 *
 * The gallery lists the library and the pending tab tells its unused medias apart: a media sent
 * straight to a record, by a media block or a mobile form, would be missing from both. The library
 * keeps a copy, as it does for a media it hands over to a record, and the ECM index keeps where the
 * copy came from. A media the library holds under its name with the same content is already there.
 * Under a name the library gives to another image (a phone names every shot image.jpg), it is kept
 * under a free name, which its origin ties back to its record.
 *
 * @param  string $moduleName  Module owning the library
 * @param  string $filePath    Absolute path of the media
 * @param  int    $entity      Entity of the library, the current one when left out
 * @param  bool   $keepHomonym Keep a media differing from the library one of its name under a free
 *                             name: an edited media sent back under its own name must not come twice
 * @return string              'added', 'renamed' when kept under a free name, 'present' when already
 *                             there, 'error' when it could not be copied
 */
function saturne_add_media_to_library(string $moduleName, string $filePath, int $entity = 0, bool $keepHomonym = true): string
{
    global $conf, $db;

    $entity              = $entity > 0 ? $entity : (int) $conf->entity;
    $moduleNameLowerCase = dol_strtolower($moduleName);
    $fileName            = basename($filePath);
    // The default layout stands in for the configured one while a module is being activated
    $libraryDir          = ($conf->ecm->multidir_output[$entity] ?? saturne_default_documents_dir('ecm', $entity)) . '/' . $moduleNameLowerCase . '/medias';
    $origin              = saturne_media_origin_path($filePath);

    if (image_format_supported($fileName) < 0 || !dol_is_file($filePath)) {
        return 'error';
    }

    // Without a library page, the copy would sit where nobody can see it, personal photos included
    if (!saturne_media_library_enabled($moduleNameLowerCase)) {
        return 'excluded';
    }

    $libraryName = $fileName;

    if (dol_is_file($libraryDir . '/' . $fileName)) {
        // Same name and same weight make the same media: hashing both files instead would read every
        // photo of the module again at each catch up
        if (dol_filesize($libraryDir . '/' . $fileName) == dol_filesize($filePath)) {
            return 'present';
        }

        // A media kept under a free name by an earlier run is known by its origin
        $sql  = 'SELECT rowid FROM ' . MAIN_DB_PREFIX . 'ecm_files';
        $sql .= ' WHERE entity = ' . $entity . " AND fullpath_orig = '" . $db->escape($origin) . "'";
        $sql .= " AND filepath LIKE '%ecm/" . $db->escape($moduleNameLowerCase) . "/medias'";

        $resql = $db->query($sql);
        if (!$keepHomonym || ($resql && $db->num_rows($resql) > 0)) {
            return 'present';
        }

        $baseName  = pathinfo($fileName, PATHINFO_FILENAME);
        $extension = pathinfo($fileName, PATHINFO_EXTENSION);
        for ($i = 1; dol_is_file($libraryDir . '/' . $libraryName); $i++) {
            $libraryName = $baseName . '-' . $i . '.' . $extension;
        }
    }

    if (!dol_is_dir($libraryDir . '/thumbs')) {
        dol_mkdir($libraryDir . '/thumbs');
    }

    if (dol_copy($filePath, $libraryDir . '/' . $libraryName, '0', 0) <= 0) {
        return 'error';
    }

    // The gallery sorts and groups its medias by date: the copy keeps the date of the media, a
    // catch up would otherwise date them all from the day it ran
    touch(dol_osencode($libraryDir . '/' . $libraryName), dol_filemtime($filePath));

    // The thumbs of the record are those of the same media: copying them spares building them
    // again, which counts when a whole module catches up
    foreach (['mini', 'small', 'medium', 'large'] as $size) {
        $recordThumb  = dirname($filePath) . '/thumbs/' . saturne_get_thumb_name($fileName, $size);
        $libraryThumb = $libraryDir . '/thumbs/' . saturne_get_thumb_name($libraryName, $size);

        if (!dol_is_file($recordThumb) || dol_copy($recordThumb, $libraryThumb, '0', 0) <= 0) {
            saturne_vignette($libraryDir . '/' . $libraryName, getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size)), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size)), '_' . $size);
        }
    }

    addFileIntoDatabaseIndex($libraryDir, $libraryName, $origin);

    return $libraryName == $fileName ? 'added' : 'renamed';
}

/**
 * Put into the module library every media its records hold and it lacks
 *
 * Medias sent straight to a record never went through the library, so the gallery missed them.
 * Running it again only copies what is still missing. Work folders, signatures and the folders the
 * module names stay out: personal documents have no place in a library everyone can browse. A
 * deadline splits a long catch up into several calls, each one going over what is already there
 * quickly.
 *
 * @param  string   $moduleName      Module owning the library
 * @param  string[] $excludedFolders Folder names, at any depth, whose medias stay out of the library
 * @param  array    $folders         Element => folder outside the module one holding its records,
 *                                   see saturne_get_media_library_settings()
 * @param  float    $deadline        Time (microtime) past which the catch up stops, 0 to run to the end
 * @return array                     Number of medias by outcome ('added', 'renamed', 'present',
 *                                   'excluded', 'error') and 'done', false when the deadline stopped it
 */
function saturne_sync_media_library(string $moduleName, array $excludedFolders = [], array $folders = [], float $deadline = 0): array
{
    $stats           = ['added' => 0, 'renamed' => 0, 'present' => 0, 'excluded' => 0, 'error' => 0, 'done' => true];
    $excludedFolders = array_merge(['thumbs', 'temp', 'tmp'], $excludedFolders);

    // Oldest first: when records hold different medias of a same name, the first one keeps it
    foreach (saturne_get_record_medias($moduleName, $folders) as $media) {
        if (image_format_supported($media['name']) < 0) {
            continue;
        }

        $folderNames = array_slice(explode('/', $media['relativename']), 0, -1);

        // A record keeps its medias in <element>/<ref>/: a media above belongs to none. A signature
        // is the mark of a person, not a media of the record
        if (count($folderNames) < 2 || !empty(array_intersect($folderNames, $excludedFolders)) || preg_match('/signature/i', $media['relativename'])) {
            $stats['excluded']++;
            continue;
        }

        // Each call copies at least one media: going over a large module may alone outlast the deadline
        if ($deadline > 0 && microtime(true) > $deadline && $stats['added'] + $stats['renamed'] + $stats['error'] > 0) {
            $stats['done'] = false;
            break;
        }

        $stats[saturne_add_media_to_library($moduleName, $media['fullname'])]++;
    }

    return $stats;
}

/**
 * Resolve the folder holding the medias of an object
 *
 * An object with no reference yet keeps its medias in a temporary folder named after its
 * numbering module, the same way the gallery does when it copies medias onto it.
 *
 * @param  object $object     Object owning the medias
 * @param  string $objectType Element type of the object
 * @param  string $subDir     Sub folder inside the object folder
 * @return string             Absolute path of the folder
 */
function saturne_object_media_dir(object $object, string $objectType, string $subDir = ''): string
{
    global $conf, $moduleNameLowerCase;

    $baseDir = $conf->$moduleNameLowerCase->multidir_output[$conf->entity] . '/' . $objectType;

    if (dol_strlen($object->ref) > 0) {
        return $baseDir . '/' . $object->ref . '/' . $subDir;
    }

    $modObjectName       = dol_strtoupper($moduleNameLowerCase) . '_' . dol_strtoupper($objectType) . '_ADDON';
    $numberingModuleName = [$objectType => getDolGlobalString($modObjectName)];

    if ($numberingModuleName[$objectType] != '') {
        list($modObject) = saturne_require_objects_mod($numberingModuleName, $moduleNameLowerCase);

        return $baseDir . '/tmp/' . $modObject->prefix . '0/' . $subDir;
    }

    return $baseDir . '/tmp/' . $subDir . '/';
}

/**
 * Record in the agenda that medias were added to the module library
 *
 * The gallery is a library shared by the whole module: a media added there is attached to no
 * object yet, so there is no object to run a trigger on and the event carries no linked element.
 * Once the media is assigned to an object, the SATURNE_MEDIA_LINK trigger records that on it.
 *
 * @param  string[] $fileNames Names of the medias that were added
 * @return int                 Id of the event, 0 when there was nothing to record, < 0 on error
 */
function saturne_media_library_event(array $fileNames): int
{
    global $db, $langs, $user;

    if (empty($fileNames)) {
        return 0;
    }

    require_once DOL_DOCUMENT_ROOT . '/comm/action/class/actioncomm.class.php';

    $langs->loadLangs(['medias@saturne']);

    $actioncomm              = new ActionComm($db);
    $actioncomm->type_code   = 'AC_OTH_AUTO';
    $actioncomm->code        = 'AC_SATURNE_MEDIA_ADD';
    $actioncomm->datep       = dol_now();
    $actioncomm->userownerid = $user->id;
    $actioncomm->percentage  = -1;
    $actioncomm->label       = $langs->transnoentities('MediaAddedToLibraryTrigger', implode(', ', $fileNames));

    return $actioncomm->create($user);
}

/**
 * Render the photo editor modal, at most once per request
 *
 * Clickable medias hand over to the Saturne editor, whose markup lives in a template that the
 * host page does not always include. Rendering it from here keeps every caller working without
 * a change, and the template guard stops its element ids from being duplicated.
 *
 * @return string Editor markup, empty once it has already been rendered
 */
function saturne_photo_editor_modal(): string
{
    global $langs;

    if (!empty($GLOBALS['saturnePhotoEditorModalRendered'])) {
        return '';
    }

    $langs->loadLangs(['medias@saturne']);

    ob_start();
    include dol_buildpath('/saturne/core/tpl/medias/photo_editor_modal.tpl.php');

    return ob_get_clean();
}

/**
 * Tell if the favorite media of an object must be replaced by a newly added one
 *
 * The favorite is the only media the lists show (show_only_favorite), so one pointing at a file that
 * is no longer in the object folder leaves them on nophoto forever : it must give way to the new media.
 *
 * @param  object $object        Object holding the favorite field
 * @param  string $favoriteField Name of the field holding the favorite media (photo, signature, ...)
 * @param  string $objectDir     Folder holding the medias of the object
 * @return bool                  True when the favorite has to be set on the newly added media
 */
function saturne_favorite_media_needs_update(object $object, string $favoriteField, string $objectDir): bool
{
    if (!property_exists($object, $favoriteField) || dol_strlen($object->$favoriteField) == 0) {
        return true;
    }

    return !dol_is_file(rtrim($objectDir, '/') . '/' . $object->$favoriteField);
}

/**
 * Return file specified thumb name
 *
 * @param  string $filename  File name
 * @param  string $thumbType Thumb type (small, mini, large, medium)
 * @param  string $filePath  File path, empty to only build the thumb name without creating it
 * @return string|int        Returns the full thumb filename, or -1 on error
 *
 */
function saturne_get_thumb_name(string $filename, string $thumbType = 'small', string $filePath = '')
{
    $fileName      = pathinfo($filename, PATHINFO_FILENAME);
    $fileExtension = pathinfo($filename, PATHINFO_EXTENSION);

    if (!empty($filePath)) {
        $filePathThumb = $filePath . '/thumbs';
        if (!dol_is_dir($filePathThumb)) {
            dol_mkdir($filePathThumb);
        }

        $files = dol_dir_list($filePathThumb, 'files', 0, '', '', 'name', SORT_DESC, 1);
        if (!empty($files)) {
            if (in_array($fileName . '_' . $thumbType . '.' . $fileExtension, array_column($files, 'name'))) {
                return $fileName . '_' . $thumbType . '.' . $fileExtension;
            }
        }

        $confWidth  = getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($thumbType));
        $confHeight = getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($thumbType));
        if (!$confWidth || !$confHeight) {
            return -1; //@todo throw error ?
        }

        $thumbPath = saturne_vignette($filePath . '/' . $filename, $confWidth, $confHeight, '_' . $thumbType);
        if (!is_string($thumbPath) || empty($thumbPath) || strpos($thumbPath, 'Error') === 0) {
            return -1;
        }

        // saturne_vignette() returns the full path of the thumb, while every caller prefixes the thumbs directory itself
        return basename($thumbPath);
    }

    return $fileName . '_' . $thumbType . '.' . $fileExtension;
}

/**
 * Return media linked elements count
 *
 * @param  string $moduleName Module name
 * @param  string $fileName       File name
 * @return string $output     Show media linked element count
 *
 */
function saturne_get_media_linked_elements(string $moduleName, string $fileName): string
{
    global $conf, $db, $langs;

    $moduleNameLowerCase    = dol_strtolower($moduleName);
    $regexFormattedFileName = '^' . preg_quote($fileName, '/');

    $dir                 = $conf->$moduleNameLowerCase->multidir_output[$conf->entity ?? 1];
    $fileArrays          = dol_dir_list($dir, 'files', 1, $regexFormattedFileName, '.odt|.pdf|barcode|_mini|_medium|_small|_large');
    $moduleClasses       = dol_dir_list(dol_buildpath('/' . $moduleNameLowerCase . '/class/'), 'files', 1);

    $mediaLinkedElements = [];
    foreach ($fileArrays as $fileArray) {
        $element   = preg_split('/\//', $fileArray['relativename']);
        $classKey  = array_search($element[0] . '.class.php', array_column($moduleClasses, 'name'));
        $classPath = $moduleClasses[$classKey]['fullname'];

        require_once $classPath;

        $className = ucfirst($element[0]);
        $object    = new $className($db);

        $mediaLinkedElements[$fileArray['name']][$element[0]]['picto'] = $object->picto;
        $mediaLinkedElements[$fileArray['name']][$element[0]]['value']++;
    }

    $output = '<div class="linked-element">';
    foreach ($mediaLinkedElements as $mediaLinkedElement) {
        foreach ($mediaLinkedElement as $key => $linkedElement) {
            $output .= '<span class="paddingleft paddingright">' . img_picto($langs->trans(ucfirst($key)), $linkedElement['picto'], 'class="paddingright"');
            $output .= $linkedElement['value'];
            $output .= '</span>';
        }
    }
    $output .= '</div>';

    return $output;
}

/**
 * Tell whether the medias can be sent to the AI module for analysis
 *
 * The AI module has to be enabled, with a service picked along with its API key and endpoint.
 *
 * @return bool True when an analysis can be requested
 */
function saturne_media_ai_enabled(): bool
{
    $aiService = dol_strtoupper(getDolGlobalString('AI_API_SERVICE'));

    return isModEnabled('ai') && !empty($aiService) && getDolGlobalString('AI_API_' . $aiService . '_KEY') !== '' && getDolGlobalString('AI_API_' . $aiService . '_URL') !== '';
}

/**
 * Describe a photo with the AI module, in a sentence or two, for the description of a library media
 *
 * Same service and same call as the photo reading of the ReedCRM quick creation: the API of the AI
 * module of Dolibarr, which only speaks to ChatGPT for images.
 *
 * @param  string $filePath Absolute path of the photo
 * @return array            'success' => bool, then 'description' or 'error'
 */
function saturne_media_ai_describe(string $filePath): array
{
    global $langs;

    if (!saturne_media_ai_enabled() || dol_strtoupper(getDolGlobalString('AI_API_SERVICE')) !== 'CHATGPT') {
        return ['success' => false, 'error' => $langs->transnoentities('ErrorImageAnalysis')];
    }
    if (!dol_is_file($filePath) || image_format_supported($filePath) < 0) {
        return ['success' => false, 'error' => $langs->transnoentities('ErrorFileNotAnImage')];
    }

    require_once DOL_DOCUMENT_ROOT . '/core/lib/geturl.lib.php';

    $endpoint = rtrim(getDolGlobalString('AI_API_CHATGPT_URL'), '/') . '/chat/completions';
    $headers  = ['Content-Type: application/json', 'Authorization: Bearer ' . getDolGlobalString('AI_API_CHATGPT_KEY')];
    $image    = 'data:image/' . strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) . ';base64,' . base64_encode((string) file_get_contents($filePath));
    $payload  = [
        'model'    => 'gpt-5',
        'messages' => [[
            'role'    => 'user',
            'content' => [
                ['type' => 'text', 'text' => $langs->transnoentities('MediaAIDescribePrompt')],
                ['type' => 'image_url', 'image_url' => ['url' => $image]],
            ],
        ]],
    ];

    $answer      = getURLContent($endpoint, 'POST', (string) json_encode($payload), 1, $headers);
    $decoded     = json_decode((string) ($answer['content'] ?? ''), true);
    $description = trim((string) ($decoded['choices'][0]['message']['content'] ?? ''));

    // A refused call (wrong key, quota...) still answers in JSON, with an error instead of a choice
    if (dol_strlen($description) == 0) {
        $serviceError = (string) ($decoded['error']['message'] ?? '');

        return ['success' => false, 'error' => $langs->transnoentities('ErrorImageAnalysis') . (dol_strlen($serviceError) > 0 ? ' : ' . $serviceError : '')];
    }

    return ['success' => true, 'description' => dol_string_nohtmltag($description, 0)];
}

/**
 * Render the Saturne Media Block (Photo + File + Audio) for external modules.
 *
 * Usage example:
 *   print saturne_render_media_block('saturne', 'test_medias', '', '', ['show_photo' => true, 'show_audio' => false]);
 *   print saturne_render_media_block('saturne', 'test_medias', '', '', ['show_photo' => false, 'show_audio' => true]);
 *   print saturne_render_media_block('saturne', 'test_medias', '', '', ['show_photo' => true, 'show_file' => true, 'show_audio' => false]);
 *
 * @param  string $moduleName  Module name (e.g. 'saturne', 'digiquali')
 * @param  string $subDir      Sub-directory under module dir_output (e.g. 'photos', 'test_medias')
 * @param  string $prefix      Optional prefix for file names and HTML element ids
 * @param  string $rightString The rights to check on API side (e.g. 'fraispro,creer')
 * @param  array  $options     Rendering options:
 *                               - show_photo       (bool, default true)  Show photo upload section
 *                               - show_audio       (bool, default true)  Show audio recording section
 *                               - show_file        (bool, default false) Show document upload section (any file type)
 *                               - file_sub_dir     (string)              Storage/listing dir for the document section (defaults to $subDir)
 *                               - file_upload_data (array)               Extra key => value POST data forwarded on document upload
 *                               - file_accept      (string)              Types the document picker offers (accept attribute),
 *                                                                        office documents and archives by default. A page
 *                                                                        that takes videos too widens it (e.g. 'video/*,.pdf')
 *                               - show_gallery     (bool, default true)  Show gallery of existing files
 *                               - show_upload      (bool, default true)  Show upload/delete controls
 *                               - show_library     (bool, default false) The picking button opens the media library
 *                                                                        of the module instead of the device files.
 *                                                                        The page renders the gallery modal and
 *                                                                        answers action=linkPhoto (POST filenames[],
 *                                                                        module_name, sub_dir)
 *                               - show_ai          (bool, default false) Show the button sending a photo to the AI
 *                                                                        module, once that module is set up. The host
 *                                                                        page answers subaction=readFileAI (POST
 *                                                                        filename, module_name, sub_dir) in JSON, and
 *                                                                        gets the answer back in the
 *                                                                        saturne:media-analysed event
 *                               - defer_images     (bool, default false) The block sits in a modal: its gallery
 *                                                                        thumbnail loads only when the modal opens,
 *                                                                        see saturne_media_image_source()
 * @return string                  HTML block string
 */
function saturne_render_media_block(string $moduleName, string $subDir = '', string $prefix = '', string $rightString = '', array $options = []): string
{
    global $conf, $langs;

    $langs->load('medias@saturne');

    $showPhoto   = isset($options['show_photo'])   ? $options['show_photo']   : true;
    $showAudio   = isset($options['show_audio'])   ? $options['show_audio']   : true;
    $showFile    = isset($options['show_file'])    ? $options['show_file']    : false;
    $showGallery = isset($options['show_gallery']) ? $options['show_gallery'] : true;
    $showUpload  = isset($options['show_upload'])  ? $options['show_upload']  : true;
    $showLibrary = !empty($options['show_library']);
    $showAi      = !empty($options['show_ai']) && saturne_media_ai_enabled();
    $deferImages = !empty($options['defer_images']);

    // A block may belong to a record rather than to the module alone. It then carries the record,
    // so the editor can tell which of its medias the record displays
    $linkedObject  = isset($options['object']) && is_object($options['object']) ? $options['object'] : null;
    $objectSubtype = isset($options['object_subtype']) ? $options['object_subtype'] : 'photo';
    $objectAttributes = '';
    if ($linkedObject !== null && $linkedObject->id > 0) {
        $objectAttributes = ' data-object-id="' . $linkedObject->id . '" data-object-type="' . dol_escape_htmltag($linkedObject->element) . '" data-object-subtype="' . dol_escape_htmltag($objectSubtype) . '" data-favorite="' . dol_escape_htmltag($linkedObject->$objectSubtype ?? '') . '"';
    }

    $moduleNameLowerCase = dol_strtolower($moduleName);
    // Use only the last path segment as CSS class — subDir may contain slashes for deep paths
    $containerClass      = !empty($subDir) ? basename($subDir) : 'media_dyn';

    // Compute the storage directory path.
    $uploadDir = !empty($conf->$moduleNameLowerCase->dir_output)
        ? $conf->$moduleNameLowerCase->dir_output
        : $conf->ecm->dir_output . '/' . $moduleNameLowerCase;
    if (!empty($subDir)) {
        $uploadDir .= '/' . $subDir;
    }

    if (!dol_is_dir($uploadDir)) {
        dol_mkdir($uploadDir);
    }

    $idPrefix = $prefix ? dol_escape_htmltag($prefix) . '-' : '';
    $out      = '';

    if ($showPhoto) {
        $out .= '<div class="linked-medias medias ' . dol_escape_htmltag($containerClass) . '" id="' . $idPrefix . 'master-media-row-container-photo">';
        $out .= '  <div class="fast-upload-options" data-from-type="' . dol_escape_htmltag($moduleNameLowerCase) . '" data-from-subtype="' . dol_escape_htmltag($containerClass) . '" data-from-subdir="' . dol_escape_htmltag($subDir) . '" data-prefix="' . dol_escape_htmltag($prefix) . '" data-rights="' . dol_escape_htmltag($rightString) . '"' . $objectAttributes . ($showAi ? ' data-ai="1"' : '') . '></div>';
        $out .= '  <div class="saturne-media-upload-block" data-module="' . dol_escape_htmltag($moduleNameLowerCase) . '" data-subdir="' . dol_escape_htmltag($subDir) . '">';

        if ($showUpload) {
            $errorNotImage = dol_escape_htmltag($langs->trans('ErrorFileNotAnImage'));

            // Shooting button — capture="environment" opens the rear camera directly on mobile.
            // Mobile browsers ignore multiple when capture is set, hence one shot at a time here.
            $out .= '    <label for="' . $idPrefix . 'take-photo" class="saturne-upload-label" title="' . dol_escape_htmltag($langs->trans('TakePhoto')) . '">';
            $out .= '      <i class="fas fa-camera"></i>';
            $out .= '      <input type="file" id="' . $idPrefix . 'take-photo" class="saturne-photo-upload" name="userfile[]" accept="image/*" capture="environment" data-error-not-image="' . $errorNotImage . '">';
            $out .= '    </label>';

            // Picking button — no capture attribute, so existing photos can be selected, several at once.
            $out .= '    <label for="' . $idPrefix . 'upload-media" class="saturne-upload-label saturne-upload-label-gallery" title="' . dol_escape_htmltag($langs->trans('AddPhotoFromComputer')) . '">';
            $out .= '      <i class="fas fa-images"></i>';
            $out .= '      <input type="file" id="' . $idPrefix . 'upload-media" class="saturne-photo-upload" name="userfile[]" accept="image/*" data-error-not-image="' . $errorNotImage . '" multiple>';
            $out .= '    </label>';

            // The media library comes in addition to the device, as on the DigiQuali answers: a media
            // already there is linked rather than sent again
            if ($showLibrary && saturne_media_library_can($moduleNameLowerCase, 'read')) {
                $out .= '    <span class="saturne-upload-label saturne-upload-label-library saturne-open-media-library" role="button" tabindex="0" title="' . dol_escape_htmltag($langs->trans('AddPhotoFromMediaGallery')) . '">';
                $out .= '      <i class="fas fa-folder-open"></i>';
                $out .= '    </span>';
            }
        }

        $out .= '    <div class="saturne-media-gallery">';

        if ($showGallery) {
            $photoFiles = dol_dir_list($uploadDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'date', SORT_DESC);
            $imageFiles = [];
            foreach ($photoFiles as $file) {
                if (image_format_supported($file['name']) >= 0) {
                    $imageFiles[] = $file;
                }
            }
            $totalPhotos = count($imageFiles);

            if ($totalPhotos > 0) {
                $urls = [];
                foreach ($imageFiles as $file) {
                    if (!empty($conf->$moduleNameLowerCase->dir_output)) {
                        $urls[] = DOL_URL_ROOT . '/document.php?modulepart=' . urlencode($moduleNameLowerCase) . '&entity=' . $conf->entity . '&file=' . urlencode($subDir . '/' . $file['name']);
                    } else {
                        $urls[] = DOL_URL_ROOT . '/document.php?modulepart=ecm&entity=' . $conf->entity . '&file=' . urlencode($moduleNameLowerCase . '/' . $subDir . '/' . $file['name']);
                    }
                }
                $urlsJson = htmlspecialchars(json_encode($urls), ENT_QUOTES, 'UTF-8');

                // The thumbnail shows the latest photo in a box of a few dozen pixels: its small thumb
                // is enough, the originals listed above only open in the editor. A photo added outside
                // the block may have no thumb yet, it is then generated, and the original stays the
                // fallback when that fails
                $previewFile = $imageFiles[0]['fullname'];
                $previewUrl  = $urls[0];
                $thumbFile   = getImageFileNameForSize($previewFile, '_small');
                if (!dol_is_file($thumbFile)) {
                    $thumbWidth  = getDolGlobalInt(dol_strtoupper($moduleName) . '_MEDIA_MAX_WIDTH_SMALL', getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_SMALL'));
                    $thumbHeight = getDolGlobalInt(dol_strtoupper($moduleName) . '_MEDIA_MAX_HEIGHT_SMALL', getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_SMALL'));
                    if ($thumbWidth > 0 && $thumbHeight > 0) {
                        saturne_vignette($previewFile, $thumbWidth, $thumbHeight);
                    }
                }
                if (dol_is_file($thumbFile)) {
                    $thumbPath   = (!empty($subDir) ? $subDir . '/' : '') . 'thumbs/' . basename($thumbFile);
                    $previewFile = $thumbFile;
                    if (!empty($conf->$moduleNameLowerCase->dir_output)) {
                        $previewUrl = DOL_URL_ROOT . '/viewimage.php?modulepart=' . urlencode($moduleNameLowerCase) . '&entity=' . $conf->entity . '&file=' . urlencode($thumbPath);
                    } else {
                        $previewUrl = DOL_URL_ROOT . '/viewimage.php?modulepart=ecm&entity=' . $conf->entity . '&file=' . urlencode($moduleNameLowerCase . '/' . $thumbPath);
                    }
                }

                $out .= '<div class="open-media-editor-as-gallery" data-json="' . $urlsJson . '">';
                $out .= '  <img' . saturne_media_image_source($previewUrl, $previewFile, $deferImages) . ' alt="" loading="lazy" decoding="async" />';
                $out .= '  <span class="saturne-media-count-badge">' . $totalPhotos . '</span>';
                $out .= '</div>';

                // Analyses the photo shown on the thumbnail, the latest one; the others from the editor
                if ($showAi) {
                    $out .= '<button type="button" class="saturne-media-btn saturne-media-ai" data-filename="' . dol_escape_htmltag($imageFiles[0]['name']) . '" data-error="' . dol_escape_htmltag($langs->trans('ErrorImageAnalysis')) . '" title="' . dol_escape_htmltag($langs->trans('AnalyseImageWithAI')) . '">';
                    $out .= '  <i class="fas fa-magic"></i>';
                    $out .= '</button>';
                }
            }
        }

        $out .= '    </div>';
        $out .= '  </div>';
        $out .= '</div>';
    }

    if ($showFile) {
        $fileContainerClass = $containerClass . '_file';

        // The document section can target a directory different from the photo subDir
        // (e.g. the linked-files folder of a related object). It also forwards extra
        // POST data so the host action can resolve/create that object on upload.
        $fileSubDir = isset($options['file_sub_dir']) ? $options['file_sub_dir'] : $subDir;
        $fileData   = isset($options['file_upload_data']) && is_array($options['file_upload_data']) ? $options['file_upload_data'] : [];

        $fileUploadDir = !empty($conf->$moduleNameLowerCase->dir_output)
            ? $conf->$moduleNameLowerCase->dir_output
            : $conf->ecm->dir_output . '/' . $moduleNameLowerCase;
        if (!empty($fileSubDir)) {
            $fileUploadDir .= '/' . $fileSubDir;
        }

        $documentFiles = [];
        if (!empty($fileSubDir) && dol_is_dir($fileUploadDir)) {
            $documentFiles = dol_dir_list($fileUploadDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'date', SORT_DESC);
        }

        $hasFiles    = count($documentFiles) > 0;
        $fileBlockId = $idPrefix . 'master-media-row-container-file';
        $fileModalId = $idPrefix . 'files-modal';

        // Inline part: upload button + a compact count badge that opens the files modal
        $out .= '<div class="linked-medias medias ' . dol_escape_htmltag($fileContainerClass) . '" id="' . $fileBlockId . '">';
        $out .= '  <div class="fast-upload-options" data-from-type="' . dol_escape_htmltag($moduleNameLowerCase) . '" data-from-subtype="' . dol_escape_htmltag($fileContainerClass) . '" data-from-subdir="' . dol_escape_htmltag($fileSubDir) . '" data-from-extra="' . dol_escape_htmltag(json_encode($fileData)) . '" data-prefix="' . dol_escape_htmltag($prefix) . '" data-rights="' . dol_escape_htmltag($rightString) . '"></div>';
        $out .= '  <div class="saturne-media-upload-block saturne-media-upload-block-file" data-module="' . dol_escape_htmltag($moduleNameLowerCase) . '" data-subdir="' . dol_escape_htmltag($fileSubDir) . '">';

        if ($showUpload) {
            $out .= '    <label for="' . $idPrefix . 'upload-file" class="saturne-upload-label saturne-upload-label-file" title="' . dol_escape_htmltag($langs->trans('AddFile')) . '">';
            $out .= '      <i class="fas fa-paperclip"></i>';
            // Listing document types keeps the camera out of the mobile file picker — an input
            // without accept offers every source, camera included. A page may widen it (videos...)
            $fileAccept = isset($options['file_accept']) ? (string) $options['file_accept'] : '.pdf,.doc,.docx,.odt,.xls,.xlsx,.ods,.ppt,.pptx,.odp,.csv,.txt,.rtf,.zip,.rar,.7z,.eml,.msg';
            $out .= '      <input type="file" id="' . $idPrefix . 'upload-file" class="saturne-file-upload" name="userfile[]" accept="' . dol_escape_htmltag($fileAccept) . '" multiple>';
            $out .= '    </label>';
        }

        if ($hasFiles) {
            $out .= '    <div class="saturne-open-files-library" data-modal-id="' . $fileModalId . '" title="' . dol_escape_htmltag($langs->trans('Files')) . '">';
            $out .= '      <i class="fas fa-folder-open"></i>';
            $out .= '      <span class="saturne-media-count-badge">' . count($documentFiles) . '</span>';
            $out .= '    </div>';
        }

        $out .= '  </div>';
        $out .= '</div>';

        // Files modal (always rendered so it can be refreshed in place after upload/delete)
        $out .= '<div class="wpeo-modal saturne-files-modal" id="' . $fileModalId . '" data-block-id="' . dol_escape_htmltag($fileBlockId) . '" data-module="' . dol_escape_htmltag($moduleNameLowerCase) . '" data-subdir="' . dol_escape_htmltag($fileSubDir) . '">';
        $out .= '  <div class="modal-container modal-flex">';
        $out .= '    <div class="modal-header">';
        $out .= '      <span class="modal-title">' . $langs->trans('Files') . '</span>';
        $out .= '      <span class="modal-close"><i class="fas fa-times"></i></span>';
        $out .= '    </div>';
        $out .= '    <div class="modal-content">';

        if ($hasFiles) {
            $out .= '<div class="saturne-files-library-content">';
            foreach ($documentFiles as $file) {
                if (!empty($conf->$moduleNameLowerCase->dir_output)) {
                    $fUrl = DOL_URL_ROOT . '/document.php?modulepart=' . urlencode($moduleNameLowerCase) . '&entity=' . $conf->entity . '&file=' . urlencode($fileSubDir . '/' . $file['name']);
                } else {
                    $fUrl = DOL_URL_ROOT . '/document.php?modulepart=ecm&entity=' . $conf->entity . '&file=' . urlencode($moduleNameLowerCase . '/' . $fileSubDir . '/' . $file['name']);
                }
                $fNameHtml = dol_escape_htmltag($file['name']);
                $fUrlHtml  = dol_escape_htmltag($fUrl);

                $out .= '<div class="saturne-file-item">';
                $out .= '  <a class="saturne-file-link" href="' . $fUrlHtml . '" target="_blank" title="' . $fNameHtml . '"><i class="fas fa-file"></i><span class="saturne-file-name">' . $fNameHtml . '</span></a>';
                if ($showUpload) {
                    $out .= '  <button type="button" class="saturne-file-delete" data-filename="' . $fNameHtml . '"><i class="fas fa-trash-alt"></i></button>';
                }
                $out .= '</div>';
            }
            $out .= '</div>';
        } else {
            $out .= '<p class="saturne-no-files">' . $langs->trans('NoFile') . '</p>';
        }

        $out .= '    </div>';
        $out .= '  </div>';
        $out .= '</div>';
    }

    if ($showAudio) {
        $audioContainerClass = $containerClass . '_audio';

        $audioFiles = [];
        if (dol_is_dir($uploadDir)) {
            $filearray = dol_dir_list($uploadDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'date', SORT_DESC);
            foreach ($filearray as $file) {
                if (saturne_is_audio_file($file['name'])) {
                    $audioFiles[] = $file;
                }
            }
        }

        $hasAudio      = count($audioFiles) > 0;
        $latestUrlHtml = '';
        if ($hasAudio) {
            $latestFile = $audioFiles[0];
            if (!empty($conf->$moduleNameLowerCase->dir_output)) {
                $latestUrlHtml = dol_escape_htmltag(DOL_URL_ROOT . '/document.php?modulepart=' . urlencode($moduleNameLowerCase) . '&entity=' . $conf->entity . '&file=' . urlencode($subDir . '/' . $latestFile['name']));
            } else {
                $latestUrlHtml = dol_escape_htmltag(DOL_URL_ROOT . '/document.php?modulepart=ecm&entity=' . $conf->entity . '&file=' . urlencode($moduleNameLowerCase . '/' . $subDir . '/' . $latestFile['name']));
            }
        }

        $disabled = $hasAudio ? '' : ' disabled';

        $out .= '<div class="linked-medias medias ' . dol_escape_htmltag($audioContainerClass) . '" id="' . $idPrefix . 'master-media-row-container-audio">';
        $out .= '  <div class="fast-upload-options" data-from-type="' . dol_escape_htmltag($moduleNameLowerCase) . '" data-from-subtype="' . dol_escape_htmltag($audioContainerClass) . '" data-from-subdir="' . dol_escape_htmltag($subDir) . '" data-prefix="' . dol_escape_htmltag($prefix) . '" data-rights="' . dol_escape_htmltag($rightString) . '"></div>';
        $out .= '  <div class="saturne-audio-controls">';

        $out .= '    <button type="button" class="saturne-media-btn saturne-start-recording" id="' . $idPrefix . 'start-recording">';
        $out .= '      <i class="fas fa-microphone"></i>';
        $out .= '    </button>';

        $out .= '    <div class="saturne-play-recording-wrapper">';
        $out .= '      <button type="button" class="saturne-media-btn saturne-play-recording" id="' . $idPrefix . 'play-recording" data-url="' . $latestUrlHtml . '"' . $disabled . '>';
        $out .= '        <i class="fas fa-play"></i>';
        $out .= '      </button>';
        if ($hasAudio) {
            $out .= '      <span class="saturne-audio-badge saturne-open-audio-library">' . count($audioFiles) . '</span>';
        }
        $out .= '      <button type="button" class="saturne-delete-recording" id="' . $idPrefix . 'delete-recording">';
        $out .= '        <i class="fas fa-times"></i>';
        $out .= '      </button>';
        $out .= '    </div>';

        $out .= '    <div id="' . $idPrefix . 'recording-indicator" class="blinking recording-indicator saturne-recording-indicator" data-label-upload="' . dol_escape_htmltag($langs->trans('UploadInProgress')) . '" data-label-recording="' . dol_escape_htmltag($langs->trans('Recording')) . '">' . $langs->trans('Recording') . '</div>';

        $out .= '  </div>';

        $out .= '</div>';

        if ($showGallery) {
            $blockId = $idPrefix . 'master-media-row-container-audio';
            $out .= '<div class="wpeo-modal saturne-audio-library-modal" id="' . $idPrefix . 'audio-library-modal"'
                . ' data-block-id="' . dol_escape_htmltag($blockId) . '"'
                . ' data-module="' . dol_escape_htmltag($moduleNameLowerCase) . '"'
                . ' data-subdir="' . dol_escape_htmltag($subDir) . '"'
                . '>';
            $out .= '  <div class="modal-container modal-flex">';
            $out .= '    <div class="modal-header">';
            $out .= '      <span class="modal-title">' . $langs->trans('AudioLibrary') . '</span>';
            $out .= '      <span class="modal-close"><i class="fas fa-times"></i></span>';
            $out .= '    </div>';
            $out .= '    <div class="modal-content">';

            if ($hasAudio) {
                $out .= '<div class="saturne-audio-library-content">';
                foreach ($audioFiles as $file) {
                    if (!empty($conf->$moduleNameLowerCase->dir_output)) {
                        $fUrl = DOL_URL_ROOT . '/document.php?modulepart=' . urlencode($moduleNameLowerCase) . '&entity=' . $conf->entity . '&file=' . urlencode($subDir . '/' . $file['name']);
                    } else {
                        $fUrl = DOL_URL_ROOT . '/document.php?modulepart=ecm&entity=' . $conf->entity . '&file=' . urlencode($moduleNameLowerCase . '/' . $subDir . '/' . $file['name']);
                    }
                    $fNameHtml = dol_escape_htmltag($file['name']);
                    $fUrlHtml  = dol_escape_htmltag($fUrl);
                    $fileDate  = dol_print_date($file['date'], 'dayhour');

                    $out .= '<div class="saturne-audio-item">';
                    $out .= '  <audio controls src="' . $fUrlHtml . '"></audio>';
                    $out .= '  <span class="saturne-audio-date" title="' . $fNameHtml . '">' . $fileDate . '</span>';
                    $out .= '  <button type="button" class="saturne-delete-media-icon" data-filename="' . $fNameHtml . '"><i class="fas fa-trash-alt"></i></button>';
                    $out .= '</div>';
                }
                $out .= '</div>';
            } else {
                $out .= '<p class="saturne-no-audio">' . $langs->trans('NoAudioRecording') . '</p>';
            }

            $out .= '    </div>';
            $out .= '  </div>';
            $out .= '</div>';
        }
    }

    return $out;
}

/**
 * Token d'upload isolé par utilisateur et par contexte (Pour Développeurs)
 *
 * Génère ou récupère un token unique lié à la session PHP et à un contexte
 * métier. Ce token sert de sous-dossier d'upload pour isoler les fichiers
 * de chaque utilisateur — même si plusieurs personnes ouvrent la même page
 * simultanément, leurs uploads ne se mélangent pas. Le token survit au F5.
 *
 * Structure des dossiers générée :
 *   uploads/medias/{token}/   ← propre à l'utilisateur + contexte
 *
 * Usage complet (formulaire → sauvegarde) :
 *   // 1. Dans la vue — générer le token et passer le sous-dossier au bloc média
 *   $context = $object->element . '_' . $object->id . '_photos';
 *   $subDir  = 'photos/' . saturne_get_upload_token($context);
 *   print saturne_render_media_block('mymodule', $subDir, '', 'mymodule,write');
 *
 *   // 2. Après F5 — le même token est retrouvé automatiquement depuis $_SESSION
 *
 *   // 3. À la sauvegarde — lire les fichiers puis invalider le token
 *   foreach (saturne_get_media_files('mymodule', $subDir) as $file) {
 *       dol_move($file['fullname'], $finalDir . '/' . $file['name']);
 *   }
 *   saturne_invalidate_upload_token($context, 'mymodule', 'photos');
 *
 * @param  string $context Identifiant unique du contexte d'upload, ex: 'inspection_42_photos'
 * @return string          Token hexadécimal de 64 caractères, stable pour la durée de la session
 */
function saturne_get_upload_token(string $context): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['saturne_upload_tokens'][$context])) {
        $_SESSION['saturne_upload_tokens'][$context] = bin2hex(random_bytes(32));
    }

    return $_SESSION['saturne_upload_tokens'][$context];
}

/**
 * Suppression du token d'upload et nettoyage du dossier temporaire (Pour Développeurs)
 *
 * À appeler après avoir déplacé les fichiers uploadés vers leur emplacement
 * définitif. Supprime le token de la session et efface le dossier temporaire
 * associé pour éviter l'accumulation de fichiers orphelins sur le serveur.
 *
 * Usage exemple :
 *   // Après sauvegarde de l'objet, nettoyer le token et le dossier temporaire
 *   saturne_invalidate_upload_token('inspection_42_photos', 'mymodule', 'photos');
 *
 *   // Sans suppression de dossier (token seul) :
 *   saturne_invalidate_upload_token('inspection_42_photos');
 *
 * @param  string $context      Même identifiant de contexte que celui passé à saturne_get_upload_token()
 * @param  string $moduleName   Nom du module, utilisé pour résoudre le chemin de base des uploads
 * @param  string $subDirPrefix Préfixe du sous-dossier avant le token, ex: 'photos', 'medias'
 * @return void
 */
function saturne_invalidate_upload_token(string $context, string $moduleName = '', string $subDirPrefix = ''): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['saturne_upload_tokens'][$context])) {
        return;
    }

    $token = $_SESSION['saturne_upload_tokens'][$context];

    if (!empty($moduleName) && !empty($subDirPrefix)) {
        global $conf;

        $moduleNameLowerCase = dol_strtolower($moduleName);
        $uploadBase          = !empty($conf->$moduleNameLowerCase->dir_output)
            ? $conf->$moduleNameLowerCase->dir_output
            : $conf->ecm->dir_output . '/' . $moduleNameLowerCase;

        $tokenDir = $uploadBase . '/' . $subDirPrefix . '/' . $token;
        if (dol_is_dir($tokenDir)) {
            dol_delete_dir_recursive($tokenDir);
        }
    }

    unset($_SESSION['saturne_upload_tokens'][$context]);
}

/**
 * Récupération backend des fichiers uploadés — images et/ou audios (Pour Développeurs)
 *
 * Retourne la liste des fichiers présents dans un dossier d'upload sans aucun
 * rendu HTML. Partage la même signature que saturne_render_media_block() pour
 * pouvoir être appelé avec les mêmes arguments. Chaque entrée du tableau retourné
 * contient : name, fullname, path, url, date, size, type ('image'|'audio').
 *
 * Usage exemple :
 *   // Récupérer tous les médias (images + audios)
 *   $files = saturne_get_media_files('mymodule', 'photos');
 *
 *   // Images uniquement
 *   $files = saturne_get_media_files('mymodule', 'photos', '', '', ['type' => 'image']);
 *
 *   // Audios uniquement, du plus ancien au plus récent
 *   $files = saturne_get_media_files('mymodule', 'photos', '', '', ['type' => 'audio', 'sort_order' => 'asc']);
 *
 * @param  string $moduleName   Module name (e.g. 'saturne', 'digiquali')
 * @param  string $subDir       Sub-directory under module dir_output (e.g. 'photos', 'test_medias')
 * @param  string $prefix       Unused — kept for signature parity with saturne_render_media_block()
 * @param  string $rightString  Unused — kept for signature parity with saturne_render_media_block()
 * @param  array  $options      Retrieval options:
 *                                - type        (string, default '')      Filter: 'image', 'audio', or '' for both
 *                                - sort_field  (string, default 'date')  Sort field among dol_dir_list keys
 *                                - sort_order  (string, default 'desc')  'asc' or 'desc'
 * @return array<int, array{name: string, fullname: string, path: string, url: string, date: int, size: int, type: string}>
 */
function saturne_get_media_files(string $moduleName, string $subDir = '', string $prefix = '', string $rightString = '', array $options = []): array
{
    global $conf;

    // Kept for signature parity with saturne_render_media_block(), not used here.
    unset($prefix, $rightString);

    $type      = $options['type']       ?? '';
    $sortField = $options['sort_field'] ?? 'date';
    $sortOrder = $options['sort_order'] ?? 'desc';

    $moduleNameLowerCase = dol_strtolower($moduleName);

    $uploadDir = !empty($conf->$moduleNameLowerCase->dir_output)
        ? $conf->$moduleNameLowerCase->dir_output
        : $conf->ecm->dir_output . '/' . $moduleNameLowerCase;

    if (!empty($subDir)) {
        $uploadDir .= '/' . $subDir;
    }

    if (!dol_is_dir($uploadDir)) {
        return [];
    }

    $rawFiles = dol_dir_list($uploadDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', $sortField, (strtolower($sortOrder) == 'desc' ? SORT_DESC : SORT_ASC));

    $result = [];

    foreach ($rawFiles as $file) {
        $fileName  = $file['name'];
        $mediaType = '';

        if (image_format_supported($fileName) >= 0) {
            $mediaType = 'image';
        } elseif (saturne_is_audio_file($fileName)) {
            $mediaType = 'audio';
        }

        if (empty($mediaType)) {
            continue;
        }

        if (!empty($type) && $mediaType !== $type) {
            continue;
        }

        if (!empty($conf->$moduleNameLowerCase->dir_output)) {
            $url = DOL_URL_ROOT . '/document.php?modulepart=' . urlencode($moduleNameLowerCase) . '&entity=' . $conf->entity . '&file=' . urlencode($subDir . '/' . $fileName);
        } else {
            $url = DOL_URL_ROOT . '/document.php?modulepart=ecm&entity=' . $conf->entity . '&file=' . urlencode($moduleNameLowerCase . '/' . $subDir . '/' . $fileName);
        }

        $result[] = [
            'name'     => $fileName,
            'fullname' => $file['fullname'],
            'path'     => $file['path'],
            'url'      => $url,
            'date'     => (int) $file['date'],
            'size'     => (int) $file['size'],
            'type'     => $mediaType,
        ];
    }

    return $result;
}

function saturne_show_media_buttons(): string
{
    global $object, $onPhone;

    if (empty($object) || !is_object($object)) {
        return '';
    }

    $fastUploadImprovement = getDolGlobalInt('SATURNE_USE_FAST_UPLOAD_IMPROVEMENT') ? '-improvement' : '';

    // Define the output HTML
    $output = <<<HTML
    <div class="add-medias">
        <input type="hidden" class="fast-upload-options" data-from-subtype="photo" data-from-subdir="photos" />
        <input type="hidden" class="favorite-photo" id="photo" name="photo" value="<?php echo $object->photo ?>" />
        <label>
            <button class="wpeo-button button-square-40">
                <span class="fas fa-camera" aria-hidden="true"></span><span class="button-add fas fa-plus-circle" aria-hidden="true"></span>
            </button>
            <input type="file" class="fast-upload{$fastUploadImprovement}" id="fast-upload-photo-default" name="userfile[]" capture="environment" accept="image/*" hidden multiple />
        </label>
        <label>
            <button class="wpeo-button button-square-40 modal-open">
                <input type="hidden" class="modal-options" data-modal-to-open="media_gallery" data-from-id="<?php echo $object->id ?>" data-from-type="control" data-from-subtype="photo" data-from-subdir="photos" />
                <span class="fas fa-folder-open"></span><span class="fas fa-plus-circle button-add"></span>
            </button>
        </label>
    </div>
    HTML;

    return $output;
}
