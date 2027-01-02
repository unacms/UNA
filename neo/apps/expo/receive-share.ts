import { Platform } from 'react-native'
import { cacheDirectory, copyAsync, deleteAsync, makeDirectoryAsync } from 'expo-file-system/legacy'
import { clearSharedPayloads, getSharedPayloads } from 'expo-sharing'
import { offerShare } from 'app/lib/navigation/pending-share'
import { sharedMessage, type SharedMedia } from 'app/lib/navigation/shared-message'
import { appSetting } from 'app/lib/util/settings'

// The extension owns its files until clearSharedPayloads(). Only copy them when
// the member picks a chat and asks to attach them. Never resolve web links here.
async function prepare(media: SharedMedia[]) {
    if (!media.length) return { assets: [], discard: () => {} }
    if (!cacheDirectory) throw new Error('No cache directory')
    const directory = cacheDirectory + 'share-' + Date.now() + '-' + Math.random().toString(36).slice(2) + '/'
    const discard = () => { void deleteAsync(directory, { idempotent: true }).catch(() => {}) }
    const assets: SharedMedia[] = []
    try {
        await makeDirectoryAsync(directory)
        for (const item of media) {
            const uri = directory + item.fileName
            await copyAsync({ from: item.uri, to: uri })
            assets.push({ ...item, uri })
        }
        return { assets, discard }
    } catch (error) {
        discard()
        throw error
    }
}

export function receiveShare(): string {
    const page = appSetting('messenger', 'url')
    const clear = () => {
        try { clearSharedPayloads() } catch { /* The OS may have already removed the files. */ }
    }
    if (!page) {
        clear()
        return '/'
    }
    let message = null
    try {
        const payloads = getSharedPayloads()
        if (!payloads.length) return '/'
        message = sharedMessage(payloads, Platform.OS)
    } catch {
        // A revoked URI is handled like other unsupported content.
    }
    const media = message?.media ?? []
    offerShare({ message, clear, prepare: () => prepare(media) })
    return page
}
