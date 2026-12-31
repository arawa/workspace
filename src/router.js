/*!
 * @copyright Copyright (c) 2017 Arawa
 *
 * @author 2021 Baptiste Fotia <baptiste.fotia@arawa.fr>
 * @author 2021 Cyrille Bollu <cyrille@bollu.be>
 *
 * @license AGPL-3.0-or-later
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

import { createRouter, createWebHistory } from 'vue-router'
import { generateUrl } from '@nextcloud/router'
import GroupDetails from './views/Group/GroupDetails.vue'
import Home from './views/Home.vue'
import HubHome from './views/Hub/HubHome.vue'
import WorkspaceDetails from './views/Workspace/WorkspaceDetails.vue'
import WorkspaceList from './views/Workspace/WorkspaceList.vue'
import Error404 from './views/errors/Error404.vue'

const baseRoute = generateUrl('/apps/workspace/')

const router = createRouter({
	history: createWebHistory(baseRoute),
	linkActiveClass: 'active',
	// A new top-level path must also join the catch-all route of PageController::index,
	// or reloading its page gets a 404
	routes: [
		{
			path: '/',
			component: Home,
			children: [
				{
					path: '',
					component: WorkspaceList,
					name: 'space.table',
				},
				{
					path: 'hub/:spaceId',
					name: 'hub.home',
					component: HubHome,
					props: true,
				},
				{
					path: ':space(\\d+)',
					component: WorkspaceDetails,
					name: 'space.show',
				},
				{
					// Keeps the former URL of a workspace page, e.g. bookmarks, working
					path: 'workspace/:space(\\d+)',
					redirect: { name: 'space.show' },
				},
				{
					path: 'group/:space/:slug',
					component: GroupDetails,
					name: 'space.group.show',
				},
				{
					path: 'not-found',
					component: Error404,
					name: 'not-found',
				},
				{
					// Any other path, e.g. a former URL with the name of a workspace, shows the
					// not-found page instead of an empty one
					path: ':pathMatch(.*)*',
					// A path, so that the pathMatch param is not passed on
					redirect: '/not-found',
				},
			],
		},
	],
})

export default router
