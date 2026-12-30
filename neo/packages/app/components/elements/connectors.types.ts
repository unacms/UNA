/** A way to connect an assistant: the MCP address (web), or the message to send it (app). */
export interface ConnectorsClient {
    name: string;
    title: string;
    for: string;
    text: string;
    value: string;
}

export interface ConnectorsAgent {
    id: number;
    name: string;
    /** Others see which assistant added what it posts. */
    public: boolean;
    /** Unix timestamp, seconds. */
    last_used: number;
}

export interface ConnectorsAgents {
    /** The UNA grid whose actions change the list. */
    object: string;
    title: string;
    info: string;
    txt_public: string;
    txt_last_used: string;
    txt_edit: string;
    txt_disconnect: string;
    items: ConnectorsAgent[];
}

export interface ConnectorsToken {
    id: number;
    title: string;
    hint: string;
    /** 0 = not used yet. */
    last_used: number;
    /** 0 = never. */
    expires: number;
    expired: boolean;
    /** The profile the token is kept to, empty when it follows the active one. */
    profile: string;
}

export interface ConnectorsTokens {
    object: string;
    title: string;
    info: string;
    txt_add: string;
    txt_revoke: string;
    txt_last_used: string;
    txt_never_used: string;
    txt_expires: string;
    txt_expired: string;
    items: ConnectorsToken[];
}

export interface ConnectorsApp {
    client_id: string;
    title: string;
    /** "Disconnect Example?" */
    confirm: string;
}

export interface ConnectorsApps {
    title: string;
    info: string;
    txt_disconnect: string;
    request_url: string;
    csrf_token: string;
    items: ConnectorsApp[];
}

/** The `connectors` block's data (BxDolApiTokens::getBlockDataAPI). PHP sends an empty list as `[]`. */
export interface ConnectorsData {
    info: string;
    txt_copy: string;
    /** Empty while the MCP server is off. */
    clients: ConnectorsClient[];
    agents: ConnectorsAgents | [];
    txt_advanced: string;
    open: boolean;
    tokens: ConnectorsTokens;
    apps: ConnectorsApps | [];
}

/** The answer to a created token: the token is in it once. */
export interface ConnectorsCreatedToken {
    title: string;
    txt_once: string;
    txt_token: string;
    token: string;
    txt_header: string;
    txt_mcp_url: string;
    mcp_url: string;
    txt_copy: string;
}
