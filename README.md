# AI authoring workshop placement (aiplacement_aiauthoring)

AI placement for the authoring tool **mod_learningunit** (Lerneinheit) of Moodle in Niedersachsen e. V.

The placement connects the authoring tool to the Moodle AI subsystem (`core_ai`). It offers the
actions **Generate text** and **Generate image** and does nothing on its own. Teachers use it
inside a learning unit:

- text drafts for text and info box blocks,
- question drafts for a page (imported into the question bank of the unit after review),
- AI images in the image block (licence CC0, permanently labelled "KI-generiert").

mod_learningunit works completely without this placement. AI buttons only appear when the
placement is installed, enabled and usable for the teacher.

## Why a separate placement

In the Moodle AI subsystem only placements talk to the AI manager; providers and placements never
know about each other. A placement also gives site administrators the usual switches under
*Site administration > General > AI > AI placements*. mod_learningunit therefore never calls a
provider directly.

## Requirements

- Moodle 5.1 to 5.3
- PHP 8.2, 8.3 or 8.4 (Moodle 5.3 itself requires PHP 8.3 or later)
- MariaDB, MySQL or PostgreSQL
- At least one enabled AI provider with the action *Generate text*
  (for example Anthropic Claude from Moodle 5.3, OpenAI, Azure AI, Gemini, Amazon Bedrock)
- Optional: a provider with the action *Generate image* (for example OpenAI, Azure AI)

## Installation and setup

1. Copy the folder `aiauthoring` to `ai/placement/` (Moodle 5.1 and later: `public/ai/placement/`).
2. Visit *Site administration > Notifications* to install.
3. *Site administration > General > AI > AI providers*: create and enable a provider instance with
   the action *Generate text* (and *Generate image* if wanted).
4. *Site administration > General > AI > AI placements*: enable **AI authoring workshop placement**
   and choose which of its actions are enabled.

New placements are disabled after installation.

## Checks before every request

AI is only used when all of the following are true:

- the placement is enabled,
- the request comes from a course or an activity,
- the user has the capability for the action
  (default: editing teacher and manager; students never),
- the action is enabled for this placement,
- at least one provider with this action is enabled,
- AI tools are not disabled in the course settings or for the activity,
- the user has accepted the AI usage policy of the site.

## Capabilities

| Capability | Context | Default |
|---|---|---|
| `aiplacement/aiauthoring:generate_text` | Course, activity | editingteacher, manager |
| `aiplacement/aiauthoring:generate_image` | Course, activity | editingteacher, manager |

Both carry `RISK_SPAM`.

## Privacy

The placement stores no personal data. Requests, generated text and images and the acceptance of
the AI usage policy are stored by the Moodle AI subsystem (AI usage report, policy acceptance
report). Generated images are first stored in the draft area of the teacher; mod_learningunit
copies them into the activity. Do not enter personal data of students in requests.

## Licence

GNU GPL v3 or later. Maintainer: Moodle in Niedersachsen e. V.
