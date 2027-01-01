/** Native: no button, the phone's keyboard has its own dictation key. Web counterpart in use-dictation.ts. */

import type { DictationHandlers } from './dictation';

const noop = () => {};
const DICTATION = {
    supported: false,
    listening: false,
    start: noop as (handlers: DictationHandlers) => void,
    stop: noop,
    cancel: noop,
};

export function useDictation() {
    return DICTATION;
}
