import type { ReactNode } from 'react';

export type ViewExposureProps = {
    /** What UNA gave the object to record its view (`views_record` of a feed item); nothing is recorded without it. */
    record?: unknown;
    children?: ReactNode;
};
