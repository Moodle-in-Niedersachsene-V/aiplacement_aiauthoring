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

use core_ai\aiactions\generate_image;
use core_ai\aiactions\generate_text;
use core_ai\manager;

/**
 * Sends text and image generation requests through the Moodle AI subsystem.
 *
 * All checks that decide whether a person may use AI here live in this class:
 * placement enabled, capability, action enabled for the placement, an enabled
 * provider, the course level AI setting and the AI usage policy.
 *
 * @package    aiplacement_aiauthoring
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class generator {
    /** @var string Frankenstyle name of this placement. */
    public const COMPONENT = 'aiplacement_aiauthoring';

    /** @var string Capability needed to generate text. */
    public const CAPABILITY = 'aiplacement/aiauthoring:generate_text';

    /** @var string Capability needed to generate images. */
    public const CAPABILITY_IMAGE = 'aiplacement/aiauthoring:generate_image';

    /** @var string[] Aspect ratios understood by the Moodle AI subsystem. */
    public const ASPECT_RATIOS = ['square', 'landscape', 'portrait'];

    /**
     * Whether the site administrator has enabled this placement.
     *
     * @return bool
     */
    public static function is_placement_enabled(): bool {
        $pluginclass = \core_plugin_manager::resolve_plugininfo_class('aiplacement');
        return $pluginclass::is_plugin_enabled('aiauthoring');
    }

    /**
     * Whether the current user can use an AI action in the context.
     *
     * @param \context $context The course or activity context.
     * @param bool $checkcontext Whether to check the course and activity level AI settings.
     * @param string $actionclass The action class, generate_text or generate_image.
     * @return bool
     */
    public static function is_available(
        \context $context,
        bool $checkcontext = true,
        string $actionclass = generate_text::class,
    ): bool {
        return self::get_unavailable_reason($context, $checkcontext, $actionclass) === null;
    }

    /**
     * Whether the current user can generate images in the context.
     *
     * @param \context $context The course or activity context.
     * @return bool
     */
    public static function is_image_available(\context $context): bool {
        return self::is_available($context, true, generate_image::class);
    }

    /**
     * Get the reason why an AI action is not available, or null if it is.
     *
     * The reason is a language string key of this component.
     *
     * @param \context $context The course or activity context.
     * @param bool $checkcontext Whether to check the course and activity level AI settings.
     * @param string $actionclass The action class, generate_text or generate_image.
     * @return string|null
     */
    public static function get_unavailable_reason(
        \context $context,
        bool $checkcontext = true,
        string $actionclass = generate_text::class,
    ): ?string {
        if (!in_array($actionclass, placement::get_action_list(), true)) {
            throw new \coding_exception('Unsupported AI action: ' . $actionclass);
        }
        $isimage = $actionclass === generate_image::class;
        if (!self::is_placement_enabled()) {
            return 'unavailable:placementdisabled';
        }
        if (!placement::is_available_in_context($context)) {
            return 'unavailable:wrongcontext';
        }
        if (!has_capability($isimage ? self::CAPABILITY_IMAGE : self::CAPABILITY, $context)) {
            return 'unavailable:nocapability';
        }
        $manager = \core\di::get(manager::class);
        if (!$manager->is_action_enabled(self::COMPONENT, $actionclass)) {
            return $isimage ? 'unavailable:actiondisabledimage' : 'unavailable:actiondisabled';
        }
        if (!$manager->is_action_available($actionclass)) {
            return $isimage ? 'unavailable:noproviderimage' : 'unavailable:noprovider';
        }
        if ($checkcontext && !$manager->is_action_enabled_in_context($context, $actionclass)) {
            return 'unavailable:disabledincourse';
        }
        return null;
    }

    /**
     * Throw if the current user may not run the action or has not accepted the policy.
     *
     * @param \context $context The course or activity context.
     * @param string $actionclass The action class.
     * @throws \moodle_exception
     */
    private static function require_usable(\context $context, string $actionclass): void {
        global $USER;
        $reason = self::get_unavailable_reason($context, true, $actionclass);
        if ($reason !== null) {
            throw new \moodle_exception($reason, self::COMPONENT);
        }
        if (!self::has_accepted_policy($USER->id)) {
            throw new \moodle_exception('error:policynotaccepted', self::COMPONENT);
        }
    }

    /**
     * Whether a user has accepted the AI usage policy of the site.
     *
     * @param int $userid The user id.
     * @return bool
     */
    public static function has_accepted_policy(int $userid): bool {
        return (bool) manager::get_user_policy_status($userid);
    }

    /**
     * Record that the current user accepts the AI usage policy.
     *
     * @param \context $context The context in which the policy was shown.
     * @return bool True if the acceptance was stored.
     */
    public static function accept_policy_for_current_user(\context $context): bool {
        global $USER;
        require_capability('moodle/ai:acceptpolicy', \context_user::instance($USER->id));
        return manager::user_policy_accepted($USER->id, $context->id);
    }

    /**
     * Generate text for the current user.
     *
     * Throws if the user may not use AI here. A failure of the AI provider is
     * returned in the result so that the page can show the message.
     *
     * @param \context $context The course or activity context.
     * @param string $prompttext The complete prompt.
     * @return generation_result
     * @throws \moodle_exception If generation is not available or the policy is not accepted.
     */
    public static function generate_text(\context $context, string $prompttext): generation_result {
        global $USER;

        self::require_usable($context, generate_text::class);

        $action = new generate_text(
            contextid: $context->id,
            userid: $USER->id,
            prompttext: $prompttext,
        );
        $response = \core\di::get(manager::class)->process_action($action);
        $data = $response->get_response_data();

        return new generation_result(
            success: $response->get_success(),
            content: (string) ($data['generatedcontent'] ?? ''),
            finishreason: (string) ($data['finishreason'] ?? ''),
            errormessage: $response->get_errormessage(),
        );
    }

    /**
     * Generate one image for the current user.
     *
     * The image is stored by the provider in the draft area of the user. The
     * caller copies it to its own file area; draft files are cleaned up by cron.
     *
     * @param \context $context The course or activity context.
     * @param string $prompttext The image description.
     * @param string $aspectratio One of square, landscape or portrait.
     * @return image_result
     * @throws \moodle_exception If generation is not available or the policy is not accepted.
     */
    public static function generate_image(
        \context $context,
        string $prompttext,
        string $aspectratio = 'landscape',
    ): image_result {
        global $USER;

        if (!in_array($aspectratio, self::ASPECT_RATIOS, true)) {
            throw new \coding_exception('Invalid aspect ratio: ' . $aspectratio);
        }
        self::require_usable($context, generate_image::class);

        $action = new generate_image(
            contextid: $context->id,
            userid: $USER->id,
            prompttext: $prompttext,
            quality: 'standard',
            aspectratio: $aspectratio,
            numimages: 1,
            style: 'natural',
        );
        $response = \core\di::get(manager::class)->process_action($action);
        $data = $response->get_response_data();
        $file = $data['draftfile'] ?? null;
        $success = $response->get_success() && $file instanceof \stored_file;

        return new image_result(
            success: $success,
            draftfile: $success ? $file : null,
            revisedprompt: (string) ($data['revisedprompt'] ?? ''),
            errormessage: $success ? '' : ($response->get_errormessage() ?: get_string('error:noimage', self::COMPONENT)),
        );
    }
}
