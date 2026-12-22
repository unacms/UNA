function bx_ex_editor_init(oEditor, oParams)
{
    // the look of a text input is in tailwind.css (.bx-form-input-html-editor); the text inside reads as it will be shown (.bx-def-vanilla-html)
    $(oParams.selector).after("<div id='" + oParams.name + "' class='" + oParams.name + " bx-def-font-inputs bx-form-input-textarea bx-form-input-html bx-form-input-html-editor bx-def-vanilla-html max-w-none w-full text-base flex-wrap" + (oParams.css_class ? ' ' + oParams.css_class : '') + "'></div>" );
    
    $(oParams.selector).hide();
    
    var oImage = {
        class: ImageTool,
            config: {
            field: 'file',    
            uploader: {
              uploadByFile(file){
                    return new Promise((resolve, reject) => {
                        const formData = new FormData();
                        formData.append("file", file);
                        if (oParams.upload_token)
                            formData.append("ut", oParams.upload_token);
                        fetch(oParams.root_url + "storage.php?o=sys_images_editor&t=sys_images_editor&a=upload", {
                                method: "POST",
                                body: formData
                            }
                        )
                        .then(response => response.json())
                        .then(result => {
                            if ('undefined' != typeof(result.link))
                                resolve({
                                    success: 1,
                                    file: {
                                        url: result.link,
                                    }
                                });
                            else
                                reject("Upload failed");
                        })
                        .catch(error => {
                            reject("Upload failed");
                        });
                    });    
              },

              uploadByUrl(url){
                  return new Promise((resolve, reject) => {
                      resolve({
                        success: 1,
                        file: {
                            url: url,
                        }
                      });
                  });
              }
            }    
        }
    };
    
    var oTools = {
        paragraph: {
          class: Paragraph,
          inlineToolbar: true,
        },
        mention: BxMention,
        marker: Marker,
        inlineCode: InlineCode,
        bxframe: BxFrameBlock, // what the attachments' buttons insert (no button of its own)
    };

    if (oParams.toolbar){
        oParams.toolbar.forEach(function(item){
            switch(item) {
                case 'header':
                    // H1 is the page's own title
                    oTools.header = {
                        class: Header,
                        config: {
                            levels: [2, 3, 4],
                            defaultLevel: 2
                        }
                    };
                    break;

                case 'list':
                    oTools.list = List;
                    break;

                case 'image':
                    oTools.image = oImage;
                    break;

                case 'embed':
                    oTools.embedblock = BxEmbedBlock;
                    break;

                case 'code':
                    oTools.code = CodeTool;
                    break;

                case 'delimiter':
                    oTools.delimiter = Delimiter;
                    break;
            }
        })
    }
    // the attachments' pictures in an editor without images in its toolbar: they are inserted and read back,
    // and a picture pasted with a text from elsewhere is still dropped
    if (!oTools.image)
        oTools.bximage = {
            class: class extends ImageTool {
                static get pasteConfig() {
                    return {tags: ['BX-IMAGE']};
                }

                onPaste(oEvent) {
                    var oData = BxFrameBlock.unwrap(oEvent.detail.data);
                    if (oData && oData.src)
                        this.data = {file: {url: oData.src}, caption: ''};
                }
            },
            config: oImage.config,
            toolbox: false
        };

    // the text the page came with stays in the textarea until the editor has shown it: a change the editor
    // reports while it is still empty (as it starts) would clear it, and a form saved again would lose it
    var bRendered = $(oParams.selector).val() == '';
    // the textarea gets what the editor holds; saves run at the same time, only the last one counts
    var iSave = 0;
    var fSave = () => {
        if (!bRendered)
            return;

        const iCurrent = ++iSave;
        oEditor.save().then((savedData) =>{
            if (iCurrent !== iSave)
                return;

            const edjsParser = edjsHTML({code: bx_ex_editor_custom_parser_code, embedblock: bx_ex_editor_custom_parser_embedblock, bxframe: bx_ex_editor_custom_parser_bxframe, bximage: bx_ex_editor_custom_parser_bximage});
            oData = edjsParser.parse(savedData);
            var s ='';
            oData.forEach(function(item){
                s += item;
            })

            $(oParams.selector).val(s);

            bx_editor_on_space_enter (s, oParams.selector);

        }).catch((error) =>{
            console.log("error", error)
        })  
    };
    oEditor = new EditorJS({
        holder : document.getElementById(oParams.name),
        minHeight: oParams.css_class && oParams.css_class.indexOf('bx-form-input-html-mini') != -1 ? 0 : 16, // compact room under the text; the box's own height is in tailwind.css
        placeholder: $(oParams.selector).attr('placeholder') || '',
        inlineToolbar: oParams.toolbar_inline.concat(['mention']),
        tools: oTools,
        onReady: () => {
            var fMarkReady = () => {
                $('#' + oParams.name).attr('data-bx-editor-ready', '1').trigger('bx_editor_ready');
            };
            if ($(oParams.selector).val() != ''){
               
                const doc = new DOMParser().parseFromString($(oParams.selector).val(), "text/html");
                var a = doc.getElementsByClassName('bx-embed-link');
                Array.prototype.forEach.call(a, function(i) {
                    i.innerHTML = i.getAttribute('source');
                });
                BxFrameBlock.wrap(doc, 'iframe', 'bx-frame');
                if (oTools.bximage)
                    BxFrameBlock.wrap(doc, 'img', 'bx-image');
                
                const fRendered = () => {
                    bRendered = true;
                    fMarkReady();
                };
                Promise.resolve(oEditor.blocks.renderFromHTML(doc.documentElement.getElementsByTagName('body')[0].innerHTML)).then(fRendered, fRendered);
            }
            else {
                fMarkReady();
            }
        },
        onChange: fSave
    }); 

    // the block with the caret: a press on a button outside the editor makes the editor forget it
    var oState = {editor: oEditor, tools: oTools, save: fSave, index: -1};
    $(oParams.selector).data('bx-editor', oState);
    $('#' + oParams.name).on('focusin keyup mouseup', function() {
        setTimeout(function() {
            var iIndex = oEditor.blocks ? oEditor.blocks.getCurrentBlockIndex() : -1;
            if (iIndex >= 0)
                oState.index = iIndex;
        }, 0);
    });

    // a press on the box around the text (its padding, the room under a short text) puts the caret at the end
    $('#' + oParams.name).on('click', function(oEvent) {
        if (oEvent.target === this)
            oEditor.focus(true);
    });

    tribute = new Tribute({
        collection: [
            {
                selectTemplate: function(item) {
                    if (this.range.isContentEditable(this.current.element)) {
                        return ('<a class="bx-mention-link" title="' + item.original.label + '" dchar="@" data-profile-id="' + item.original.value + '" href="' + item.original.url + '">@' + item.original.label + '</a>');
                    }
                    return "@" + item.original.value;
                },
                values: function (text, cb) {
                    $.getJSON(oParams.root_url + "/searchExtended.php?action=get_mention&symbol=%40&", {term: text}, function(data) {
                        cb(data);
                    });
                },
                lookup: "label",
                fillAttr: "label"
            },
            {
                trigger: "#",
                selectTemplate: function(item) {
                    if (this.range.isContentEditable(this.current.element)) {
                        return ('<a class="bx-mention-link" title="' + item.original.label + '" dchar="#" data-profile-id="' + item.original.value + '" href="' + item.original.url + '">#' + item.original.label + '</a>');
                    }
                    return "#" + item.original.value;
                },
                values: function (text, cb) {
                    $.getJSON(oParams.root_url + "/searchExtended.php?action=get_mention&symbol=%23&", {term: text}, function(data) {
                        cb(data);
                    });
                },
                lookup: "label",
                fillAttr: "label"
            }
        ]
    })
    tribute.attach(document.getElementById(oParams.name));
    
    document.getElementById(oParams.name).removeAttribute("contenteditable");
}


function bx_ex_editor_custom_parser_embedblock(block)
{
    if (block.data && block.data.source)
        return '<div class="bx-embed-link" source="' + block.data.source + '"></div>';
}

/**
 * Code is text: the library's own parser saves it as it is, and "<b>" in it would become a tag.
 */
function bx_ex_editor_custom_parser_code(block)
{
    return '<pre><code>' + $('<div>').text(block.data.code).html() + '</code></pre>';
}

function bx_ex_editor_custom_parser_bxframe(block)
{
    var oFrame = BxFrameBlock.create(block.data);
    return oFrame ? oFrame.outerHTML : '';
}

function bx_ex_editor_custom_parser_bximage(block)
{
    return block.data.file && block.data.file.url ? $('<img />', {src: block.data.file.url, alt: 'Image'}).prop('outerHTML') : '';
}

/**
 * An iframe in the text: a video, an audio or a poll inserted from the form's attachments.
 */
class BxFrameBlock {
    constructor({ data }) {
        this.data = data || {};
    }

    static get attrs() {
        return ['src', 'title', 'width', 'height', 'frameborder', 'allow', 'allowfullscreen', 'sandbox'];
    }

    static parse(oFrame) {
        var oData = {};
        BxFrameBlock.attrs.forEach(function(sName) {
            if (oFrame.hasAttribute(sName))
                oData[sName] = oFrame.getAttribute(sName);
        });
        return oData;
    }

    static create(oData) {
        if (!oData || !/^(https?:)?\/\//i.test(oData.src || ''))
            return null;

        var oFrame = document.createElement('iframe');
        BxFrameBlock.attrs.forEach(function(sName) {
            if (oData[sName] !== undefined)
                oFrame.setAttribute(sName, oData[sName]);
        });
        return oFrame;
    }

    /**
     * The editor drops an element without a text as it reads the saved text, so an iframe (or a picture) comes to it
     * as an element with one, of a name no text has (see pasteConfig), on the top level: a paragraph is split around it.
     */
    static wrap(oDoc, sSelector, sTag) {
        Array.prototype.slice.call(oDoc.body.querySelectorAll(sSelector)).forEach(function(oNode) {
            var oHolder = oDoc.createElement(sTag);
            oHolder.setAttribute('data-bx-block', JSON.stringify(BxFrameBlock.parse(oNode)));
            oHolder.textContent = oNode.getAttribute('src') || '';
            oNode.parentNode.replaceChild(oHolder, oNode);

            while (oHolder.parentNode && oHolder.parentNode !== oDoc.body) {
                var oParent = oHolder.parentNode;
                var oRest = oParent.cloneNode(false);
                while (oHolder.nextSibling)
                    oRest.appendChild(oHolder.nextSibling);

                oParent.after(oHolder, oRest);
                [oParent, oRest].forEach(function(oPart) {
                    // a part without a text stays while it holds other pictures or frames: they have none of their own
                    if (!oPart.textContent.trim() && !oPart.querySelector('img, iframe, video, audio, hr'))
                        oPart.remove();
                });
            }
        });
    }

    static unwrap(oHolder) {
        try {
            return JSON.parse(oHolder.getAttribute('data-bx-block'));
        }
        catch (oError) {
            return null;
        }
    }

    static get pasteConfig() {
        return {tags: ['BX-FRAME']};
    }

    onPaste(oEvent) {
        var oData = BxFrameBlock.unwrap(oEvent.detail.data);
        if (!oData)
            return;

        this.data = oData;
        this._draw();
    }

    render() {
        this.wrapper = document.createElement('div');
        this._draw();
        return this.wrapper;
    }

    _draw() {
        this.wrapper.innerHTML = '';

        var oFrame = BxFrameBlock.create(this.data);
        if (!oFrame)
            return;

        oFrame.style.maxWidth = '100%';
        if (this.data.id)
            oFrame.id = this.data.id;
        this.wrapper.appendChild(oFrame);
    }

    save() {
        return this.data;
    }

    validate(oData) {
        return !!BxFrameBlock.create(oData);
    }
}

var oLink ='';

class BxEmbedBlock {
    constructor({ data, block }){
        this.blockAPI = block

        this.nodes = {
            linkContent: null,
        };
        if (this.data && this.data.source)
            this.source = data.source;
        
        this.wrapper = undefined;
        this.data = data;    
    }
    
    static get toolbox() {
        return {
          title: 'Embed',
          icon: '<svg width="19" height="13" viewBox="0 0 19 13"><path d="M18.004 5.794c.24.422.18.968-.18 1.328l-4.943 4.943a1.105 1.105 0 1 1-1.562-1.562l4.162-4.162-4.103-4.103A1.125 1.125 0 1 1 12.97.648l4.796 4.796c.104.104.184.223.239.35zm-15.142.547l4.162 4.162a1.105 1.105 0 1 1-1.562 1.562L.519 7.122c-.36-.36-.42-.906-.18-1.328a1.13 1.13 0 0 1 .239-.35L5.374.647a1.125 1.125 0 0 1 1.591 1.591L2.862 6.341z"></path></svg>'
        };
    }

     render() {
        this.wrapper = document.createElement('p');
        if (this.data && this.data.source){
            this._createEmbed(this.data.source);
            return this.wrapper;
        }
         else{
             this._createInput();
         }

         return this.wrapper; 
    }
    
    _createEmbed(sLink){
        var oObj = document.createElement('div');
        oObj.setAttribute('source', sLink)
        oObj.className = 'bx-embed-link';
        this.wrapper.removeChild(this.wrapper.querySelector('input'));
        this.wrapper.appendChild(oObj);
        this.blockAPI.dispatchChange();
    }
    
     _createInput(){
        var oObj = document.createElement('input');
        oObj.className = 'bx-def-font-inputs bx-form-input-text';
        oObj.setAttribute('placeholder', _t('_bx_editor_embed_popup_header'));
        oObj.addEventListener('blur', (event) => {
            if (oObj.value != ''){
                this._createEmbed(oObj.value);
            }
        });
        this.wrapper.appendChild(oObj);
    }
   
    save(blockContent){
        const div = blockContent.querySelector('div');
        if (div){
            return {
                source: div.getAttribute('source')
            }
        }
    }
   
    static get pasteConfig() {
        return {
            tags: ['DIV'],
        }
    }
    
    onPaste(event) {
        if (event.detail.data.attributes.source){
            var sSource = event.detail.data.attributes.source.nodeValue;
            this._createEmbed(sSource);
            this.data.source = sSource;
        }
    }
    
    static get sanitize(){
        return {
            url: true, // disallow HTML
        }
    }
    
    validate(savedData) {

        return true;
    }
}

class BxMention {

    static get CSS() {
        return 'bx-mention-link';
    };

    constructor({api}) {
        this.api = api;

        this.button = null;

        this.tag = 'a';

        this.iconClasses = {
          base: this.api.styles.inlineToolButton,
          active: this.api.styles.inlineToolButtonActive
        };
    }

    static get isInline() {
        return true;
    }

    render() {
        return;
    }
    
    surround(range) {
        if (!range) {
            return;
        }

        let termWrapper = this.api.selection.findParentTag(this.tag, BxMention.CSS);

        if (termWrapper) {
            this.unwrap(termWrapper);
        } else {
            this.wrap(range);
        }
    }

    wrap(range) {
        let marker = document.createElement(this.tag);

        marker.classList.add(BxMention.CSS);

        marker.appendChild(range.extractContents());
        range.insertNode(marker);

        this.api.selection.expandToTag(marker);
    }

    unwrap(termWrapper) {
        this.api.selection.expandToTag(termWrapper);

        let sel = window.getSelection();
        let range = sel.getRangeAt(0);

        let unwrappedContent = range.extractContents();

        termWrapper.parentNode.removeChild(termWrapper);

        range.insertNode(unwrappedContent);

        sel.removeAllRanges();
        sel.addRange(range);
    }
    
    checkState() {
        const termTag = this.api.selection.findParentTag(this.tag, BxMention.CSS);

        this.button.classList.toggle(this.iconClasses.active, !!termTag);
    }
    
    get toolboxIcon() {
        return require('./../assets/icon.svg').default;
    }
    
    static get sanitize() {
        return {
            a: function(el) {
                return {
                  class: BxMention.CSS,
                  href: el.getAttribute('href'),
                  'data-profile-id': el.getAttribute('data-profile-id'),
                  title: el.getAttribute('title'),
                  dchar: el.getAttribute('dchar')
                }
            }
        };
    }
}

function bx_editor_on_space_enter (sCode, sEditorId, bSpace = true)
{
    if (typeof glBxEditorOnSpaceEnterTimer !== 'undefined')
        clearTimeout(glBxEditorOnSpaceEnterTimer);
    
    if (bSpace)
        glBxEditorOnSpaceEnterTimer = setTimeout(bx_editor_on_space_enter_in, 500, sCode, sEditorId);
    else
        bx_editor_on_space_enter_in(sCode, sEditorId);
}

function bx_editor_on_space_enter_in(sCode, sEditorId) {
    glBxEditorOnSpaceEnterTimer = undefined;
    if (typeof glOnSpaceEnterInEditor !== 'undefined' && glOnSpaceEnterInEditor instanceof Array) {
        for (var i = 0; i < glOnSpaceEnterInEditor.length; i++) {
            if (typeof glOnSpaceEnterInEditor[i] === "function") {;                                             
                glOnSpaceEnterInEditor[i](sCode, sEditorId);
            }
        }
    }
}

/**
 * The editor shows a block's HTML as it is, so what comes from outside keeps only the text's own markup.
 */
function bx_ex_editor_clean_html (oRoot)
{
    $(oRoot).find('script, style, template, noscript, svg, math, object, embed, link, meta').remove();

    oRoot.querySelectorAll('*').forEach(function(oElement) {
        // an image and an iframe become blocks of their own, which take the attributes they need
        if (/^(img|iframe)$/i.test(oElement.tagName))
            return;

        Array.prototype.slice.call(oElement.attributes).forEach(function(oAttr) {
            if (oElement.tagName !== 'A' || oAttr.name !== 'href' || !/^(https?|mailto|tel):$/.test(oElement.protocol))
                oElement.removeAttribute(oAttr.name);
        });
    });
}

/**
 * The editor's blocks for HTML: a run of inline elements is one paragraph, images and iframes are found at any depth.
 */
function bx_ex_editor_html_to_blocks (oParent, oTools)
{
    var aBlocks = [];
    var sInline = '';

    var fFlush = function() {
        if ($('<div>').html(sInline).text().trim() !== '')
            aBlocks.push(['paragraph', {text: sInline.trim()}]);
        sInline = '';
    };

    oParent.childNodes.forEach(function(oNode) {
        if (oNode.nodeType === Node.TEXT_NODE) {
            sInline += $('<div>').text(oNode.textContent).html();
            return;
        }
        if (oNode.nodeType !== Node.ELEMENT_NODE)
            return;

        var sTag = oNode.tagName.toLowerCase();
        var bMedia = !!oNode.querySelector('img, iframe');

        if (!bMedia && /^(a|abbr|b|br|code|del|em|font|i|ins|mark|s|small|span|strong|sub|sup|u)$/.test(sTag)) {
            sInline += oNode.outerHTML;
            return;
        }

        fFlush();
        if (sTag === 'img') {
            if (oNode.getAttribute('src'))
                aBlocks.push(['image', {file: {url: oNode.getAttribute('src')}}]);
        }
        else if (sTag === 'iframe')
            aBlocks.push(['bxframe', BxFrameBlock.parse(oNode)]);
        else if (!bMedia && /^h[2-4]$/.test(sTag) && oTools.header)
            aBlocks.push(['header', {text: oNode.innerHTML, level: parseInt(sTag.substring(1))}]);
        else if (!bMedia && (sTag === 'ul' || sTag === 'ol') && oTools.list)
            aBlocks.push(['list', {
                style: sTag === 'ol' ? 'ordered' : 'unordered',
                items: Array.prototype.map.call(oNode.children, function(oItem) { return oItem.innerHTML; })
            }]);
        else
            aBlocks = aBlocks.concat(bx_ex_editor_html_to_blocks(oNode, oTools));
    });
    fFlush();

    return aBlocks;
}

/**
 * Insert HTML after the block with the caret (in its place when it is empty), or at the end.
 */
function bx_editor_insert_html (sEditorId, sImgId, sHtml)
{
    var oState = $(document.getElementById(sEditorId)).data('bx-editor');
    if (!oState)
        return;

    var oDoc = new DOMParser().parseFromString(sHtml, 'text/html');
    bx_ex_editor_clean_html(oDoc.body);

    var aBlocks = bx_ex_editor_html_to_blocks(oDoc.body, oState.tools);
    aBlocks.forEach(function(aBlock) {
        if (aBlock[0] === 'image' && !oState.tools.image)
            aBlock[0] = 'bximage';
        if (aBlock[0] === 'bxframe')
            aBlock[1].id = sImgId;
    });

    oState.editor.isReady.then(function() {
        var oBlocks = oState.editor.blocks;
        aBlocks.forEach(function(aBlock) {
            var iCount = oBlocks.getBlocksCount();
            var iIndex = oState.index >= 0 && oState.index < iCount ? oState.index : iCount - 1;
            var oCurrent = iIndex >= 0 ? oBlocks.getBlockByIndex(iIndex) : undefined;
            var bReplace = !!oCurrent && oCurrent.name === 'paragraph' && oCurrent.isEmpty;

            oState.index = bReplace ? iIndex : iIndex + 1;
            oBlocks.insert(aBlock[0], aBlock[1], {}, oState.index, true, bReplace);
        });
        // the editor reports the block it replaced before the new one is in place
        oState.save();
    });
}

function bx_editor_insert_img (sEditorId, sImgId, sImgUrl, sClasses)
{
    bx_editor_insert_html(sEditorId, sImgId, $('<img />', {src: sImgUrl}).prop('outerHTML'));
}

function bx_editor_remove_img (aEditorIds, aMarkers) 
{
    aEditorIds.forEach(function(sEditorId) {
        var oState = $(document.getElementById(sEditorId)).data('bx-editor');
        if (!oState || !oState.editor.blocks)
            return;

        for (var i = oState.editor.blocks.getBlocksCount() - 1; i >= 0; i--)
            if ($(oState.editor.blocks.getBlockByIndex(i).holder).find(aMarkers.join(',')).length)
                oState.editor.blocks.delete(i);
    });
}
