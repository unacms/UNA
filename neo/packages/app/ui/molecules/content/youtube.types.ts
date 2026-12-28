// Props shared by youtube.tsx (native) and youtube.web.tsx.

export type YoutubeProps = {
    /** 11-character YouTube video id (`getYouTubeVideoId`). */
    videoId: string;
    /** Web: `small` caps the width (`max-w-xs`). */
    size?: string;
    /** Fill the parent instead of 16:9 (a tile of a fixed height). */
    fill?: boolean;
};

/** YouTube's thumbnail is 4:3 with black bars around a 16:9 picture: enlarged, the bars stay outside a filled tile. */
export const YOUTUBE_THUMB_FILL = 'scale-134';
