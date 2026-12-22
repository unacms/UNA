// Query parameters that never change the page: left out of og:url and canonical.
export const TRACKING_PARAM = /^(utm_.*|fbclid|gclid|igshid|mc_cid|mc_eid|_rsc)$/i;
