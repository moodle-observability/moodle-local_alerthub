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

namespace alerthubchannel_slack\privacy;

use core_privacy\local\metadata\collection;

/**
 * Privacy provider: the channel stores no personal data; it posts the alerts to a Slack channel.
 *
 * @package    alerthubchannel_slack
 * @copyright  2026 Moodle Observability contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements \core_privacy\local\metadata\provider {
    /**
     * Data sent to Slack.
     *
     * @param collection $collection Collection.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link('slack', [
            'title' => 'privacy:metadata:slack:title',
            'body' => 'privacy:metadata:slack:body',
            'url' => 'privacy:metadata:slack:url',
        ], 'privacy:metadata:slack');
        return $collection;
    }
}
