import { View, Row } from 'app/design/view'
import Link from 'app/ui/atoms/link'
import { Text } from 'app/design/typography'
import { Icon } from 'app/ui/atoms/icon'
import { BlockWrapper } from 'app/components/block-wrapper'
import { formatFileSize } from 'app/lib/util'
import { classifyAttachments } from 'app/lib/market-attachments'
import { useTranslation } from 'react-i18next'

function DownloadCard({ title, size, href, featured = false }) {
    const sizeLabel = formatFileSize(size) || null
    return (
        <Link href={href}>
            <Row className=" gap-x-3 my-1 items-center justify-start">
                {featured ? (
                    <View className="">
                        <Icon icon="Check" size={20} className="text-emerald-500" />
                    </View>
                ) : <View className="">
                <Icon icon="Dot" size={20} className="text-text-foreground" />
            </View>}

                <Text className="text-sm  text-foreground" numberOfLines={1}>
                    {title}{sizeLabel ? ` (${sizeLabel})` : ''}
                </Text>

            </Row>
        </Link>
    )
}

function Section({ title, children }) {
    if (!children) return null
    return (
        <View className="w-full gap-3">
            <Text className="text-xl font-semibold text-foreground">{title}</Text>
            {children}
        </View>
    )
}

export default function ElementMarketAttachments({ data, blockWrapperProps }) {
    const { t } = useTranslation()
    const { latest, older, updates } = classifyAttachments(data)

    if (!latest && older.length === 0 && updates.length === 0) {
        return null
    }

    return (
        <BlockWrapper {...blockWrapperProps}>
            <View className="w-full mx-auto  gap-8 lg:p-4 p-2">
                {latest ? (
                    <Section title={t('Latest version')}>
                        <Row className="flex-wrap">
                            <View className="p-1 w-full sm:w-1/2 lg:w-1/3">
                                <DownloadCard
                                    title={latest.title}
                                    size={latest.size || latest.file_size}
                                    href={latest.downloadUrl}
                                    featured
                                />
                            </View>
                        </Row>
                    </Section>
                ) : null}

                {older.length > 0 ? (
                    <Section title={t('Older versions')}>
                        <View className="flex-wrap -m-1">
                            {older.map((item, index) => (
                               
                                    <DownloadCard
                                        key={index}
                                        title={item.title}
                                        size={item.size || item.file_size}
                                        href={item.downloadUrl}
                                    />
                               
                            ))}
                        </View>
                    </Section>
                ) : null}

                {updates.length > 0 ? (
                    <Section title={t('Updates')}>
                        <View className="flex-wrap -m-1">
                            {updates.map((item, index) => (
                               
                                    <DownloadCard
                                        key={index}
                                        title={item.title}
                                        size={item.size || item.file_size}
                                        href={item.downloadUrl}
                                    />
                               
                            ))}
                        </View>
                    </Section>
                ) : null}
            </View>
        </BlockWrapper>
    )
}
