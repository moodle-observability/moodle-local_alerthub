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

namespace local_alerthub;

/**
 * Tests of the body built for the alerts of tool_taskmonitor.
 *
 * @package    local_alerthub
 * @copyright  2026 Moodle Observability contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_alerthub\hook_callbacks
 */
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * The details array becomes one line per item, with durations and times formatted (never "Array").
     */
    public function test_taskmonitor_details_array(): void {
        $this->resetAfterTest();
        $body = hook_callbacks::taskmonitor_details([
            'classname' => '\quiz_statistics\task\recalculate',
            'count' => 137,
            'waiting' => 2 * HOURSECS,
            'lastcronstart' => 1765000000,
            'extra' => ['a' => 1],
        ]);
        $this->assertStringNotContainsString('Array', $body);
        $lines = explode("\n", $body);
        $this->assertCount(5, $lines);
        $this->assertSame('classname: \quiz_statistics\task\recalculate', $lines[0]);
        $this->assertSame('count: 137', $lines[1]);
        $this->assertSame('waiting: ' . format_time(2 * HOURSECS), $lines[2]);
        $this->assertSame('lastcronstart: ' . userdate(1765000000), $lines[3]);
        $this->assertSame('extra: {"a":1}', $lines[4]);
    }

    /**
     * A string is kept and anything else gives an empty body.
     */
    public function test_taskmonitor_details_other_types(): void {
        $this->assertSame('free text', hook_callbacks::taskmonitor_details('free text'));
        $this->assertSame('', hook_callbacks::taskmonitor_details(null));
        $this->assertSame('', hook_callbacks::taskmonitor_details([]));
    }
}
