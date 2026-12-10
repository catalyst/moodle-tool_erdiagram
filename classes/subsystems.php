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
 * Maps the core tables to the core subsystem that owns them.
 *
 * @package     tool_erdiagram
 * @copyright   Catalyst IT 2026
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subsystems {
    /** @var string Key used for core tables that no subsystem claims. */
    public const LEFTOVERS = '_leftovers';

    /**
     * Get the core tables grouped by subsystem.
     *
     * @return string[][] Sorted subsystem => sorted table names, with the unclaimed tables last under LEFTOVERS.
     */
    public static function get_tables(): array {
        global $CFG;
        require_once($CFG->libdir . '/xmldb/xmldb_file.php');

        $xmldbfile = new \xmldb_file($CFG->dirroot . '/lib/db/install.xml');
        $xmldbfile->loadXMLStructure();
        $tables = array_map(fn($table) => $table->getName(), $xmldbfile->getStructure()->getTables());

        // The longest subsystem name wins when several match a table.
        $subsystems = array_keys(array_filter(\core_component::get_core_subsystems()));
        usort($subsystems, fn($a, $b) => strlen($b) <=> strlen($a));

        $mapped = [];
        $leftovers = [];
        foreach ($tables as $tablename) {
            $owner = null;
            foreach ($subsystems as $subsystem) {
                if ($tablename === $subsystem || strpos($tablename, $subsystem . '_') === 0) {
                    $owner = $subsystem;
                    break;
                }
            }
            if ($owner === null) {
                $leftovers[] = $tablename;
            } else {
                $mapped[$owner][] = $tablename;
            }
        }

        ksort($mapped);
        $mapped[self::LEFTOVERS] = $leftovers;
        return array_map(function (array $names) {
            sort($names);
            return $names;
        }, $mapped);
    }
}
