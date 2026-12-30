import type { ReactElement } from 'react';
import type { AgentMarkData } from 'app/ui/atoms/agent-mark';

/** UNA API payloads are loosely shaped; known fields are listed, the rest stays open. */
type Loose = Record<string, any>;

/** Profile data (`BxDolProfile::getData`): author, participant. */
export type ProfileData = Loose & {
    id?: number | string;
    display_name?: string;
    url?: string;
    url_avatar?: string;
    /** With `with_online`: 1 when online. */
    online?: number;
};

/** Short menu (`getShortCodeAPI`): items are requested with `system/get_menu`. */
export type ShortMenu = Loose & {
    object?: string;
    title?: string;
    params?: Loose;
};

/** UNA menu item (`getCodeAPI`). */
export type ApiMenuItem = Loose & {
    id?: number | string;
    name: string;
    title?: string;
    icon?: string;
    /** Toggles (mute, star): current state. */
    value?: number | string;
};

export type ApiMenu = Loose & {
    object?: string;
    items?: ApiMenuItem[];
};

/** One conversation of the list (`_unitLot`). */
export type Convo = Loose & {
    /** Hash, used in URLs and socket channels. */
    id: string;
    /** Numeric lot id, used by the services. */
    id2: number | string;
    title?: string;
    message?: string;
    date?: number;
    unread?: number;
    starred?: number;
    muted?: number;
    participants: ProfileData[];
    author_data?: ProfileData;
    menu?: ShortMenu;
};

/** A file of a message that isn't an image (`attachments` of `serviceGetConvoMessages`). */
export type JotAttachment = {
    id: number;
    name: string;
    mime_type?: string;
    size?: number;
    url: string;
};

/** One message (`serviceGetConvoMessages`). */
export type Jot = Loose & {
    id: number | string;
    message?: string;
    created?: number;
    lot_id?: number | string;
    lot_hash?: string;
    reply?: number | string;
    reply_message?: string;
    /** Replies in the thread this message starts (0 for a reply). */
    replies?: number | string;
    /** A reply: the message that starts its thread. */
    thread?: number | string;
    saved?: number;
    /** Images, shown in the carousel. */
    files?: Loose[];
    /** Every other file: zip, pdf ... */
    attachments?: JotAttachment[];
    menu?: ApiMenu;
    reactions?: Loose;
    author_data?: ProfileData;
    /** The AI assistant that sent it in the author's name. */
    agent?: AgentMarkData | null;
    /** A video call message: who started the call, when (unix time), and whether it goes on. */
    call?: JotCall | null;
};

export type JotCall = {
    /** The chat's id (start_call takes it); the message's lot_id is the chat's hash. */
    lot?: number;
    author: number;
    start: number;
    end: number;
    active: number;
    /** 1 while the call goes on and the apps can join it (a LiveKit call). */
    joinable?: number;
};

/** Unread on opening a talk: the 'new messages' line. */
export type UnreadInfo = {
    count: number;
    /** Id of the first unread message. */
    firstId: number;
};

/** Messages of the open talk. */
export type JotsState = {
    data: {
        params?: Loose;
        jots: Jot[];
    };
    index?: number;
    unread?: UnreadInfo;
};

/** A conversation action NEO handles (gear menu). */
export type ConvoAction = {
    id: string;
    title: string;
    icon: string;
    iconOn?: string;
    value?: boolean;
    destructive?: boolean;
};

/** Inbox / direct / ... tab of the conversations list. */
export type MessengerMenuItem = Loose & { name: string; title: string };

export type AddButtons = ReactElement[] | ReactElement | null | undefined;
