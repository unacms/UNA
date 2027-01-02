import { useEffect, useRef } from 'react'
import { captchaConfig } from 'app/lib/form/captcha'

const scripts = new Map()

function loadProvider({ api, script }) {
    if (window[api]?.render) return Promise.resolve(window[api])
    if (!scripts.has(api)) {
        const ready = '__unaReady_' + api
        const element = document.createElement('script')
        scripts.set(api, new Promise((resolve, reject) => {
            window[ready] = () => {
                delete window[ready]
                resolve(window[api])
            }
            element.onerror = () => {
                delete window[ready]
                scripts.delete(api)
                element.remove()
                reject(new Error(api))
            }
            element.src = script + '?render=explicit&onload=' + ready
            document.head.appendChild(element)
        }))
    }
    return scripts.get(api)
}

export default function CaptchaWidget({ captcha: { provider, sitekey }, onResult }) {
    const host = useRef(null)
    useEffect(() => {
        const config = captchaConfig(provider, sitekey)
        if (!config) return
        let active = true
        let widget
        let api
        const container = document.createElement('div')
        host.current.appendChild(container)
        const complete = token => { if (active) onResult(token) }
        const failed = () => complete('')
        loadProvider(config).then(instance => {
            if (!active) return
            api = instance
            widget = api.render(container, {
                sitekey,
                size: config.invisible ? 'invisible' : 'compact',
                callback: complete,
                'expired-callback': failed,
                'error-callback': failed,
            })
            if (config.invisible) return api.execute(widget)
        }).catch(failed)
        return () => {
            active = false
            if (widget != null) {
                if (api.remove) api.remove(widget)
                else api.reset(widget)
            }
            container.remove()
        }
    }, [provider, sitekey, onResult])
    return <div ref={host} />
}
