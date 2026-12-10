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
 * Form to choose what to diagram.
 *
 * @package     tool_erdiagram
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
        $mform->addElement('text', 'plugin', get_string('plugin', 'tool_erdiagram'));

        $mform->setDefault('plugin', 'mod_book');
        $mform->addHelpButton('plugin', 'plugin', 'tool_erdiagram');
        $mform->setType('plugin', PARAM_TEXT);

        $mform->addElement('textarea', 'subsystem', get_string('subsystem', 'tool_erdiagram'), ['rows' => 2, 'cols' => 40]);
        $mform->addHelpButton('subsystem', 'subsystem', 'tool_erdiagram');
        $mform->setType('subsystem', PARAM_TEXT);

        $mform->addElement('textarea', 'tablenames', get_string('tablenames', 'tool_erdiagram'), ['rows' => 2, 'cols' => 40]);
        $mform->addHelpButton('tablenames', 'tablenames', 'tool_erdiagram');
        $mform->setType('tablenames', PARAM_TEXT);

        $mform->addElement('advcheckbox', 'fieldnames', get_string('fieldnames', 'tool_erdiagram'));
        $mform->setType('fieldnames', PARAM_BOOL);
        $mform->setDefault('fieldnames', 1);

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
