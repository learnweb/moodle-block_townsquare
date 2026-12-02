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

namespace block_townsquare\route;

use core\context\user;
use core\exception\access_denied_exception;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Checks shared by the REST controllers. The trait lives outside route\api, because the router takes every class of
 * that namespace for a controller.
 *
 * @package   block_townsquare
 * @copyright 2026 Tamaro Walter
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait controller_trait {
    /**
     * Requires a logged in user and a valid sesskey in the query. Town Square only works with the data of the current
     * user, so the context of the page is the context of the user.
     *
     * @param ServerRequestInterface $request
     * @return void
     * @throws access_denied_exception
     */
    private static function require_login_and_sesskey(ServerRequestInterface $request): void {
        global $PAGE, $USER;
        require_login();
        if (!confirm_sesskey($request->getQueryParams()['sesskey'] ?? '')) {
            throw new access_denied_exception('invalidsesskey', 'error');
        }
        $PAGE->set_context(user::instance($USER->id));
    }
}
