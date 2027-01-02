import dynamic from 'next/dynamic';
import { coreLayouts } from 'app/components/registry';

// Each page layout is its own chunk: fetched when a page uses it, and preloaded
// in the HTML when it was rendered during SSR (see lib/dynamic-fallback.js).
//
// No `loading`, so no per-layout Suspense boundary: a boundary that mounts fresh
// on client-side navigation makes React commit its null fallback immediately
// (blanking the body below the header while the layout chunk loads). Without one,
// the layout suspends to the persistent Suspense boundary in `Providers`, keeping
// the previous page on screen until the new layout is ready.
const PageLayoutDefault = dynamic(() => import('app/components/page-layout/default'));
const PageCustomPost = dynamic(() => import('app/components/page-layout/post'));
const PageCustomTask = dynamic(() => import('app/components/page-layout/task'));
const PageCustomPostWithoutComments = dynamic(() => import('app/components/page-layout/post-without-comments'));
const PageCustomNavigator = dynamic(() => import('app/components/page-layout/navigator'));
const PageCustomNavigatorSearch = dynamic(() => import('app/components/page-layout/navigator-search'));
const PageCustomProfile = dynamic(() => import('app/components/page-layout/profile'));
const PageCustomHome = dynamic(() => import('app/components/page-layout/home'));
const PageCustomNotif = dynamic(() => import('app/components/page-layout/notif'));
const PageCustomCreateAccount = dynamic(() => import('app/components/page-layout/create-account'));
const PageCustomLogin = dynamic(() => import('app/components/page-layout/login'));
const PageLayoutSplitCentered = dynamic(() => import('app/components/page-layout/split-centered'));
const PageUniversal = dynamic(() => import('app/components/page-layout/universal'));
const PageLayoutPlay = dynamic(() => import('./play'));
const PageCustomChat = dynamic(() => import('app/components/page-layout/chat'));
const PageWiki = dynamic(() => import('app/components/page-layout/wiki'));
// Dev-only playgrounds.
const PagePlayground = dynamic(() => import('app/components/page-layout/_playground/playground'));
const PagePlaygroundForm = dynamic(() => import('app/components/page-layout/_playground/playground-form-layout'));

// Page layouts by name: UNA `layout`, or a page's `layout` setting (see getLayoutName).
// Layouts mapped to PageLayoutDefault also get the `components_<uri>` page override slot
// (page-layout/default.js). Forks extend this map in customization/page-layout/_map.js.
export const componentsMapDefault = {
    'default': PageLayoutDefault,
    'post': PageCustomPost,
    'task': PageCustomTask,
    'playground': PagePlayground,
    'play': PageLayoutPlay,
    'playground-form': PagePlaygroundForm,
    'discussion': PageCustomPost,
    'post-without-comments': PageCustomPostWithoutComments,
    'navigator': PageCustomNavigator,
    'navigator_search': PageCustomNavigatorSearch,
    'chat': PageCustomChat,
    'messenger': PageCustomChat, // alias of `chat`
    'profile': PageCustomProfile,
    'profile-alt': PageCustomProfile,
    'home': PageCustomHome,
    'notif': PageCustomNotif,
    'create-account': PageCustomCreateAccount,
    'login': PageCustomLogin,
    'layout_rows': PageLayoutDefault,
    'layout_1_column': PageLayoutDefault,
    'layout_1_column_wiki': PageWiki,
    'layout_1_column_thin': PageLayoutDefault,
    'layout_1_column_half': PageLayoutDefault,

    'layout_bar_left': PageUniversal,
    'layout_bar_right': PageUniversal,
    'layout_2_columns': PageUniversal,
    'layout_2_columns_centered': PageLayoutSplitCentered,
    'layout_3_columns': PageUniversal,
    'layout_bar_content_bar': PageUniversal,
    'layout_top_area_bar_left': PageUniversal,
    'layout_top_area_bar_right': PageUniversal,
    'layout_top_area_2_columns': PageUniversal,
    'layout_top_area_3_columns': PageUniversal,
    'layout_top_area_bar_content_bar': PageUniversal,
    'layout_bottom_area_2_columns': PageUniversal,
    'layout_topbottom_area_2_columns': PageUniversal,
    'layout_topbottom_area_bar_left': PageUniversal,
    'layout_topbottom_area_bar_right': PageUniversal,
    'layout_topbottom_area_col1_col3_col2': PageUniversal,
    'layout_topbottom_area_col1_col5': PageUniversal,
    'layout_topbottom_area_col2_col5_col3': PageUniversal,
};

// Core's layouts as shipped, before a project's customization/page-layout/_map.js changes this map.
// `create-account` is the Sign up page from before UNA sent its picture and words as a block: UNA's
// page is drawn from its blocks now, this layout still draws it for a UNA that names it in the
// page's config, and a project's own component under the key keeps drawing the project's page
// (hasOwnCreateAccountLayout in lib/util/layout.ts tells it from core's).
Object.assign(coreLayouts, componentsMapDefault);
