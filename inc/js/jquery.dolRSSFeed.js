/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

(function ($) {
    const mediaNamespace = 'http://search.yahoo.com/mrss/';

    function webUrl(value) {
        if (!value)
            return '';
        try {
            const url = new URL(value);
            return /^https?:$/.test(url.protocol) && !url.username && !url.password ? url.href : '';
        } catch {
            return '';
        }
    }

    function feedLink(node) {
        const links = $(node).children('link');
        const alternate = links.filter('[rel="alternate"], :not([rel])').first();
        return webUrl(alternate.attr('href') || alternate.text());
    }

    // A group can contain several resolutions of one picture or a video and its poster.
    function preview(entry) {
        const media = name => Array.from(entry.getElementsByTagNameNS(mediaNamespace, name));
        const attachments = Array.from(entry.children).filter(node =>
            node.localName === 'enclosure' || (node.localName === 'link' && node.getAttribute('rel') === 'enclosure')
        );
        for (const node of [...attachments, ...media('content'), ...media('thumbnail')]) {
            const url = webUrl(node.getAttribute('url') || node.getAttribute('href'));
            const type = node.getAttribute('type') || '';
            if (!url || (type && !/^image\//i.test(type)))
                continue;
            if (type || node.localName === 'thumbnail' || node.getAttribute('medium') === 'image' || /\.(avif|gif|jpe?g|png|webp)([?#]|$)/i.test(url))
                return url;
        }
        return '';
    }

    function link(url) {
        const anchor = $('<a>').attr('href', url);
        if (!url.startsWith(sUrlRoot))
            anchor.attr({target: '_blank', rel: 'noopener noreferrer'});
        return anchor;
    }

    function image(url, alt) {
        return $('<img>').attr({alt, loading: 'lazy', referrerpolicy: 'no-referrer', src: url});
    }

    // Parse external descriptions in an inert template. Only create the elements we display.
    function description(markup) {
        const template = document.createElement('template');
        template.innerHTML = markup;
        const container = $('<div class="sys-rss-item-desc">');
        function append(node, parent, depth) {
            if (depth > 64)
                return;
            if (node.nodeType === Node.TEXT_NODE) {
                parent.append(document.createTextNode(node.data));
                return;
            }
            if (node.nodeType !== Node.ELEMENT_NODE || node.matches('script,style,iframe,object,svg,math,template'))
                return;

            if (node.localName === 'img') {
                const src = webUrl(node.getAttribute('src'));
                if (src)
                    parent.append(image(src, node.getAttribute('alt') || ''));
                return;
            }
            const href = node.localName === 'a' && webUrl(node.getAttribute('href'));
            if (href)
                parent = link(href).appendTo(parent);
            else if (node.matches('p,br,b,strong,i,em,u,s,code,pre,blockquote,ul,ol,li'))
                parent = $(document.createElement(node.localName)).appendTo(parent);
            node.childNodes.forEach(child => append(child, parent, depth + 1));
        }
        template.content.childNodes.forEach(node => append(node, container, 0));
        return container;
    }

    function renderItem(entry) {
        const row = $('<div class="sys-rss-item-wrapper">');
        const header = $('<div class="sys-rss-item-header bx-def-font-h2">').appendTo(row);
        const title = $(entry).children('title').first().text();
        const url = feedLink(entry);
        const heading = url ? link(url).appendTo(header) : header;
        const summary = $(entry).children('description,content,summary').first();
        const body = summary.attr('type') === 'text'
            ? $('<div class="sys-rss-item-desc">').text(summary.text())
            : description(summary.text());
        const src = preview(entry);
        if (src && !body.find('img').toArray().some(img => img.src === src))
            heading.append(image(src, '').addClass('sys-rss-item-image bx-def-margin-sec-bottom'));
        heading.append(document.createTextNode(title));

        const date = new Date($(entry).children('updated,pubDate,published').first().text());
        const info = $('<div class="sys-rss-item-info bx-def-font-small bx-def-font-grayed">');
        info.append($('<span>').text(isNaN(date.getTime()) ? '' : date.toLocaleString()));
        return row.append(body, info);
    }

    $.fn.dolRSSFeed = function (options = {}) {
        return this.each(function () {
            const holder = $(this);
            const object = holder.attr('rssobject');
            const id = holder.attr('rssid');
            if ((!id || !object) && !options.forceUrl)
                return false;

            const limit = parseInt(holder.attr('rssnum'), 10);
            const member = parseInt(holder.attr('member'), 10) || 0;
            const url = options.forceUrl || sUrlRoot + 'get_rss_feed.php?' + $.param({object, id, member});
            bx_loading_content(holder, true, true);
            // Keep the original XML. The jFeed item model drops enclosures and Media RSS groups.
            $.ajax({
                url,
                dataType: 'xml',
                error: function () {
                    if (typeof options.onError === 'function')
                        options.onError();
                },
                success: function (xml) {
                    const channel = xml.querySelector('channel,feed');
                    if (!channel)
                        return;
                    if (typeof options.onLoad === 'function')
                        options.onLoad();

                    const wrapper = $('<div class="sys-rss-feed-wrapper bx-def-bc-margin bx-def-padding-sec-top">');
                    const entries = channel.localName === 'feed' ? $(channel).children('entry') : xml.getElementsByTagName('item');
                    const count = limit > 0 ? Math.min(limit, entries.length) : entries.length;
                    for (let i = 0; i < count; i++) {
                        wrapper.append(renderItem(entries[i]),
                            $('<hr class="bx-def-hr bx-def-margin-sec-top bx-def-margin-sec-bottom">'));
                    }

                    holder.hide().empty().append(wrapper);
                    const source = feedLink(channel);
                    if (source) {
                        const more = link(source).addClass('bx-def-margin-sec-left sys-rss-read-more-link');
                        more.text($(channel).children('title').first().text());
                        holder.append($('<div class="sys-rss-read-more">').append($('<i class="sys-icon link">'), more));
                    }

                    if (typeof options.onBeforeShow === 'function')
                        options.onBeforeShow();
                    holder.show();
                    if (typeof options.onShow === 'function')
                        options.onShow();
                }
            });
        });
    };
})(jQuery);

/** @} */
