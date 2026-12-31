import { View, Row } from 'app/design/view';
import Image, { POST_ENTRY_COVER_SIZES, POST_ENTRY_COVER_WIDTH_CAP } from 'app/ui/atoms/image';
import { getCoverAspectClass } from 'app/lib/image/upload-settings';
import { Text, H1C } from 'app/design/typography';
import { appSetting, cn, getYouTubeVideoId } from 'app/lib/util'
import Video from 'app/ui/atoms/video';
import Youtube from 'app/ui/molecules/content/youtube'
import { fetcher } from 'app/lib/fetcher';
import { useReducer, useRef, useState } from 'react'
import { useTranslation } from 'react-i18next'
import Checkbox from 'app/ui/atoms/checkbox';
import RadioButton from 'app/ui/atoms/radiobutton';
import { getColor } from 'app/components/elements/chart';
import { Input, NeoButton } from 'app/design/controls'
import { BlockWrapper } from 'app/components/block-wrapper'

function Results({ data }) {
    const { t } = useTranslation()
    if (data) {
        const backgroundColor = appSetting('theme', 'profile_colors');
        const backgroundColor2 = backgroundColor.map(color => getColor(color));

        return (
            
                <View className="w-full ">
                    {data.map((item2, index) => {
                        return (
                            <Row className="items-start w-full mt-2" key={'chk' + index}>
                                <Row className="w-full min-h-12 border border-transparent rounded-lg overflow-hidden">
                                    <Row className='absolute w-full min-h-12 gap-x-0.5  '>
                                        <View className=" rounded-lg overflow-hidden " style={{ width: item2.width, backgroundColor: backgroundColor2[index % backgroundColor2.length] }}></View>
                                    </Row>
                                    <View className="min-h-12 rounded-lg" style={{ width: 12, backgroundColor: backgroundColor2[index % backgroundColor2.length] }}></View>

                                    <View className='w-full items-center justify-center py-1.5 px-2 '>

                                        <Text numberOfLines={10} className="flex-wrap w-full text-foreground  font-semibold text-sm ">
                                            {item2.title}
                                        </Text>
                                        <Text className="font-medium flex-wrap w-full text-popover-foreground  text-xs">
                                            {item2.width} ({t('poll_vote_count', { count: Number(item2.votes.count) })})
                                        </Text>
                                    </View>
                                </Row>


                            </Row>
                        )
                    })}
                </View>
           
        );
    }
}

function PollBallot({ data, disabled, onSuccess }) {
    const { ballot, multiple_answers: multiple, allow_write_in: allowWriteIn } = data;
    const [choices, setChoices] = useState([]);
    const [writeIn, setWriteIn] = useState('');
    const [error, setError] = useState('');
    const [pending, setPending] = useState(false);
    const submitting = useRef(false);
    const canVote = ballot.can_vote && !disabled;
    const Option = multiple ? Checkbox : RadioButton;

    function choose(id) {
        if (!canVote || submitting.current) return;
        setError('');
        if (!multiple) {
            setWriteIn('');
            setChoices([id]);
            return;
        }
        setChoices(ids => ids.includes(id) ? ids.filter(value => value !== id) : [...ids, id]);
    }

    async function submit() {
        if (submitting.current || !canVote || (!choices.length && !writeIn.trim())) return;
        submitting.current = true;
        setPending(true);
        setError('');
        try {
            const path = '/api.php?r=' + ballot.request;
            const prepare = new FormData();
            prepare.append('content_id', String(data.id));
            prepare.append('prepare', '1');
            const ready = await fetcher([path, null, prepare]);
            if (ready?.data?.code !== 0 || typeof ready.data.token !== 'string') {
                setError(ready?.data?.message || ballot.invalid);
                return;
            }
            const body = new FormData();
            body.append('content_id', String(data.id));
            choices.forEach(id => body.append('option_ids[]', String(id)));
            if (allowWriteIn && writeIn.trim()) body.append('write_in', writeIn.trim());
            body.append('csrf_token', ready.data.token);
            const response = await fetcher([path, null, body]);
            if (response?.data?.code !== 0 || !Array.isArray(response.data.results)) {
                setError(response?.data?.message || ballot.invalid);
                return;
            }
            onSuccess(response.data.results);
        } catch {
            setError(ballot.invalid);
        } finally {
            submitting.current = false;
            setPending(false);
        }
    }

    return (
        <View className="gap-2">
            <Text className="text-muted-foreground">{ballot.instructions}</Text>
            {data.subentries.map(item => canVote ? (
                <Option
                    key={item.id}
                    title={item.title}
                    status={choices.includes(item.id) ? 'checked' : 'unchecked'}
                    value={item.id}
                    onPress={() => choose(item.id)}
                />
            ) : <Text key={item.id} className="text-foreground">{item.title}</Text>)}
            {canVote && allowWriteIn && (
                <View className="gap-1">
                    <Text className="text-muted-foreground">{ballot.write_label}</Text>
                    <Input
                        aria-label={ballot.write_label}
                        value={writeIn}
                        editable={!pending}
                        maxLength={255}
                        onChangeText={value => {
                            if (!multiple && value.trim()) setChoices([]);
                            setWriteIn(value);
                            setError('');
                        }}
                    />
                </View>
            )}
            {!!ballot.public_notice && <Text className="text-muted-foreground">{ballot.public_notice}</Text>}
            {!!error && <Text accessibilityRole="alert" className="text-destructive">{error}</Text>}
            {canVote && <NeoButton label={ballot.vote_label} onPress={submit} disabled={pending || (!choices.length && !writeIn.trim())} />}
        </View>
    );
}

export function PollItem({ data, showTitle, onDelete, disabled = false, results_url = '/api.php?r=bx_polls/get_block_results' }) {
    const { t } = useTranslation();
    const initialState = {
        isShowResults: data.is_performed,
        isVoted: data.is_performed,
        results: data.results,
        value: data.value
    };

    function reducer(state, action) {
        switch (action.type) {
            case 'SHOW_RESULTS':
                return { ...state, isShowResults: true };
            case 'TOGGLE_RESULTS':
                return { ...state, isShowResults: !state.isShowResults };
            case 'BALLOT':
                return { ...state, isShowResults: true, isVoted: true, results: action.results };
            case 'VOTE':
                return { ...state, isShowResults: true, isVoted: true, value: action.value };
            case 'SET_RESULTS':
                return { ...state, results: action.payload };
            default:
                return state;
        }
    }

    const [state, dispatch] = useReducer(reducer, initialState);

    const vote = async (value, results_url) => {
        dispatch({ type: 'VOTE', value: value });

        const sRequest = `/api.php?r=system/do/TemplVoteServices&params[]={"s":"${data.object}","o":${value},"value":1}`;
        await fetcher(sRequest);
        const sRequest1 = `${results_url}/&params[]=${data.id}`;
        const sResponse1 = await fetcher(sRequest1);
        if (sResponse1.data)
            dispatch({ type: 'SET_RESULTS', payload: sResponse1.data });
    };

    const totalVotes = state?.results ? state.results.reduce((acc, item) => acc + item.votes.count, 0) : 0;

    return (
        
        <View className='w-full p-3 rounded-xl bg-muted/50 gap-1.5'>
        <Row className='items-center justify-between w-full gap-x-2 flex-wrap '>
            {showTitle && <Text className="text-foreground p-1 rounded-xl  text-lg tracking-tight font-semibold">{data.title}</Text>}
            {/* Hidden results are hidden only until the vote. */}
            {((!data.is_hidden_results || state.isVoted) && !(data.ballot && state.isVoted) && totalVotes > 0) && (
                
                    <NeoButton
                        label={state.isShowResults ? t('poll_show_poll') : t('poll_show_results')}
                        controlSize="small"
                        classNames={{ root: 'self-center' }}
                        onPress={() => dispatch({ type: 'TOGGLE_RESULTS' })}
                    />
                
            )}
            {onDelete && (<NeoButton onPress={() => { onDelete(data.id) }} image="X" borderShape="circle" controlSize="small" accessibilityLabel={t('Delete')} expoUI={false} classNames={{ root: 'self-center' }} />)}
        </Row>
            {state.isShowResults && <Results data={state.results} />}

            {data.ballot && !state.isShowResults && (
                <PollBallot
                    key={data.id}
                    data={data}
                    disabled={disabled}
                    onSuccess={results => dispatch({ type: 'BALLOT', results })}
                />
            )}
            {!data.ballot && !!data.subentries && !state.isShowResults && data.subentries.map((item2, index) => (
                <Row key={`lbl-${index}`} className={cn(
                    'items-center border border-border/60 bg-card rounded-lg',
                    state.isVoted && 'opacity-50',
                    !disabled && !state.isVoted && 'web:hover:border-ring web:hover:ring web:active:bg-muted',
                )}>
                    <RadioButton
                        value={item2.entry_id}
                        status={item2.id == state.value ? 'checked' : 'unchecked'}
                        title={item2.title}
                        disabled={state.isVoted || disabled}
                        onPress={disabled || state.isVoted ? undefined : () => vote(item2.id, results_url)}
                    />
                </Row>
            ))}
        </View>
    );
}

export default function ElementEntityPoll({ data, block, blockWrapperProps, priorityCover }) {
    if (Array.isArray(data.guest_polls)) {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className="gap-2">
                    {data.guest_polls.map(poll => (
                        <PollItem key={poll.id} data={poll} showTitle disabled />
                    ))}
                </View>
            </BlockWrapper>
        );
    }
    const videoId = data.video_embed && getYouTubeVideoId(data.video_embed) || null;
    return (
        <BlockWrapper {...blockWrapperProps}><View className="w-full">
            <View className="w-full">
                {(!!data.video?.src_mp4) && <View className='w-full aspect-video rounded-xl overflow-hidden lg:mt-6'>
                    <Video poster={data.video.src_poster} src={data.video.src_mp4} cover={true} controls={true} muted={"muted"} />
                </View>}
                {(videoId) && <View className='w-full aspect-video rounded-xl overflow-hidden lg:mt-6'>
                    <Youtube videoId={videoId} />
                </View>}
                {(!!data.image && !data.video) && (
                    <View className={`w-full ${getCoverAspectClass(block?.module)} rounded-xl overflow-hidden lg:mt-6`}>
                        <Image
                            {...data.image}
                            alt={data.title}
                            className="u-cover"
                            view="cover"
                            {...(priorityCover ? { priority: 'high', loading: 'eager' } : {})}
                            sizes={POST_ENTRY_COVER_SIZES}
                            optimizedWidthCap={POST_ENTRY_COVER_WIDTH_CAP}
                        />
                    </View>
                )}
                <View className={"mx-auto w-full"}>
                    {/* The content title, as a post's. */}
                    <H1C>{data.title}</H1C>
                </View>
                <PollItem data={data} />
            </View>
        </View>
        </BlockWrapper>
    );
}
