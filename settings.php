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

/**
 * Link to ER diagram
 *
 * @package    tool_erdiagram
 * @author     Brendan Heywoods (brendan@catalyst-au.net)
 * @copyright  2023 Catalyst IT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

if ($hassiteconfig) {
    $ADMIN->add('development', new admin_category('toolerdiagramcat', get_string('pluginname', 'tool_erdiagram')));
    $ADMIN->add('toolerdiagramcat', new admin_externalpage(
        'toolerdiagram',
        get_string('diagram', 'tool_erdiagram'),
        "$CFG->wwwroot/$CFG->admin/tool/erdiagram/"
    ));
    $ADMIN->add('toolerdiagramcat', new admin_externalpage(
        'toolerdiagrambrowser',
        get_string('browser', 'tool_erdiagram'),
        "$CFG->wwwroot/$CFG->admin/tool/erdiagram/browser.php"
    ), 'toolerdiagram');
    $ADMIN->add('toolerdiagramcat', new admin_externalpage(
        'toolerdiagramplugins',
        get_string('plugins', 'tool_erdiagram'),
        "$CFG->wwwroot/$CFG->admin/tool/erdiagram/plugins.php"
    ));
}
