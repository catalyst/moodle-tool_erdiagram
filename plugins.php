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
 * Lists the core plugins grouped by plugin type, linking each to its diagram.
 *
 * @package    tool_erdiagram
 * @copyright  Catalyst IT 2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->libdir . '/xmldb/xmldb_file.php');

admin_externalpage_setup('toolerdiagramplugins');

$PAGE->set_context(context_system::instance());
$PAGE->set_url('/admin/tool/erdiagram/plugins.php');

$table = new html_table();
$table->attributes['class'] = 'generaltable tool_erdiagram-browser';
$table->head = [
    get_string('plugintype', 'tool_erdiagram'),
    get_string('plugins', 'tool_erdiagram'),
];
$pluginman = core_plugin_manager::instance();
$types = core_component::get_plugin_types();
ksort($types);
foreach ($types as $type => $typedir) {
    $standard = $pluginman->standard_plugins_list($type) ?: [];
    $items = [];
    $plugins = core_component::get_plugin_list($type);
    ksort($plugins);
    foreach ($plugins as $name => $dir) {
        if (!in_array($name, $standard)) {
            continue;
        }
        $label = $type . '_' . $name;
        if (is_readable("$dir/db/install.xml")) {
            $url = new moodle_url('/admin/tool/erdiagram/', ['plugin' => $label, 'fieldnames' => 1]);
            $xmldbfile = new xmldb_file("$dir/db/install.xml");
            $xmldbfile->loadXMLStructure();
            $count = count($xmldbfile->getStructure()->getTables());
            $items[] = html_writer::link($url, $label) . " ($count)";
        } else {
            $items[] = html_writer::span($label, 'dimmed_text');
        }
    }
    if (!$items) {
        continue;
    }
    $colours = tool_erdiagram\subsystems::get_type_colours($type);
    $cell1 = new html_table_cell($type . ' (' . count($items) . ')');
    $cell1->style = "background-color: {$colours['pastel']}; border-left: 6px solid {$colours['strong']};";
    $table->data[] = [$cell1, html_writer::alist($items, ['class' => 'tool_erdiagram-tables'])];
}

echo $OUTPUT->header();
echo tool_erdiagram\tabs::render('plugins');
echo html_writer::table($table);
echo $OUTPUT->footer();
