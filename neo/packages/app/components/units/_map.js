import { memo, Suspense, useState } from 'react';
import { useHydrated } from 'app/context/measure';
import dynamic from 'next/dynamic';
import { DynamicFallback } from 'app/lib/dynamic-fallback';

// Each unit is its own chunk (see lib/dynamic-fallback.js).
const GeneralContentList = dynamic(() => import('./general-content-list'));
const GeneralProfileList = dynamic(() => import('./general-profile-list'), { loading: DynamicFallback });
const Comments = dynamic(() => import('./comments'));
const Activity = dynamic(() => import('./activity'), { loading: DynamicFallback });
const Notifications = dynamic(() => import('./notifications'), { loading: DynamicFallback });
const Feed = dynamic(() => import('./feed'));
const Price = dynamic(() => import('./price'), { loading: DynamicFallback });
const SearchResults = dynamic(() => import('./search-results'), { loading: DynamicFallback });
const Invitations = dynamic(() => import('./invitations'), { loading: DynamicFallback });


// Keep server-rendered cards inside the page's hydration boundary. A null
// fallback per card lets the virtual grid measure empty cells as the chunks
// load. Rows added later (scroll, filters, native) still suspend separately.
// Keep that choice for the life of the row so hydration never remounts it.
const GeneralContentList_ = memo(function ContentList(props) {
    const hydrated = useHydrated();
    // Featured cards folded below the initial guest post mount after hydration.
    // Let their enclosing Browse boundary show the cards as a group.
    const [clientOnly] = useState(hydrated && !props.initialGuestEntry);
    const card = <GeneralContentList {...props} />;
    return clientOnly ? <Suspense fallback={null}>{card}</Suspense> : card;
});

// A local null fallback would collapse a rendered reply to the list's 1px minimum.
const CommentRow = memo(function CommentRow({ initialGuestEntry, ...props }) {
    const hydrated = useHydrated();
    const [serverRow] = useState(() => initialGuestEntry && !hydrated);
    const row = <Comments {...props} />;
    return serverRow ? row : <Suspense fallback={null}>{row}</Suspense>;
});

// Keep the initial profile's server-rendered feed in the page boundary too.
// Rows mounted later still load independently, including after scrolling.
const ProfileFeedRow = memo(function FeedRow({ initialGuestProfile, ...props }) {
    const hydrated = useHydrated();
    const [serverRow] = useState(() => initialGuestProfile && !hydrated);
    const row = <Feed {...props} />;
    return serverRow ? row : <Suspense fallback={null}>{row}</Suspense>;
});

export const componentsMapDefault = {
    'general-content-list': GeneralContentList_,
    'general-content-card': GeneralContentList_,
    'general-profile-card': GeneralContentList_,
    'general-context-card': GeneralContentList_,
    'general-profile-list': memo(GeneralProfileList),
    'mixed': GeneralContentList_,
    comments: CommentRow,
    activity: memo(Activity),
    notifications: memo(Notifications),
    invitations: memo(Invitations),
    feed: ProfileFeedRow,
    price: memo(Price),
    'search-results': memo(SearchResults)
};
