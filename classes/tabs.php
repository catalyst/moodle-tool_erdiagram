<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace tool_erdiagram;

/**
 * Tabs for jumping between the plugin pages.
 *
 * @package     tool_erdiagram
 * @copyright   Catalyst IT 2026
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tabs {
    /**
     * Render the page tabs.
     *
     * @param string $current Id of the active tab, 'diagram', 'browser' or 'plugins'.
     * @return string
     */
    public static function render(string $current): string {
        global $OUTPUT;

        $diagramurl = new \moodle_url('/admin/tool/erdiagram/');
        $browserurl = new \moodle_url('/admin/tool/erdiagram/browser.php');
        $pluginsurl = new \moodle_url('/admin/tool/erdiagram/plugins.php');
        $tabs = [
            new \tabobject('diagram', $diagramurl, get_string('diagram', 'tool_erdiagram')),
            new \tabobject('browser', $browserurl, get_string('browser', 'tool_erdiagram')),
            new \tabobject('plugins', $pluginsurl, get_string('plugins', 'tool_erdiagram')),
        ];
        return $OUTPUT->tabtree($tabs, $current);
    }
}
