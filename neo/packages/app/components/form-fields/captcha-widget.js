import { useMemo, useState } from 'react'
import { WebView } from 'react-native-webview'
import { UNA_URL } from 'app/config'
import { Modal, NeoButton } from 'app/design/controls'
import { captchaDocument } from 'app/lib/form/captcha'

export default function CaptchaWidget({ captcha: { provider, sitekey, retry }, caption, solved, onResult }) {
    const [open, setOpen] = useState(false)
    const source = useMemo(() => ({
        html: captchaDocument(provider, sitekey),
        baseUrl: UNA_URL + '/',
    }), [provider, sitekey])
    const finish = token => {
        setOpen(false)
        onResult(token)
    }
    return (
        <>
            <NeoButton label={solved ? retry : caption} image={solved ? 'Check' : undefined} onPress={() => setOpen(true)} />
            {open && (
                <Modal onVisible title={caption} onClose={() => setOpen(false)} scrollable={false}>
                    <WebView
                        source={source}
                        incognito
                        originWhitelist={['*']}
                        onShouldStartLoadWithRequest={request =>
                            request.isTopFrame === false || request.url === source.baseUrl || request.url === 'about:blank'}
                        onMessage={event => finish(event.nativeEvent.data)}
                        onError={() => finish('')}
                    />
                </Modal>
            )}
        </>
    )
}
