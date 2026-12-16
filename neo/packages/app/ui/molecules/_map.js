import { guestAction } from 'app/lib/guest-action';
import { memo } from "react";
import dynamic from 'next/dynamic';
import { DynamicFallback } from 'app/lib/dynamic-fallback';
// Not a chunk: every page's header has the toolbar, and on phones and tablets the visible header
// is a second copy that mounts after hydration, which would show no buttons until a chunk loads.
import HeaderElement from './header/header-element';

// Each molecule is its own chunk: fetched when a page renders it, and preloaded
// in the HTML when it was rendered during SSR (see lib/dynamic-fallback.js).
const Likes = dynamic(() => import('./objects/likes'), { loading: DynamicFallback });
const Stars = dynamic(() => import('./objects/stars'), { loading: DynamicFallback });
const Reactions = dynamic(() => import('./objects/reactions'), { loading: DynamicFallback });
const Scores = dynamic(() => import('./objects/scores'), { loading: DynamicFallback });
const Comments = dynamic(() => import('./objects/comments'), { loading: DynamicFallback });
const Views = dynamic(() => import('./objects/views'), { loading: DynamicFallback });
const Features = dynamic(() => import('./objects/features'), { loading: DynamicFallback });
const Favorites = dynamic(() => import('./objects/favorites'), { loading: DynamicFallback });
const Reports = dynamic(() => import('./objects/reports'), { loading: DynamicFallback });
const Reposts = dynamic(() => import('./objects/reposts'));
const Shares = dynamic(() => import('./objects/shares'));
const Connections = dynamic(() => import('./objects/connections'), { loading: DynamicFallback });
const ConnectionsExt = dynamic(() => import('./objects/connections-ext'), { loading: DynamicFallback });
const ConnectionsMenu = dynamic(() => import('./objects/connections-menu'), { loading: DynamicFallback });
const Recommendation = dynamic(() => import('./objects/recommendations'), { loading: DynamicFallback });
const ContextSelector = dynamic(() => import('./sections/context-selector'), { loading: DynamicFallback });
const Badges = dynamic(() => import('./profile/badges'), { loading: DynamicFallback });
const Splash = dynamic(() => import('./sections/splash'), { loading: DynamicFallback });
const ConfirmEmail = dynamic(() => import('./auth/confirm-email'), { loading: DynamicFallback });
const CounterIndicator = dynamic(() => import('./misc/counter-indicator'), { loading: DynamicFallback });
const ProfileLink = dynamic(() => import('./profile/profile-link'), { loading: DynamicFallback });
const NoContent = dynamic(() => import('./misc/no-content'), { loading: DynamicFallback });
const TaskTimer = dynamic(() => import('./misc/task-timer').then((m) => m.TaskTimer), { loading: DynamicFallback });
// AI chat pulls @tanstack/ai* — never on pages without an agent.
const PushPrompt = dynamic(() => import('./system/push-prompt'), { loading: DynamicFallback });
const AiAgent = dynamic(() => import('./ai-agent/agent'), { loading: DynamicFallback });

export const componentsMapDefault = {
    likes: memo(Likes),
    stars: (Stars),
    reactions: (Reactions),
    scores: memo(Scores),
    comments: (Comments),
    views: memo(Views),
    features:memo(Features),
    favorites:memo(Favorites),
    reports: memo(Reports),
    reposts: guestAction(Reposts),
    shares: guestAction(Shares),
    connections: memo(Connections),
    connections_ext: memo(ConnectionsExt),
    connections_menu: memo(ConnectionsMenu),
    recommendation: memo(Recommendation),
    context_selector: ContextSelector,
    splash: Splash,
    confirm_email: ConfirmEmail,
    badges: Badges,
    header_element: HeaderElement,
    counter_indicator: CounterIndicator,
    profile_link: ProfileLink,
    no_content: NoContent,
    task_timer: TaskTimer,
    ai_agent: AiAgent,
    // NEO's dialog asking a member to turn on push notifications (app/lib/push).
    push_prompt: PushPrompt,
};
