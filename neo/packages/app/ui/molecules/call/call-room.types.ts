export type CallRoomProps = {
    /** LiveKit server URL and the member's token for the call's room, from UNA. */
    url: string;
    token: string;
    /** Start with the camera off. */
    audioOnly: boolean;
    /** The member left, or the connection ended. */
    onLeave: () => void;
    /** The room could not connect (server, address or token): the window closes. */
    onError: () => void;
};
