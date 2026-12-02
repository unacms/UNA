import { describe, expect, it } from 'vitest';

import type { Schema } from 'una-api';

import { searchedModules, tabCounts } from './search-counts';

const group = (name: string, count: number, count_more = false): Schema<'SearchGroup'> => ({ name, title: name, icon: 'search', count, count_more, items: [], next_cursor: null });

describe('tabCounts', () => {
    it('knows no count without an answer', () => {
        expect(tabCounts(undefined)).toEqual({});
        expect(tabCounts(null)).toEqual({});
    });

    it('adds up a tab’s modules, says when there are more, and counts a module the answer leaves out as none', () => {
        const searched = ['bx_persons', 'bx_organizations', 'bx_groups', 'bx_tasks', 'bx_timeline'];
        const counts = tabCounts({ searched, groups: [group('bx_persons', 7), group('bx_organizations', 10, true), group('bx_tasks', 3), group('bx_timeline', 4)] });
        expect(counts.people).toEqual({ count: 17, more: true });
        expect(counts.tasks).toEqual({ count: 3, more: false });
        expect(counts.groups).toEqual({ count: 0, more: false });
        // the feed's posts are its own search's
        expect(counts.posts).toBeUndefined();
        // a module the site did not search (Studio leaves it out of its search) has no count yet
        expect(counts.spaces).toBeUndefined();
    });

    it('reads the modules searched from the answer’s query', () => {
        expect(searchedModules({ keyword: 'lily', section: 'bx_persons,bx_tasks' })).toEqual(['bx_persons', 'bx_tasks']);
        expect(searchedModules({ keyword: 'lily' })).toEqual([]);
    });
});
