import Link from 'app/ui/atoms/link'
import Profile from 'app/ui/molecules/profile/profile'
import { Text } from 'app/design/typography'
import { View, Row } from 'app/design/view'
import { fetcher } from 'app/lib/fetcher';
import { useState } from 'react';
import { NeoButtonLink, NeoButton } from 'app/design/controls'
import Image from 'app/ui/atoms/image'
import ProfilesList from 'app/ui/molecules/profile/profile-list'
import { useTranslation } from 'react-i18next';
import { CardList } from 'app/ui/molecules/page/card'
import { tp } from 'app/lib/util'
import { Skeleton } from 'app/ui/atoms/skeleton'

export default function Unit(props) {
    const { t } = useTranslation();
    const [state, setState] = useState(false);

    const data = props.data
    // A loading list or an empty state's preview: the card's shape without its words and actions.
    const isSkeleton = !!data?.skeleton
    const friendsLabel = data.members_count > 0 ? tp("members", data?.members_count) : ''

    const processInvitation = async (request_url) => {
        await fetcher(request_url);
        setState(true);
    }

    if (state) return

    // for separate page
    if (props.unitType == 'invitations_in_context') {
        return (
            <CardList padding='p-2' className='mb-2 md:mb-0'>
                <Link className="context " href={data.url}>
                    <View className="flex-row sm:flex-col p-1">
                        <View className="aspect-square sm:aspect-video w-1/3 sm:w-full rounded-xl overflow-hidden items-center justify-center bg-muted-foreground/20">
                            <Image
                                {...data.cover}
                                alt={data.title}
                                view="cover"
                                className="absolute u-cover rounded-lg"
                                sizes='auto'
                            />

                        </View>
                        <View className="p-3  flex-auto items-between justify-between ">
                            <View>
                            <Skeleton visible={isSkeleton} className="h-4 w-3/4" rounded="rounded-md">
                                <Text numberOfLines={2} className="text-card-foreground tracking-tight web:hover:text-foreground web:hover:underline leading-tight font-semibold">
                                    {data.title}
                                </Text>
                            </Skeleton>
                                {isSkeleton ? <Skeleton visible className="h-6 w-1/2 my-3" rounded="rounded-md" /> : (
                                <Row className="items-center h-6 my-3">
                                    <View className="mr-2  h-6">
                                        <ProfilesList
                                            data={
                                                data.members_list
                                            }
                                            showEmpty={false}
                                            maxCount={3}
                                            displaySize="xs"
                                        />
                                    </View>
                                    {
                                        <Text className="truncate text-xs leading-tight flex-auto text-muted-foreground ">
                                            {friendsLabel}
                                        </Text>
                                    }
                                    <Text className=" bg-primary/10  rounded-md  px-1.5 py-1 text-xs flex-none items-center font-semibold text-muted-foreground ">
                                        {data.visibility != "3" ? t('Private') : t('Public')}
                                    </Text>
                                </Row>
                                )}
                            </View>
                            <View className="flex-row w-full gap-x-2">
                                {isSkeleton ? <Skeleton visible className="h-9 flex-1" rounded="rounded-lg" /> : null}
                                {!!data.callback_accept && <NeoButton style="borderedProminent" controlSize="small" width="fill" label={t('Accept')} expoUI={false} onPress={() => { processInvitation(data.callback_accept) }} />}
                                {!!data.callback_decline && <NeoButton controlSize="small" width="fill" label={t('Decline')} expoUI={false} onPress={() => { processInvitation(data.callback_decline) }} />}
                                {!!data.redirect_url && <NeoButtonLink href={data.redirect_url} controlSize="small" width="fill" label={data.redirect_title} />}
                            </View>
                        </View>
                    </View>
                </Link>
            </CardList>
        )
    }

    // The row's hover reaches 6px past it (`u-link-hitarea-lg`): rows keep that much room each side, so they sit
    // apart as the other lists' 44px rows do and their highlights never overlap.
    return (
        <View className="py-1.5">
        <Link variant='ghost' size='lg' href={data.url} emulate={true}>
            <View
                className=" flex-row gap-2 items-center max-w-4xl mx-auto w-full"
            >
                <Profile
                    url_avatar={data?.image?.src}
                    displayType="unit_wo_info"
                    displaySize="md"
                    display_name={data.title}
                />
                <View className="flex-row justify-between flex-auto items-center">
                    <Skeleton visible={isSkeleton} className="h-4 w-1/2" rounded="rounded-md">
                        <Text numberOfLines={2} className="text-sm leading-tight font-semibold text-card-foreground web:group-hover:text-foreground ">
                            {data.title}
                        </Text>
                    </Skeleton>
                    <View className="flex-none">
                        <Row className='gap-2'>
                            {!!data.callback_accept && <NeoButton style="borderedProminent" controlSize="mini" borderShape="capsule" label={t('Accept')} expoUI={false} onPress={() => { processInvitation(data.callback_accept) }} />}
                            {!!data.callback_decline && <NeoButton controlSize="mini" borderShape="circle" image="X" accessibilityLabel={t('Decline')} expoUI={false} onPress={() => { processInvitation(data.callback_decline) }} />}
                            {!!data.redirect_url && <NeoButtonLink href={data.redirect_url} controlSize="mini" width="fill" label={data.redirect_title} />}
                        </Row>
                    </View>
                </View>
            </View>
        </Link>
        </View>
    )
}

