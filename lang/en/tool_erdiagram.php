<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Plugin strings are defined here.
 *
 * @package     tool_erdiagram
 * @category    string
 * @author      Marcus Green
 * @copyright   Catalyst IT 2023
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['browser'] = 'Subsystem browser';
$string['diagram'] = 'Diagram';
$string['excludetables'] = 'Exclude tables';
$string['excludetables_help'] = 'A comma or line break separated list of searches. Any table whose name contains one of these is left out of the diagram, along with links to it.';
$string['leftovers'] = 'Left overs';
$string['pluginfolder']   = 'Plugin folder';
$string['pluginfolder_help'] = 'Path to single plugin e.g. mod/label. Leave empty to diagram a core subsystem instead.';
$string['pluginname'] = 'DB Entity Relationship Diagrams';
$string['privacy:metadata'] = 'The DB Entity Relationship Diagrams plugin does not store any personal data.';
$string['subsystem'] = 'Subsystem';
$string['subsystem_help'] = 'Only used when the plugin folder is empty. Diagrams the core tables that belong to these subsystems, one subsystem name per line, with links to tables in other subsystems. Use _leftovers for the tables not in any subsystem.';
$string['subsystemlabel'] = 'Subsystem: {$a}';
$string['tablenames'] = 'Table names';
$string['tablenames_help'] = 'Only show these tables, one per line, plus the other tables they link to. Click a table name in the diagram to focus on it, and click it again to remove the focus.';
$string['tables'] = 'Tables';
