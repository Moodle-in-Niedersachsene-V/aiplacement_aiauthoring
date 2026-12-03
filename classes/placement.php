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

namespace aiplacement_aiauthoring;

/**
 * AI placement for the authoring tool (mod_learningunit).
 *
 * The placement is the only way the authoring tool talks to the Moodle AI
 * subsystem. Site administrators enable or disable it under AI placements and
 * choose which of the two actions (text, image) it may use.
 *
 * @package    aiplacement_aiauthoring
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class placement extends \core_ai\placement {
    /**
     * Get the actions that this placement supports.
     *
     * @return array An array of action class names.
     */
    public static function get_action_list(): array {
        return [
            \core_ai\aiactions\generate_text::class,
            \core_ai\aiactions\generate_image::class,
        ];
    }

    /**
     * The authoring tool works in course and activity context.
     *
     * @param \context $context The context to check.
     * @return bool Whether the placement is available in the context.
     */
    #[\Override]
    public static function is_available_in_context(\context $context): bool {
        return in_array((int) $context->contextlevel, [CONTEXT_COURSE, CONTEXT_MODULE], true);
    }

    /**
     * Get the actions of this placement that are available in a context.
     *
     * @param \context $context The context.
     * @param bool $checkcontext Whether to check the course level AI settings.
     * @return array The available actions.
     */
    #[\Override]
    public static function get_actions_available(\context $context, bool $checkcontext = true): array {
        if (!self::is_available_in_context($context)) {
            return [];
        }
        $actions = [];
        $classes = [
            'generate_text' => \core_ai\aiactions\generate_text::class,
            'generate_image' => \core_ai\aiactions\generate_image::class,
        ];
        // Core lists the actions of all placements in the AI settings of an activity
        // without removing duplicates. Actions that another placement already offers
        // are left out here, so that each action appears only once there.
        $offeredelsewhere = [];
        foreach (\core_ai\manager::get_placements_available_in_context($context) as $component => $placementclass) {
            if ($component === generator::COMPONENT) {
                continue;
            }
            foreach ($placementclass::get_actions_available($context, $checkcontext) as $action) {
                $offeredelsewhere[] = $action['action'] ?? '';
            }
        }
        foreach ($classes as $name => $class) {
            if (in_array($name, $offeredelsewhere, true)) {
                continue;
            }
            if (!generator::is_available($context, $checkcontext, $class)) {
                continue;
            }
            $actions[] = [
                'action' => $name,
                'buttontext' => get_string('action_' . $name, 'core_ai'),
                'title' => get_string('action_' . $name . '_desc', 'core_ai'),
            ];
        }
        return $actions;
    }
}
