# Changelog

## [2026121008] - 2026-12-11

### Changed

- Improve implied link detection to find plural tables and tables in the same namespace, such as course_categories for the category column of course_request.
- Draw tables of other plugins that a plugin diagram refers to in a cluster for that plugin, such as mod_assign for assign_grades.
- Use the right table name prefix for implied links in all plugin types, not only modules.

### Removed

- Remove the unused mermaid.js.

### Fixed

- Escape the Graphviz error message and close its pipes on failure.
- Use a language string for the Field names label.

## [2026121007] - 2026-12-11

### Changed

- Add a screenshot to the README.

## [2026121006] - 2026-12-10

### Removed

- Remove the Diagram and Source tabs around the diagram, and the template that rendered them.

### Added

- Add Subsystems and Plugins pages, with tabs and an admin menu category, listing core tables by owning subsystem and core plugins by type, each linking to its diagram.
- Diagram a core subsystem, or several at once, each in its own coloured cluster, and diagram a plugin by component name using the plugin parameter, with its own colours.
- Show field names in diagrams by default.
- Add a table names field to focus on tables and the tables linked to them, with clickable table names and subsystem titles.
- Improve implied link detection and link to core tables outside the diagram.

## [2026121005] - 2026-12-10

### Fixed

- Fix the README CI badge showing "no status" by using the workflow file badge URL.

## [2026121004] - 2026-12-10

### Changed

- Use smaller open arrowheads so converging edges read as one.

## [2026121003] - 2026-12-10

### Changed

- Skip the Moodle Marketplace release in CI.

## [2026121002] - 2026-12-10

### Fixed

- Fix `dot` failing on implied links when field names are hidden.

## [2026121001] - 2026-12-10

### Added

- Add a null privacy provider.
- Add PHPUnit tests for the diagram generator.

### Fixed

- Fix CodeSniffer errors and datetime fields being drawn as text.
- Fix the README CI badge branch.

### Changed

- Fork the MOODLE_405_STABLE branch supporting Moodle 4.5 and above.
