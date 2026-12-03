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
 * Result of an image generation request.
 *
 * @package    aiplacement_aiauthoring
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class image_result {
    /**
     * Create the result.
     *
     * @param bool $success Whether the provider returned an image.
     * @param \stored_file|null $draftfile The image in the draft area of the user.
     * @param string $revisedprompt The prompt as rewritten by the provider, if any.
     * @param string $errormessage Error message of the AI subsystem.
     */
    public function __construct(
        /** @var bool Whether the provider returned an image. */
        public readonly bool $success,
        /** @var \stored_file|null The image in the draft area of the user. */
        public readonly ?\stored_file $draftfile,
        /** @var string The prompt as rewritten by the provider (untrusted). */
        public readonly string $revisedprompt,
        /** @var string Error message of the AI subsystem. */
        public readonly string $errormessage,
    ) {
    }
}
