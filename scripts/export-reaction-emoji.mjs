// Run with Node 24 after regenerating the NEO catalog. Public UNA releases do not include neo/.
import { writeFileSync } from 'node:fs';
import { EMOJI_GROUPS } from '../neo/packages/app/lib/emoji/emoji-data.ts';

const groups = EMOJI_GROUPS.map(({ id, emojis }) => ({ id, emojis }));
writeFileSync(new URL('../inc/js/reaction-emoji.json', import.meta.url), JSON.stringify(groups, null, 0) + '\n');
