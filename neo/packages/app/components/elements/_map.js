import { documentMenu } from 'app/lib/document-menu';
import { Suspense, useState } from 'react';
import { useHydrated } from 'app/context/measure';
import dynamic from 'next/dynamic';
import { DynamicFallback } from 'app/lib/dynamic-fallback';

import { entityTextCheckEmpty } from './entity-text-check';

// Elements with a static `checkEmpty` (read by block.tsx before render) stay
// eager — a dynamic() wrapper does not carry statics — unless the check is set
// on the wrapper from a small module of its own, as for EntityText below.
import DataTable from './table';
import Static from './static';
import Mockup from './mockup';

// Author, entry and actions arrive together in guest page HTML. Let the page
// hydrate them together so a row cannot collapse as its neighbours load.
// Client-only, modal and native rows keep their own loading boundary.
function entryRow(Component) {
    return function EntryRow(props) {
        const row = <Component {...props} />;
        const hydrated = useHydrated();
        // A sidebar row moved into the list after hydration is a new mount.
        // Only the original server rows should suspend with the page.
        const [serverRow] = useState(() => !hydrated && (
            // Keep the server's "Posted in" card in place while its chunk loads.
            (props.sidebar && props.type === 'profiles_list' && !!props.data?.guest_context) ||
            props.extraProps?.guestGallery || (props.extraProps?.initialGuestProfile
                && ['entity_text', 'entity_info', 'profiles_list'].includes(props.type))
        ));
        return (props.initialGuestEntry && props.type !== 'browse_simple') || serverRow ? row : <Suspense fallback={null}>{row}</Suspense>;
    };
}

// Everything else is its own chunk: fetched when a page renders it, and
// preloaded in the HTML when it was rendered during SSR (see lib/dynamic-fallback.js).
const Browse = dynamic(() => import('./browse'), { loading: DynamicFallback });
const BrowseSimple = entryRow(dynamic(() => import('./browse-simple')));
const BrowseList = dynamic(() => import('./browse-list'), { loading: DynamicFallback });
const Form = dynamic(() => import('./form'), { loading: DynamicFallback });
const Msg = dynamic(() => import('./msg'), { loading: DynamicFallback });
const Informer = dynamic(() => import('./informer'), { loading: DynamicFallback });
const Onboarding = dynamic(() => import('./onboarding'), { loading: DynamicFallback });
const Login = dynamic(() => import('./login'), { loading: DynamicFallback });
const Redirect = dynamic(() => import('./redirect'), { loading: DynamicFallback });
const EntityPoll = entryRow(dynamic(() => import('./entity-poll')));
const EntityAttachments = dynamic(() => import('./entity-attachments'), { loading: DynamicFallback });
const MarketAttachments = dynamic(() => import('./market-attachments'), { loading: DynamicFallback });
const EntityAuthor = entryRow(dynamic(() => import('./entity-author')));
const EntityActions = entryRow(dynamic(() => import('./entity-actions')));
const EntityInfo = entryRow(dynamic(() => import('./entity-info')));
const EntityCover = dynamic(() => import('./entity-cover'), { loading: DynamicFallback });
const ProfileMenu = dynamic(() => import('./profile-menu'), { loading: DynamicFallback });
const CategoriesList = dynamic(() => import('./categories-list'), { loading: DynamicFallback });
const FeedItem = entryRow(dynamic(() => import('./feed-item')));
const ProfileSwitcher = dynamic(() => import('./profile-switcher'), { loading: DynamicFallback });
const ProfileContacts = dynamic(() => import('./contacts'), { loading: DynamicFallback });
const SimpleList = dynamic(() => import('./simple-list'), { loading: DynamicFallback });
const Lang = dynamic(() => import('./lang'), { loading: DynamicFallback });
const Menu = documentMenu(dynamic(() => import('./menu')));
const Grid = dynamic(() => import('./grid'), { loading: DynamicFallback });
const MultiPostForm = dynamic(() => import('./multi-post-form'), { loading: DynamicFallback });
const Comments = entryRow(dynamic(() => import('./comments')));
const CommentContent = dynamic(() => import('./comment-content'), { loading: DynamicFallback });
const ProfileList = entryRow(dynamic(() => import('./profiles-list')));
const Logout = dynamic(() => import('./logout'), { loading: DynamicFallback });
const EntityText = entryRow(dynamic(() => import('./entity-text')));
EntityText.checkEmpty = entityTextCheckEmpty;
const AiAgent = dynamic(() => import('./ai_agent'), { loading: DynamicFallback });
const AiAgentsAdmin = dynamic(() => import('./ai_agents_admin'), { loading: DynamicFallback });
const Messenger = dynamic(() => import('./messenger'), { loading: DynamicFallback });
const TasksMenu = dynamic(() => import('./tasks-menu'), { loading: DynamicFallback });
const TasksTimers = dynamic(() => import('./tasks-timers'), { loading: DynamicFallback });
const TasksTimersStats = dynamic(() => import('./tasks-timers-stats'), { loading: DynamicFallback });
const TasksTimeSummary = dynamic(() => import('./tasks-time-summary'), { loading: DynamicFallback });
const TasksList = dynamic(() => import('./tasks-list'), { loading: DynamicFallback });
const TasksBudget = dynamic(() => import('./tasks-budget'), { loading: DynamicFallback });
const TaskTimer = dynamic(() => import('./task-timer'), { loading: DynamicFallback });
const WikiBlocks = dynamic(() => import('./wiki-blocks'), { loading: DynamicFallback });
const WikiHistory = dynamic(() => import('./wiki-history'), { loading: DynamicFallback });
const Chart = dynamic(() => import('./chart'), { loading: DynamicFallback });
const Calendar = dynamic(() => import('./calendar'), { loading: DynamicFallback });
const Map = dynamic(() => import('./map'), { loading: DynamicFallback });
const SmartGrid = dynamic(() => import('./smart-grid'), { loading: DynamicFallback });
const Deploy = dynamic(() => import('./deploy'), { loading: DynamicFallback });
const StripeConnect = dynamic(() => import('./stripe-connect'), { loading: DynamicFallback });
const CreditsCheckout = dynamic(() => import('./credits-checkout'), { loading: DynamicFallback });
const PaymentOrderAdd = dynamic(() => import('./payment-order-add'), { loading: DynamicFallback });
const Bundles = dynamic(() => import('./bundles'), { loading: DynamicFallback });
const Membership = dynamic(() => import('./membership'), { loading: DynamicFallback });
const MembershipStats = dynamic(() => import('./membership-stats'), { loading: DynamicFallback });
const Connectors = dynamic(() => import('./connectors'), { loading: DynamicFallback });
const Pricing = dynamic(() => import('./pricing'), { loading: DynamicFallback });
const CourseStructure = dynamic(() => import('./course-structure'), { loading: DynamicFallback });
const EditCourseContent = dynamic(() => import('./edit-course-content'), { loading: DynamicFallback });
const ModuleStructure = dynamic(() => import('./module-structure'), { loading: DynamicFallback });
const DashboardStat = dynamic(() => import('./dashboard-stat'), { loading: DynamicFallback });
const AccountDashboard = dynamic(() => import('./account-dashboard'), { loading: DynamicFallback });
const Invite = dynamic(() => import('./invite'), { loading: DynamicFallback });
const InviteInContext = dynamic(() => import('./invite-in-context'), { loading: DynamicFallback });
const NotificationsSettings = dynamic(() => import('./notifications-settings'), { loading: DynamicFallback });
const SearchSections = dynamic(() => import('./search-sections'), { loading: DynamicFallback });
const SearchAi = dynamic(() => import('./search-ai'), { loading: DynamicFallback });
// Named exports of one module (one chunk): the loader resolves to the component itself.
const HomeScore = dynamic(() => import('./reputation-home').then((m) => m.HomeScore), { loading: DynamicFallback });
const HomeLeaders = dynamic(() => import('./reputation-home').then((m) => m.HomeLeaders), { loading: DynamicFallback });
const ReputationSummary = dynamic(() => import('./reputation').then((m) => m.ReputationSummary), { loading: DynamicFallback });
const ReputationWidget = dynamic(() => import('./reputation').then((m) => m.ReputationWidget), { loading: DynamicFallback });
const ReputationLeaderboard = dynamic(() => import('./reputation').then((m) => m.ReputationLeaderboard), { loading: DynamicFallback });
const ReputationLevels = dynamic(() => import('./reputation').then((m) => m.ReputationLevels), { loading: DynamicFallback });
const ReputationHistory = dynamic(() => import('./reputation').then((m) => m.ReputationHistory), { loading: DynamicFallback });
const ReputationActions = dynamic(() => import('./reputation').then((m) => m.ReputationActions), { loading: DynamicFallback });
const AnalyticsFilters = dynamic(() => import('./analytics').then((m) => m.AnalyticsFilters), { loading: DynamicFallback });
const AnalyticsOverview = dynamic(() => import('./analytics').then((m) => m.AnalyticsOverview), { loading: DynamicFallback });
const AnalyticsTop = dynamic(() => import('./analytics').then((m) => m.AnalyticsTop), { loading: DynamicFallback });
const AnalyticsReport = dynamic(() => import('./analytics').then((m) => m.AnalyticsReport), { loading: DynamicFallback });

export const componentsMapDefault = {
    messenger_main_page: Messenger,
    invite_in_context: InviteInContext,
    search_sections: SearchSections,
    search_ai: SearchAi,
    reputation_home_score: HomeScore,
    reputation_home_leaders: HomeLeaders,
    reputation_summary: ReputationSummary,
    reputation_leaderboard: ReputationLeaderboard,
    reputation_levels: ReputationLevels,
    reputation_history: ReputationHistory,
    reputation_actions: ReputationActions,
    reputation_widget: ReputationWidget,
    analytics_filters: AnalyticsFilters,
    analytics_overview: AnalyticsOverview,
    analytics_top: AnalyticsTop,
    // revenue reports: one element renders them all by their parts
    analytics_revenue: AnalyticsReport,
    analytics_subscriptions: AnalyticsReport,
    analytics_sales: AnalyticsReport,
    analytics_credits: AnalyticsReport,
    tasks_menu: TasksMenu,
    tasks_timers: TasksTimers,
    tasks_timers_stats: TasksTimersStats,
    tasks_time_summary: TasksTimeSummary,
    tasks_list: TasksList,
    tasks_budget: TasksBudget,
    task_timer: TaskTimer,
    wiki_add_block: WikiBlocks,
    wiki_add_page: WikiBlocks,
    wiki_history: WikiHistory,
    chart: Chart,
    bundles: Bundles,
    membership: Membership,
    membership_stats: MembershipStats,
    connectors: Connectors,
    comment_content:CommentContent,
    browse: Browse,
    browse_simple: BrowseSimple,
    browse_list: BrowseList,
    grid: Grid,
    table: DataTable,
    pricing: Pricing,
    invite: Invite,
    map: Map,
    menu: Menu,
    deploy: Deploy,
    logout: Logout,
    calendar: Calendar,
    comments: Comments,
    form: Form,
    msg: Msg,
    informer: Informer,
    onboarding: Onboarding,
    login: Login,
    redirect: Redirect,
    entity_text: EntityText,
    credits_checkout:CreditsCheckout,
    payment_order_add: PaymentOrderAdd,
    entity_poll: EntityPoll,
    entity_author: EntityAuthor,
    entity_actions: EntityActions,
    entity_attachments: EntityAttachments,
    market_attachments: MarketAttachments,
    entity_info: EntityInfo,
    entity_cover: EntityCover,
    profile_menu: ProfileMenu,
    profile_switcher: ProfileSwitcher,
    bento_grid: SmartGrid,
    feed_item: FeedItem,
    notifications_settings: NotificationsSettings,
    dashboard_stat: DashboardStat,
    account_dashboard: AccountDashboard,
    categories_list: CategoriesList,
    course_structure: CourseStructure,
    edit_course_content: EditCourseContent,
    module_structure: ModuleStructure,
    lang: Lang,
    profiles_list: ProfileList,
    raw: Lang,
    html: Lang,
    custom: Lang,
    get_block_contacts_messenger: ProfileContacts,
    get_create_post_form: MultiPostForm,
    simple_list: SimpleList,
    stripe_connect: StripeConnect,
    ai_agent: AiAgent,
    ai_agents_admin: AiAgentsAdmin,
    static: Static,
    mockup: Mockup,
};
