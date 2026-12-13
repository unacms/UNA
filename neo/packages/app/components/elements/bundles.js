import { useState } from 'react'
import ElementMsg from './msg'
import { BlockWrapper } from 'app/components/block-wrapper'
import { NeoButton } from 'app/design/controls';
import { fetcher } from 'app/lib/fetcher';
import { Row } from 'app/design/view';
import { Text } from 'app/design/typography';
import { CardList } from 'app/ui/molecules/page/card'
import { useTranslation } from 'react-i18next'
import { useRouter, redirectTo } from 'app/lib/hooks/router'

function ElementBundle({ data }) {
    const { t } = useTranslation()
    const router = useRouter();
    const [error, setError] = useState('')
    const button = data.buttons?.[0]
    const handlePurchase = async () => {
        setError('')
        let res
        try {
            res = await fetcher('/api.php?r=' + button.request_url)
        } catch {
            setError(t('Something went wrong'))
            return
        }
        if (res?.data?.url) {
            redirectTo(router, res.data.url)
            return
        }
        const message = res?.data?.[0]
        const detail = message?.type === 'msg' && typeof message.data === 'string' ? message.data.trim() : ''
        setError(detail || t('Something went wrong'))
    }

    return (
        <CardList className="w-[250px]" padding="p-3 sm:p-2 items-center gap-y-4">
            <Text className="font-semibold text-4xl tracking-tight text-secondary-foreground">{data.title}</Text>
            <Row><Text className="text-2xl font-semibold text-foreground">{t(data.currency_code)} {data.price}</Text></Row>
            {button?.request_url && button.title ? (
                <NeoButton style="borderedProminent" width="fill" label={button.title} onPress={handlePurchase} classNames={{ root: 'self-stretch flex-none' }} />
            ) : null}
            {error ? <Text accessibilityRole="alert">{error}</Text> : null}
        </CardList>
    )
}


export default function ElementBundles({ data, blockWrapperProps }) {
    // Credits sends the normal UNA message block inside bundles when the catalogue is empty.
    const bundles = Array.isArray(data) ? data.filter(Boolean) : []
    if (!bundles.length)
        return null
    if (bundles[0].type === 'msg')
        return <ElementMsg {...bundles[0]} data={bundles[0].data ?? ''} blockWrapperProps={blockWrapperProps} />

    return (
        <BlockWrapper {...blockWrapperProps}>
            <Row className=" gap-3 flex-wrap justify-center">
                {
                    bundles.map((item, index) => {
                        return <ElementBundle key={item.id || item.name || item.title || index} data={item} />
                    })
                }
            </Row>
        </BlockWrapper>
    );
}
