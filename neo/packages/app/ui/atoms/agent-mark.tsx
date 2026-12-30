import { Platform } from 'react-native';
import { Text } from 'app/design/typography';

/** The AI assistant that added a record in its author's name, as UNA sends it (`BxDolAgentMark::get`). */
export type AgentMarkData = {
    name: string;
    /** Others see it too. */
    public: boolean;
    /** Translated, ready to show: "via Claude". */
    text: string;
    /** Why only the viewer sees it; empty for a public one. */
    hint?: string;
};

const isWeb = Platform.OS === 'web';

/** "via Claude" next to an author's name; nothing when no assistant added the record. */
export default function AgentMark({ agent }: Readonly<{ agent?: AgentMarkData | null }>) {
    if (!agent?.text) return null;
    return (
        <Text
            className="text-xs text-muted-foreground shrink min-w-0"
            numberOfLines={1}
            accessibilityLabel={agent.hint ? `${agent.text}. ${agent.hint}` : agent.text}
            {...(isWeb && agent.hint ? { title: agent.hint } : {})}
        >
            {agent.text}
        </Text>
    );
}
