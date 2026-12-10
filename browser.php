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
 * Lists the core tables grouped by the core subsystem that owns them, with any left over.
 *
 * @package    tool_erdiagram
 * @copyright  Catalyst IT 2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('toolerdiagrambrowser');

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/admin/tool/erdiagram/browser.php');

$table = new html_table();
$table->attributes['class'] = 'generaltable tool_erdiagram-browser';
$table->head = [
    get_string('subsystem', 'tool_erdiagram'),
    get_string('tables', 'tool_erdiagram'),
];
foreach (tool_erdiagram\subsystems::get_tables() as $subsystem => $names) {
    $url = new moodle_url('/admin/tool/erdiagram/', ['pluginfolder' => '', 'subsystem' => $subsystem, 'fieldnames' => 1]);
    $label = $subsystem === tool_erdiagram\subsystems::LEFTOVERS ? get_string('leftovers', 'tool_erdiagram') : $subsystem;
    $list = $names ? html_writer::alist($names, ['class' => 'tool_erdiagram-tables']) : get_string('none');
    $colours = tool_erdiagram\subsystems::get_colours($subsystem);
    $cell1 = new html_table_cell(html_writer::link($url, $label) . ' (' . count($names) . ')');
    $cell1->style = "background-color: {$colours['pastel']}; border-left: 6px solid {$colours['strong']};";
    $table->data[] = [$cell1, $list];
}

echo $OUTPUT->header();
echo tool_erdiagram\tabs::render('browser');
echo html_writer::table($table);
echo $OUTPUT->footer();
