import { memo } from "react";
import dynamic from 'next/dynamic';

// Keep the chunks separate. The list or feed owns the Suspense boundary.
const UnitGroup = dynamic(() => import('./bx-groups'));
const UnitSpace = dynamic(() => import('./bx-spaces'));
const UnitAd = dynamic(() => import('./bx-ads'));
const UnitChannel = dynamic(() => import('./bx-channels'));
const UnitEvent = dynamic(() => import('./bx-events'));
const UnitForum = dynamic(() => import('./bx-forum'));
const UnitMarket = dynamic(() => import('./bx-market'));
const UnitOrg = dynamic(() => import('./bx-organizations'));
const UnitPerson = dynamic(() => import('./bx-persons'));
const UnitDefault = dynamic(() => import('./default'));
const UnitPosts = dynamic(() => import('./bx-posts'));
const UnitCourses = dynamic(() => import('./bx-courses'));
const UnitJob = dynamic(() => import('./bx-jobs'));
const UnitVideos = dynamic(() => import('./bx-videos'));
const UnitPoll = dynamic(() => import('./bx-polls'));
const UnitProject = dynamic(() => import('./bx-projects'));
const UnitTasksTimer = dynamic(() => import('./bx-tasks-timer'));
const UnitTasks = dynamic(() => import('./bx-tasks'));
const UnitAlbums = dynamic(() => import('./bx-albums'));
const UnitPrivate = dynamic(() => import('./private'));
export const componentsMapDefault = {
    'bx_groups': memo(UnitGroup),
    'bx_spaces': memo(UnitSpace),
    'bx_ads': memo(UnitAd),
    'bx_channels': memo(UnitChannel),
    'bx_events': memo(UnitEvent),
    'bx_forum': memo(UnitForum),
    'bx_market': memo(UnitMarket),
    'bx_organizations': memo(UnitOrg),
    'bx_persons': memo(UnitPerson),
    'bx_posts': memo(UnitPosts),
    'bx_courses': memo(UnitCourses),
    'bx_videos': memo(UnitVideos),
    'bx_jobs': memo(UnitJob),
    'bx_polls': memo(UnitPoll),
    'bx_projects': memo(UnitProject),
    'bx_tasks_timer': memo(UnitTasksTimer),
    'bx_tasks': memo(UnitTasks),
    'bx_albums': memo(UnitAlbums),
    'sys_private': memo(UnitPrivate),
    'default': memo(UnitDefault),

};
