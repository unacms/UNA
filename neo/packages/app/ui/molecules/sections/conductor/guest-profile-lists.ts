interface Block {
    id: number | string
    hidden_on?: string[] | false
    content?: { type?: string; data?: { request_url?: string } }[]
}

function isList(block: Block) {
    const element = block.content?.[0]
    return element?.type === 'browse' || element?.type === 'browse_list'
}

/** A profile tab can contain several independently paged lists. Keep the
 * surrounding Studio blocks in order and give each list its own scene. */
export function profileListSections<T extends Block>(blocks: T[] | undefined, tier?: string) {
    if (!Array.isArray(blocks)) return null
    const lists = blocks.filter(isList)
    if (lists.length < 2 || lists.some(block => !block.content?.[0]?.data?.request_url)) return null

    const sections: { list: T; before: T[]; after: T[] }[] = []
    const before: T[] = []
    for (const block of blocks) {
        if (!isList(block)) {
            const last = sections.at(-1)
            if (last) last.after.push(block)
            else before.push(block)
            continue
        }
        if (tier && Array.isArray(block.hidden_on) && block.hidden_on.includes(tier)) continue
        sections.push({ list: block, before: sections.length ? [] : before, after: [] })
    }
    return { sections, standalone: sections.length ? [] : before, primary: lists[0] }
}
