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
 * \file    lib/pagination.lib.php
 * \ingroup saturne
 * \brief   Library files with common functions for Saturne Pagination
 */

/**
 * Load array of pages to display
 *
 * @param  float      $pagesCounter Number of pages
 * @param  array|null $pageArray    Array with all available pages
 * @param  int|null   $offset       Selected page
 * @return array      $page_array   Pages number array
 */
function saturne_load_pagination(float $pagesCounter, ?array $pageArray, ?int $offset): array
{
    if (empty($pageArray)) {
        $offset      = $offset ?: 1;
        $pageArray[] = '<i class="fas fa-arrow-left"></i>';

        if ($pagesCounter > 4) {
            if ($offset > 2) {
                $pageArray[] = '...';
            }

            if ($offset == 1) {
                $pageArray[] = $offset;
                $pageArray[] = $offset + 1;
                $pageArray[] = $offset + 2;
                $pageArray[] = $offset + 3;
            } elseif ($offset > 1 && $offset < $pagesCounter) {
                if ($offset == $pagesCounter - 1) {
                    $pageArray[] = $offset - 2;
                }
                $pageArray[] = $offset - 1;
                $pageArray[] = $offset;
                $pageArray[] = $offset + 1;
                if ($offset == 2) {
                    $pageArray[] = $offset + 2;
                }
            } elseif ($offset == $pagesCounter) {
                $pageArray[] = $offset - 3;
                $pageArray[] = $offset - 2;
                $pageArray[] = $offset - 1;
                $pageArray[] = $offset;
            }

            if ($pagesCounter > 3 && $offset < $pagesCounter - 1) {
                $pageArray[] = '...';
            }
        } else {
            for ($i = 1; $i <= $pagesCounter; $i++) {
                $pageArray[] = $i;
            }
        }

        $pageArray[] = '<i class="fas fa-arrow-right"></i>';
    }

    return $pageArray;
}

/**
 * Show pages based on loaded pages array
 *
 * @param  float      $pagesCounter Number of pages
 * @param  array|null $pageArray    Array with all available pages
 * @param  int|null   $offset       Selected page
 * @return string     $return       Pages html content
 */
function saturne_show_pagination(float $pagesCounter, ?array $pageArray, ?int $offset): string
{
    $offset = $offset ?: 1;
    $return = '<ul class="wpeo-pagination">';
    $return .= '<input hidden id="pagesCounter" value="' . ($pagesCounter) . '">';
    $return .= '<input hidden id="containerToRefresh" value="media_gallery">';
    $return .= '<input hidden id="currentOffset" value="' . ($offset ?: 1) . '">';

    foreach ($pageArray as $pageNumber) {
        $return .= '<li class="pagination-element ' . ($pageNumber == $offset ? 'pagination-current' : ($pageNumber == 1 && !$offset ? 'pagination-current' : '')) . '">';
        if ($pageNumber == '...') {
            $return .= '<span>' . $pageNumber . '</span>';
        } elseif ($pageNumber == '<i class="fas fa-arrow-left"></i>') {
            $return .= '<a class="select-page arrow arrow-left" value="' . max(($offset - 1), 1) . '"><i class="fas fa-arrow-left"></i></a>';
        } elseif ($pageNumber == '<i class="fas fa-arrow-right"></i>') {
            $return .= '<a class="select-page arrow arrow-right" value="' . min(($offset + 1), $pagesCounter) . '"><i class="fas fa-arrow-right"></i></a>';
        } else {
            $return .= '<a class="select-page" value="' . $pageNumber . '">' . $pageNumber . '</a>';
        }

        $return .= '</li>';
    }

    $return .= '</ul>';
    return $return;
}

/**
 * Print the navigation of a list under it too, so that a long list is browsed without going back up to its title
 *
 * Only the pages and their arrows: the number of lines per page stays in the title bar, its combo box twice in the same
 * form would post two values. The pages are links for the same reason, rather than the page field of the title bar
 *
 * @param  int        $page             Page shown, from 0
 * @param  string     $param            Parameters of the links of the list, urlencoded, without sortfield and sortorder
 * @param  string     $sortfield        Field the list is sorted on
 * @param  string     $sortorder        Order of the sort
 * @param  int        $num              Lines read by the request of the list, which asks for its limit + 1
 * @param  int|string $nbTotalOfRecords Lines of all the pages, negative or not, '' when unknown
 * @param  int        $limit            Lines per page, 0 without limit
 * @return void
 */
function saturne_print_list_bottom_navigation(int $page, string $param, string $sortfield, string $sortorder, int $num, $nbTotalOfRecords, int $limit): void
{
    // A list that holds on one page has nothing to browse
    if ($limit <= 0 || ($page <= 0 && $num <= $limit)) {
        return;
    }

    // A negative total gives the number of pages without printing it again, the title bar already does
    $total = (is_numeric($nbTotalOfRecords) && (int) $nbTotalOfRecords != 0) ? -abs((int) $nbTotalOfRecords) : '';

    print '<div class="saturne-list-bottom-navigation">';
    print_barre_liste('', $page, $_SERVER['PHP_SELF'], $param, $sortfield, $sortorder, '', $num, $total, '', 0, '', '', $limit, -1);
    print '</div>';
}
