/** What UNA tells about a link (`system/get_url_info`). */
export type BentoLinkData = {
    url?: string;
    title?: string;
    description?: string;
    image?: string;
    logo?: string;
    domain?: string;
};

const LINKEDIN_PERSON = /^https?:\/\/([a-z]+\.)?linkedin\.com\/in\//i;

/** An address typed by hand: "linkedin.com/in/name" gets its scheme. */
export function normalizeLink(value: unknown): string {
    const url = String(value ?? '').trim();
    if (!url || /^[a-z][a-z\d+.-]*:/i.test(url)) return url;
    return `https://${url.replace(/^\/+/, '')}`;
}

/**
 * A person's LinkedIn page. LinkedIn titles it "Name - Headline | LinkedIn"; null for any other link.
 */
export function linkedInPerson(url: unknown, data: BentoLinkData): { name: string; headline: string } | null {
    if (typeof url !== 'string' || !LINKEDIN_PERSON.test(url) || !data.title) return null;
    const title = data.title.replace(/\s*\|\s*LinkedIn\s*$/i, '').trim();
    const [name = '', ...rest] = title.split(/\s+[-–—]\s+/);
    return name ? { name, headline: rest.join(' - ') } : null;
}
