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

use block_townsquare\local\service\items;
use block_townsquare\output\content;
use block_townsquare\route\controller_trait;
use block_townsquare\route\schema\responses\value_response;
use core\param;
use core\router\route;
use core\router\schema\parameters\query_parameter;
use core\router\schema\response\payload_response;
use core\router\scope\scopeset;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * REST API controller for the content of Town Square.
 *
 * @package   block_townsquare
 * @copyright 2026 Tamaro Walter
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class content_controller {
    use controller_trait;

    /**
     * Returns the content of the current user with the latest posts and deadlines.
     *
     * @param ServerRequestInterface $request
     * @param ResponseInterface $response
     * @return payload_response The HTML of the content.
     */
    #[route(
        title: 'Get the content of Town Square',
        description: 'Collects the posts and deadlines of the current user again and returns the rendered content.',
        path: '/content',
        method: ['GET'],
        queryparams: [new query_parameter(name: 'sesskey', type: param::ALPHANUM, required: true)],
        responses: [new value_response('html', param::RAW)],
    )]
    #[scopeset(new \core_course\route\scope\course\content\read())]
    public function get_content(ServerRequestInterface $request, ResponseInterface $response): payload_response {
        global $PAGE;
        self::require_login_and_sesskey($request);
        items::purge_cache();
        $items = new items();
        $html = $PAGE->get_renderer('core')->render(new content($items->get(), $items->get_lastupdate()));
        return new payload_response(['html' => $html], $request, $response);
    }
}
