import { useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { Pressable, Row, View } from 'app/design/view';
import { Text } from 'app/design/typography';
import { Modal, NeoButton } from 'app/design/controls';
import { BlockWrapper } from 'app/components/block-wrapper';
import Form from 'app/components/form';
import { Icon } from 'app/ui/atoms/icon';
import Switcher from 'app/ui/atoms/switcher';
import Time from 'app/ui/atoms/time';
import Confirm from 'app/ui/molecules/dialogs/confirm';
import Msg from 'app/ui/molecules/dialogs/msg';
import { answerItem, answerMessage } from 'app/lib/connectors-answer';
import { fetcher } from 'app/lib/fetcher';
import { cn, decodeTextNode } from 'app/lib/util';
import CopyRow from './copy-row';
import type {
    ConnectorsAgent, ConnectorsAgents, ConnectorsApp, ConnectorsApps, ConnectorsClient, ConnectorsCreatedToken,
    ConnectorsData, ConnectorsToken, ConnectorsTokens,
} from './connectors.types';

const BLOCK_URL = '/api.php?r=system/account_settings_connectors/TemplServiceAccount';
const MUTED = 'text-sm text-muted-foreground';

/** An action of a UNA grid (BxDolGridAgentsClients, BxDolGridApiTokens). */
const gridUrl = (object: string, action: string, id?: number, extra = '') =>
    `/api.php?r=system/perfom_action_api/TemplServiceGrid/&params[]=&o=${object}&a=${action}${id ? `&ids[]=${id}` : ''}${extra}`;

const refusal = (response: any) => decodeTextNode(answerMessage(response));

function ClientCard({ client, copyLabel }: Readonly<{ client: ConnectorsClient; copyLabel: string }>) {
    return (
        <View className="min-w-0 gap-3 rounded-xl p-4 shadow-card-outline dark:shadow-card-outline-deep sm:flex-1">
            <View className="gap-0.5">
                <Text role="heading" aria-level={3} className="text-base font-semibold text-foreground">{decodeTextNode(client.title)}</Text>
                <Text className={MUTED}>{decodeTextNode(client.for)}</Text>
            </View>
            <Text className="text-sm text-foreground sm:flex-1">{decodeTextNode(client.text)}</Text>
            <CopyRow value={client.value} label={decodeTextNode(copyLabel)} inputLabel={decodeTextNode(client.title)} showLabel />
        </View>
    );
}

function Section({ title, info, action, children }: Readonly<{ title: string; info: string; action?: ReactNode; children?: ReactNode }>) {
    return (
        <View className="gap-2">
            <Row className="items-start justify-between gap-3">
                <View className="min-w-0 flex-1 gap-1">
                    <Text role="heading" aria-level={3} className="text-base font-semibold text-foreground">{decodeTextNode(title)}</Text>
                    <Text className={MUTED}>{decodeTextNode(info)}</Text>
                </View>
                {action}
            </Row>
            {children}
        </View>
    );
}

/** A row of a list: its name over its details, and its controls, under them on a phone. */
function ListRow({ first, title, details, children }: Readonly<{ first: boolean; title: string; details?: ReactNode; children: ReactNode }>) {
    return (
        <View className={cn('gap-2 py-3 sm:flex-row sm:items-center sm:gap-4', !first && 'border-t border-border')}>
            <View className="min-w-0 gap-0.5 sm:flex-1">
                <Text numberOfLines={1} className="text-sm font-medium text-foreground">{title}</Text>
                {details}
            </View>
            <Row className="flex-wrap items-center gap-2">{children}</Row>
        </View>
    );
}

function TokenDetails({ token, texts }: Readonly<{ token: ConnectorsToken; texts: ConnectorsTokens }>) {
    return (
        <Text className={MUTED}>
            {token.hint}
            {token.profile ? ` · ${token.profile}` : ''}
            {' · '}
            {token.last_used ? <>{decodeTextNode(texts.txt_last_used)}: <Time ts={token.last_used} stylesName={MUTED} /></> : decodeTextNode(texts.txt_never_used)}
            {token.expired ? ` · ${decodeTextNode(texts.txt_expired)}` : null}
            {token.expires && !token.expired ? <>{' · '}{decodeTextNode(texts.txt_expires)}: <Time ts={token.expires} format="datetime" stylesName={MUTED} /></> : null}
        </Text>
    );
}

function CreatedToken({ created }: Readonly<{ created: ConnectorsCreatedToken }>) {
    const copy = decodeTextNode(created.txt_copy);
    const token = decodeTextNode(created.txt_token);
    const url = decodeTextNode(created.txt_mcp_url);
    return (
        <View className="gap-4">
            <Text className="text-sm text-foreground">{decodeTextNode(created.txt_once)}</Text>
            <View className="gap-2">
                <Text className="text-sm font-medium text-label-foreground">{token}</Text>
                <CopyRow value={created.token} label={copy} inputLabel={token} showLabel />
            </View>
            <Text className="text-sm text-foreground">{decodeTextNode(created.txt_header)}</Text>
            <View className="gap-2">
                <Text className="text-sm font-medium text-label-foreground">{url}</Text>
                <CopyRow value={created.mcp_url} label={copy} inputLabel={url} showLabel />
            </View>
        </View>
    );
}

/** What is open over the page: a form of UNA's (a new token, a name), or the token it made. */
type Dialog = { form: any; error?: string } | { created: ConnectorsCreatedToken };

type Question = { title: string; ok: string; run: () => Promise<any> };

/**
 * Account settings > Connectors (system/account_settings_connectors), as on the UNA site: how to connect an AI
 * assistant, the connected ones, and under a fold the access tokens and the sites and apps the account signed in to.
 */
export default function Connectors({ data, blockWrapperProps }: Readonly<{ data?: ConnectorsData; blockWrapperProps?: any }>) {
    const { t } = useTranslation();
    // The block as it is after a change here, until the page brings a newer one.
    const [loaded, setLoaded] = useState<{ source?: ConnectorsData; data?: ConnectorsData }>({});
    const [open, setOpen] = useState(!!data?.open);
    const [busy, setBusy] = useState('');
    const [dialog, setDialog] = useState<Dialog | null>(null);
    const [question, setQuestion] = useState<Question | null>(null);
    const [message, setMessage] = useState('');

    const block = loaded.data && loaded.source === data ? loaded.data : data;
    if (!block?.tokens)
        return null;

    const { clients, tokens } = block;
    const agents: ConnectorsAgents | null = Array.isArray(block.agents) ? null : block.agents;
    const apps: ConnectorsApps | null = Array.isArray(block.apps) ? null : block.apps;
    const failed = t('Something didn’t go as planned. Please try again or reload the page.');

    const reload = async () => {
        const fresh = answerItem(await fetcher(BLOCK_URL), 'connectors')?.data;
        if (fresh)
            setLoaded({ source: data, data: fresh });
    };

    /** Runs a change and shows the list as UNA has it then; `undo` takes back what was shown ahead of a change that failed. */
    const change = async (key: string, run: () => Promise<any>, undo?: () => void) => {
        if (busy)
            return;
        setBusy(key);
        try {
            const response = await run();
            const refused = refusal(response) || (response?.data?.disconnected === false ? failed : '');
            if (refused) {
                undo?.();
                setMessage(refused);
            }
            // The answer is known: a failed refresh only leaves the list as it is.
            await reload().catch(() => undefined);
        } catch {
            undo?.();
            setMessage(failed);
        } finally {
            setBusy('');
        }
    };

    const openForm = async (key: string, url: string) => {
        if (busy)
            return;
        setBusy(key);
        try {
            const response = await fetcher(url);
            const form = answerItem(response, 'form');
            if (form)
                setDialog({ form });
            else
                setMessage(refusal(response) || failed);
        } catch {
            setMessage(failed);
        } finally {
            setBusy('');
        }
    };

    const submitForm = async (form: any, body: FormData) => {
        try {
            const response = await fetcher([form.request.url, '', body]);
            const created = answerItem(response, 'api_token_created')?.data;
            const next = answerItem(response, 'form');
            const error = refusal(response);
            if (created)
                setDialog({ created });
            else if (next || error || !Array.isArray(response?.data)) {
                setDialog({ form: next || form, error: error || (next ? '' : failed) });
                return;
            } else
                setDialog(null);
        } catch {
            setDialog({ form, error: failed });
            return;
        }
        // The change is saved: a failed refresh only leaves the old list on the page.
        await reload().catch(() => undefined);
    };

    const setPublic = (agent: ConnectorsAgent, value: boolean) => {
        if (!agents || busy)
            return;
        const items = agents.items.map((item) => (item.id === agent.id ? { ...item, public: value } : item));
        setLoaded({ source: data, data: { ...block, agents: { ...agents, items } } });
        void change(`public${agent.id}`, () => fetcher(gridUrl(agents.object, 'enable', agent.id, `&checked=${value ? 1 : 0}`)), () => setLoaded({ source: data, data: block }));
    };

    const askDelete = (object: string, id: number, name: string, ok: string) => setQuestion({
        title: `${name}\n${t('Are you sure?')}`,
        ok,
        run: () => fetcher(gridUrl(object, 'delete', id)),
    });

    const askDisconnectApp = (list: ConnectorsApps, app: ConnectorsApp) => setQuestion({
        title: decodeTextNode(app.confirm),
        ok: decodeTextNode(list.txt_disconnect),
        run: () => {
            const body = new FormData();
            body.append('client_id', app.client_id);
            body.append('csrf_token', list.csrf_token);
            return fetcher([list.request_url, '', body]);
        },
    });

    const acceptQuestion = () => {
        if (!question)
            return;
        setQuestion(null);
        void change('question', question.run);
    };

    const dialogTitle = dialog ? decodeTextNode('created' in dialog ? dialog.created.title : dialog.form.title || '') : '';

    // The web and the native dialog are untyped and take different props (`autoHeight` is the web's).
    const confirmProps: any = {
        onVisible: !!question,
        title: question?.title,
        titleOk: question?.ok,
        handleOk: acceptQuestion,
        handleCancel: () => setQuestion(null),
        autoHeight: true,
    };

    return (
        <BlockWrapper {...blockWrapperProps}>
            <Modal
                title={dialogTitle}
                onVisible={!!dialog}
                onClose={() => setDialog(null)}
                // The token is shown once: a press beside the window must not lose it.
                outerClickClose={!dialog || !('created' in dialog)}
                skipUnsavedGuard={!!dialog && 'created' in dialog}
                scrollable
            >
                {dialog && 'created' in dialog ? <CreatedToken created={dialog.created} /> : null}
                {dialog && 'form' in dialog ? (
                    <View className="gap-4">
                        {dialog.error ? <Text role="alert" className="text-sm text-destructive">{dialog.error}</Text> : null}
                        <Form {...dialog.form} onFormSubmit={(body: FormData) => submitForm(dialog.form, body)} />
                    </View>
                ) : null}
            </Modal>
            <Confirm {...confirmProps} />
            <Msg onVisible={!!message} title={message} handleOk={() => setMessage('')} />

            <View className="gap-6">
                <View className="gap-4">
                    <Text className="text-base text-foreground">{decodeTextNode(block.info)}</Text>
                    {clients.length ? (
                        <View className="gap-4 sm:flex-row">
                            {clients.map((client) => <ClientCard key={client.name} client={client} copyLabel={block.txt_copy} />)}
                        </View>
                    ) : null}
                </View>

                {agents ? (
                    <Section title={agents.title} info={agents.info}>
                        <View>
                            {agents.items.map((agent, index) => (
                                <ListRow
                                    key={agent.id}
                                    first={!index}
                                    title={agent.name}
                                    details={<Text className={MUTED}>{decodeTextNode(agents.txt_last_used)}: <Time ts={agent.last_used} stylesName={MUTED} /></Text>}
                                >
                                    <Switcher
                                        size="small"
                                        value={agent.public}
                                        label={`${decodeTextNode(agents.txt_public)}: ${agent.name}`}
                                        onValueChange={(value) => setPublic(agent, value)}
                                        className="mr-2 gap-2"
                                    >
                                        <Text className={MUTED}>{decodeTextNode(agents.txt_public)}</Text>
                                    </Switcher>
                                    <NeoButton
                                        controlSize="small"
                                        label={decodeTextNode(agents.txt_edit)}
                                        loading={busy === `edit${agent.id}`}
                                        onPress={() => openForm(`edit${agent.id}`, gridUrl(agents.object, 'edit', agent.id))}
                                    />
                                    <NeoButton
                                        controlSize="small"
                                        label={decodeTextNode(agents.txt_disconnect)}
                                        onPress={() => askDelete(agents.object, agent.id, agent.name, decodeTextNode(agents.txt_disconnect))}
                                    />
                                </ListRow>
                            ))}
                        </View>
                    </Section>
                ) : null}

                <View className="gap-4">
                    <Pressable
                        accessibilityRole="button"
                        aria-expanded={open}
                        onPress={() => setOpen(!open)}
                        className="flex-row items-center gap-2 self-start rounded-md py-1"
                    >
                        <Icon icon={open ? 'ChevronDown' : 'ChevronRight'} size={18} className="text-muted-foreground" />
                        <Text className="text-base font-semibold text-foreground">{decodeTextNode(block.txt_advanced)}</Text>
                    </Pressable>
                    {open ? (
                        <View className="gap-6">
                            <Section
                                title={tokens.title}
                                info={tokens.info}
                                action={(
                                    <NeoButton
                                        controlSize="small"
                                        image="Plus"
                                        label={decodeTextNode(tokens.txt_add)}
                                        loading={busy === 'add'}
                                        onPress={() => openForm('add', gridUrl(tokens.object, 'add'))}
                                    />
                                )}
                            >
                                {tokens.items.length ? (
                                    <View>
                                        {tokens.items.map((token, index) => (
                                            <ListRow key={token.id} first={!index} title={token.title} details={<TokenDetails token={token} texts={tokens} />}>
                                                <NeoButton
                                                    controlSize="small"
                                                    label={decodeTextNode(tokens.txt_revoke)}
                                                    onPress={() => askDelete(tokens.object, token.id, token.title, decodeTextNode(tokens.txt_revoke))}
                                                />
                                            </ListRow>
                                        ))}
                                    </View>
                                ) : null}
                            </Section>
                            {apps ? (
                                <Section title={apps.title} info={apps.info}>
                                    <View>
                                        {apps.items.map((app, index) => (
                                            <ListRow key={app.client_id} first={!index} title={app.title}>
                                                <NeoButton controlSize="small" label={decodeTextNode(apps.txt_disconnect)} onPress={() => askDisconnectApp(apps, app)} />
                                            </ListRow>
                                        ))}
                                    </View>
                                </Section>
                            ) : null}
                        </View>
                    ) : null}
                </View>
            </View>
        </BlockWrapper>
    );
}
