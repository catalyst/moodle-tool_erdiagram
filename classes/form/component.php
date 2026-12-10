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

namespace tool_erdiagram\form;

use moodleform;

/**
 * Plugin strings are defined here.
 *
 * @package     tool_erdiagram
 * @category    string
 * @author      Marcus Green
 * @copyright   Catalyst IT 2023
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class component extends moodleform {
    /**
     * Form definition
     */
    protected function definition() {
        global $CFG;
        $mform = $this->_form;
        $mform->addElement('text', 'pluginfolder', get_string('pluginfolder', 'tool_erdiagram'));

        $mform->setDefault('pluginfolder', 'mod/book');
        $mform->addHelpButton('pluginfolder', 'pluginfolder', 'tool_erdiagram');
        $mform->setType('pluginfolder', PARAM_TEXT);

        $options = ['' => get_string('choosedots')];
        foreach (array_keys(\tool_erdiagram\subsystems::get_tables()) as $subsystem) {
            $options[$subsystem] = $subsystem === \tool_erdiagram\subsystems::LEFTOVERS
                ? get_string('leftovers', 'tool_erdiagram')
                : $subsystem;
        }
        $mform->addElement('select', 'subsystem', get_string('subsystem', 'tool_erdiagram'), $options);
        $mform->addHelpButton('subsystem', 'subsystem', 'tool_erdiagram');
        $mform->setType('subsystem', PARAM_ALPHANUMEXT);

        $mform->addElement('advcheckbox', 'fieldnames', 'Field Names');
        $mform->setType('fieldnames', PARAM_BOOL);

        $mform->addElement('textarea', 'exclude', get_string('excludetables', 'tool_erdiagram'), ['rows' => 3, 'cols' => 40]);
        $mform->setType('exclude', PARAM_TEXT);
        $mform->addHelpButton('exclude', 'excludetables', 'tool_erdiagram');

        // Unnamed so the button is not included in the GET url.
        $submit = $mform->addElement('submit', 'submitbutton', get_string('submit'));
        $submit->updateAttributes(['name' => '']);
    }

    /**
     * Remove the sesskey and submission marker so the GET url is bookmarkable.
     */
    public function after_definition() {
        $this->_form->removeElement('sesskey');
        $this->_form->removeElement('_qf__' . $this->_formname);
    }
}
