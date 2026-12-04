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

namespace block_townsquare\route\api;

use block_townsquare\local\service\usersettings;
use block_townsquare\route\controller_trait;
use core\exception\invalid_parameter_exception;
use core\param;
use core\router\response\empty_response;
use core\router\route;
use core\router\schema\objects\scalar_type;
use core\router\schema\objects\schema_object;
use core\router\schema\parameters\query_parameter;
use core\router\schema\request_body;
use core\router\schema\response\content\payload_response_type;
use core\router\scope\scopeset;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * REST API controller for the saved filter settings of the current user.
 *
 * @package   block_townsquare
 * @copyright 2026 Tamaro Walter
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class usersettings_controller {
    use controller_trait;

    /**
     * Saves the settings of the current user.
     *
     * @param ServerRequestInterface $request
     * @param ResponseInterface $response
     * @return ResponseInterface An empty response
     */
    #[route(
        title: 'Save the user settings',
        description: 'Saves the time filter and the course filter of the current user.',
        path: '/usersettings',
        method: ['PUT'],
        queryparams: [new query_parameter(name: 'sesskey', type: param::ALPHANUM, required: true)],
        requestbody: new request_body(
            content: new payload_response_type(
                schema: new schema_object(content: [
                    'timefilterpast' => new scalar_type(param::INT, required: true),
                    'timefilterfuture' => new scalar_type(param::INT, required: true),
                    'courses' => new scalar_type(param::RAW, required: true),
                ]),
            ),
            required: true,
        ),
        responses: [new empty_response()],
    )]
    #[scopeset(new \core_user\route\scope\user\update_self())]
    public function save_usersettings(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
        global $USER;
        self::require_login_and_sesskey($request);
        $settings = $request->getParsedBody();
        // The router only checks the types of the given values, not if a required value is missing.
        if (!isset($settings['timefilterpast'], $settings['timefilterfuture'], $settings['courses'])) {
            throw new invalid_parameter_exception('The time filter and the course filter are required.');
        }
        usersettings::save($USER->id, $settings['timefilterpast'], $settings['timefilterfuture'], $settings['courses']);
        return $response->withStatus(204);
    }

    /**
     * Deletes the settings of the current user.
     *
     * @param ServerRequestInterface $request
     * @param ResponseInterface $response
     * @return ResponseInterface An empty response
     */
    #[route(
        title: 'Reset the user settings',
        description: 'Deletes the saved settings of the current user, so the default filters are shown again.',
        path: '/usersettings',
        method: ['DELETE'],
        queryparams: [new query_parameter(name: 'sesskey', type: param::ALPHANUM, required: true)],
        responses: [new empty_response()],
    )]
    #[scopeset(new \core_user\route\scope\user\update_self())]
    public function reset_usersettings(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
        global $USER;
        self::require_login_and_sesskey($request);
        usersettings::reset($USER->id);
        return $response->withStatus(204);
    }
}
