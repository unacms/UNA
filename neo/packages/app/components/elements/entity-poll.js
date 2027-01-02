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
import RadioButton from 'app/ui/atoms/radiobutton';
import { getColor } from 'app/components/elements/chart';
import { NeoButton } from 'app/design/controls'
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
                                        <View className=" rounded-lg overflow-hidden " style={{ width: item2.width, backgroundColor: backgroundColor2[index] }}></View>
                                    </Row>
                                    <View className="min-h-12 rounded-lg" style={{ width: 12, backgroundColor: backgroundColor2[index] }}></View>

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
            case 'VOTE':
                return { ...state, isShowResults: false, isVoted: true, value: action.value, results: [] };
            case 'SET_RESULTS':
                return { ...state, isShowResults: true, results: action.payload };
            default:
                return state;
        }
    }

    const [state, dispatch] = useReducer(reducer, initialState);

    const submitting = useRef(false);
    const [pending, setPending] = useState(false);
    const [failed, setFailed] = useState(false);

    const vote = async (value) => {
        if (submitting.current || state.isVoted || disabled) return;
        submitting.current = true;
        setPending(true);
        setFailed(false);
        try {
            const params = encodeURIComponent(JSON.stringify({ s: data.object, o: value, value: 1 }));
            const response = await fetcher(`/api.php?r=system/do/TemplVoteServices&params[]=${params}`);
            if (!response?.data?.is_voted) {
                setFailed(true);
                return;
            }
            dispatch({ type: 'VOTE', value });
            const results = await fetcher(`${data.request_results || results_url}/&params[]=${data.id}`);
            if (Array.isArray(results?.data) && results.data.length) {
                dispatch({ type: 'SET_RESULTS', payload: results.data });
            } else {
                setFailed(true);
            }
        } catch {
            setFailed(true);
        } finally {
            submitting.current = false;
            setPending(false);
        }
    };

    const totalVotes = Array.isArray(state.results) ? state.results.reduce((sum, item) => sum + Number(item.votes.count), 0) : 0;

    return (
        
        <View className='w-full p-3 rounded-xl bg-muted/50 gap-1.5'>
        <Row className='items-center justify-between w-full gap-x-2 flex-wrap '>
            {showTitle && <Text className="text-foreground p-1 rounded-xl  text-lg tracking-tight font-semibold">{data.title}</Text>}
            {/* Hidden results are hidden only until the vote. */}
            {((!data.is_hidden_results || state.isVoted) && totalVotes > 0) && (
                
                    <NeoButton
                        label={state.isShowResults ? t('poll_show_poll') : t('poll_show_results')}
                        controlSize="small"
                        classNames={{ root: 'self-center' }}
                        onPress={() => dispatch({ type: 'TOGGLE_RESULTS' })}
                    />
                
            )}
            {onDelete && (<NeoButton onPress={() => { onDelete(data.id) }} image="X" borderShape="circle" controlSize="small" accessibilityLabel={t('Delete')} expoUI={false} classNames={{ root: 'self-center' }} />)}
        </Row>
            {failed && <Text accessibilityRole="alert" className="text-destructive">{t('Something went wrong')}</Text>}
            {state.isShowResults && <Results data={state.results} />}

            {!!data.subentries && !state.isShowResults && data.subentries.map((item2, index) => (
                <Row key={`lbl-${index}`} className={cn(
                    'items-center border border-border/60 bg-card rounded-lg',
                    state.isVoted && 'opacity-50',
                    !disabled && !state.isVoted && 'web:hover:border-ring web:hover:ring web:active:bg-muted',
                )}>
                    <RadioButton
                        value={item2.entry_id}
                        status={item2.id == state.value ? 'checked' : 'unchecked'}
                        title={item2.title}
                        disabled={pending || state.isVoted || disabled}
                        onPress={disabled || pending || state.isVoted ? undefined : () => vote(item2.id)}
                    />
                </Row>
            ))}
        </View>
    );
}

export default function ElementEntityPoll({ data, block, blockWrapperProps, priorityCover }) {
    const guest = Array.isArray(data.guest_polls);
    const attachments = guest ? data.guest_polls : data.attached_polls;
    if (Array.isArray(attachments)) {
        return (
            <BlockWrapper {...blockWrapperProps}>
                <View className="gap-2">
                    {attachments.map(poll => (
                        <PollItem key={poll.id} data={poll} showTitle disabled={guest} />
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
