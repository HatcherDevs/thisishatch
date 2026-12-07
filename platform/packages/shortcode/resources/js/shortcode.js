'use strict'

$(() => {
    $.fn.serializeObject = function () {
        let o = {}
        let a = this.serializeArray()
        $.each(a, function () {
            if (o[this.name]) {
                if (!o[this.name].push) {
                    o[this.name] = [o[this.name]]
                }
                o[this.name].push(this.value || '')
            } else {
                o[this.name] = this.value || ''
            }
        })

        return o
    }

    const $shortcodeListModal = $('#shortcode-list-modal')
    const $shortcodeFormModal = $('#shortcode-modal')

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-project-preview]')

        if (!button) {
            return
        }

        event.preventDefault()

        const sourceForm = button.closest('form')

        if (!sourceForm) {
            return
        }

        const previewForm = document.createElement('form')
        previewForm.method = 'post'
        previewForm.action = button.dataset.previewUrl
        previewForm.target = '_blank'
        previewForm.setAttribute('rel', 'noopener noreferrer')
        previewForm.hidden = true

        const appendField = (name, value) => {
            const input = document.createElement('input')
            input.type = 'hidden'
            input.name = name
            input.value = value ?? ''
            previewForm.appendChild(input)
        }

        appendField('_token', sourceForm.querySelector('[name="_token"]')?.value)

        const editor = window.EDITOR?.CKEDITOR?.content

            ;['title', 'image', 'cover', 'year', 'tagline', 'content', 'category_id', 'tag_names'].forEach((name) => {
                const field = sourceForm.querySelector('[name="' + name + '"]')
                const value = name === 'content' && typeof editor?.getData === 'function'
                    ? editor.getData()
                    : field?.value

                appendField(name, value)
            })

        document.body.appendChild(previewForm)
        previewForm.submit()
        window.setTimeout(() => previewForm.remove(), 1000)
    })

    // Function to escape HTML entities
    function escapeHtml(text) {
        if (typeof text !== 'string') return text

        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }

        return text.replace(/[&<>"']/g, function (m) { return map[m] })
    }

    function buildPreviewDocument(html) {
        const previewDocument = new DOMParser().parseFromString('<body>' + html + '</body>', 'text/html')

        previewDocument.querySelectorAll('script').forEach((script) => script.remove())
        previewDocument.querySelectorAll('*').forEach((element) => {
            Array.from(element.attributes)
                .filter((attribute) => /^on/i.test(attribute.name))
                .forEach((attribute) => element.removeAttribute(attribute.name))
        })

        previewDocument
            .querySelectorAll('section.pd2-video, section.pd2-midtext, section.pd2-fullimg, section.pd2-grid, section.pd2-three-inline, section.pd2-slides')
            .forEach((section) => {
                section.classList.add(section.classList.contains('pd2-three-inline') ? 'pd2-three-inline-nm' : 'np-content')
            })

        const styles = (window.BB_SHORTCODE_PREVIEW?.styles || [])
            .map((style) => '<link rel="stylesheet" href="' + escapeHtml(style) + '">')
            .join('')
        const interactionStyles = '<style>html,body,html *{cursor:auto!important}.pd2-slides .swiper{cursor:grab!important}.pd2-slides .swiper:active{cursor:grabbing!important}</style>'
        const scripts = (window.BB_SHORTCODE_PREVIEW?.scripts || [])
            .map((script) => '<script src="' + escapeHtml(script) + '"><\/script>')
            .join('')
        const sliderInitializer = '<script>' +
            'if (typeof window.Swiper === "function") { document.querySelectorAll(".pd2-slides .pd2-slides-swiper").forEach(function (slider) { var slideCount = slider.querySelectorAll(".swiper-slide").length; new window.Swiper(slider, { slidesPerView: "auto", spaceBetween: 16, breakpoints: { 768: { slidesPerView: 2, spaceBetween: 20 }, 1024: { slidesPerView: 3, spaceBetween: 22 } }, loop: slideCount > 3, grabCursor: true, keyboard: { enabled: true } }); }); } ' +
            '(function () { var scheduled = false; var content = document.getElementById("main"); function reportHeight() { scheduled = false; if (!content) { return; } var bounds = content.getBoundingClientRect(); var height = Math.max(content.scrollHeight, content.offsetHeight, bounds.bottom + window.scrollY); window.parent.postMessage({ type: "shortcode-preview-height", height: height }, "*"); } function scheduleReport() { if (!scheduled) { scheduled = true; window.setTimeout(reportHeight, 0); } } if (content && typeof ResizeObserver === "function") { var observer = new ResizeObserver(scheduleReport); observer.observe(content); content.querySelectorAll("img").forEach(function (image) { observer.observe(image); }); window.__shortcodePreviewResizeObserver = observer; } if (content && typeof MutationObserver === "function") { var mutations = new MutationObserver(scheduleReport); mutations.observe(content, { childList: true, subtree: true, attributes: true, characterData: true }); window.__shortcodePreviewMutationObserver = mutations; } window.addEventListener("load", scheduleReport); window.addEventListener("resize", scheduleReport); document.addEventListener("load", scheduleReport, true); if (document.fonts && document.fonts.ready) { document.fonts.ready.then(scheduleReport); } scheduleReport(); })();' +
            '<\/script>'
        const viewportResizeListener = '<script>window.addEventListener("message", function (event) { if (event.source === window.parent && event.data && event.data.type === "shortcode-preview-resize") { document.querySelectorAll(".pd2-slides .pd2-slides-swiper").forEach(function (slider) { if (slider.swiper) { slider.swiper.setBreakpoint(); slider.swiper.updateSize(); slider.swiper.updateSlides(); } }); } });<\/script>'
        const widgetSelectionListener = '<script>document.addEventListener("click", function (event) { if (event.target.closest("button,a,input,video,audio")) { return; } window.parent.postMessage({ type: "shortcode-preview-select" }, "*"); }, true);<\/script>'

        return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">' +
            styles + interactionStyles +
            '</head><body><main id="main" class="pd2-page" style="padding-top: 24px"><div class="container w-md-75"><section class="pd2-intro"><div class="project-content pb-5">' +
            previewDocument.body.innerHTML +
            '</div></section></div></main>' + scripts + sliderInitializer + viewportResizeListener + widgetSelectionListener + '</body></html>'
    }

    function initializeInlineShortcodePreviews(editor) {
        const editable = editor?.ui?.view?.editable?.element
        const editorId = editor?.sourceElement?.id

        if (!editable || editorId !== 'content' || editable.dataset.inlineShortcodePreviewReady === 'true') {
            return
        }

        editable.dataset.inlineShortcodePreviewReady = 'true'
        let timeout
        let latestRequestId = 0
        let currentViewport = 'fit'

        const notifyCarouselViewport = (frame) => {
            window.setTimeout(() => {
                frame.contentWindow?.postMessage({ type: 'shortcode-preview-resize' }, '*')
            }, 0)
        }

        const applyPreviewViewport = (frame) => {
            const stage = frame.parentElement

            if (!stage) {
                return
            }

            if (currentViewport === 'fit') {
                frame.style.setProperty('width', '100%', 'important')
                frame.style.setProperty('max-width', '100%', 'important')
                frame.style.setProperty('flex', '0 1 100%', 'important')
                frame.style.transform = 'none'
                stage.style.height = 'auto'
                notifyCarouselViewport(frame)
                return
            }

            const viewportWidth = currentViewport === 'tablet' ? 768 : 390
            const scale = Math.min(1, stage.clientWidth / viewportWidth)

            frame.style.setProperty('width', viewportWidth + 'px', 'important')
            frame.style.setProperty('max-width', 'none', 'important')
            frame.style.setProperty('flex', '0 0 ' + viewportWidth + 'px', 'important')
            frame.style.transform = 'scale(' + scale + ')'
            frame.style.transformOrigin = 'top center'
            stage.style.height = Math.max(frame.offsetHeight * scale, 160) + 'px'
            notifyCarouselViewport(frame)
        }

        const updatePreviewHeight = (frame, height) => {
            const nextHeight = Math.max(Math.ceil(height) + 16, 160) + 'px'

            if (frame.style.height === nextHeight) {
                return
            }

            frame.style.height = nextHeight
            applyPreviewViewport(frame)
        }

        const shortcodeToolbar = document.createElement('div')
        shortcodeToolbar.className = 'shortcode-preview-inline-toolbar'
        shortcodeToolbar.setAttribute('role', 'toolbar')
        shortcodeToolbar.setAttribute('aria-label', 'Shortcode actions')
        shortcodeToolbar.hidden = true

            ;[
                { action: 'edit', label: 'Edit' },
                { action: 'up', label: 'Move up' },
                { action: 'down', label: 'Move down' },
                { action: 'delete', label: 'Delete' },
            ].forEach(({ action, label }) => {
                const button = document.createElement('button')
                button.type = 'button'
                button.className = 'btn btn-sm btn-light'
                button.dataset.shortcodeAction = action
                button.setAttribute('aria-label', label)
                button.title = label

                const icon = window.BB_SHORTCODE_PREVIEW?.actions?.[action]

                if (icon) {
                    button.innerHTML = icon + '<span>' + label + '</span>'
                    button.querySelector('svg')?.setAttribute('aria-hidden', 'true')
                } else {
                    button.textContent = label
                }

                button.addEventListener('mousedown', (event) => event.preventDefault())
                shortcodeToolbar.appendChild(button)
            })

        document.body.appendChild(shortcodeToolbar)

        const getSelectedShortcode = () => {
            const element = editor.model.document.selection.getSelectedElement()

            return element && element.is('element', 'shortcode') ? element : null
        }

        const getShortcodeDomElement = (element) => {
            const viewElement = editor.editing.mapper.toViewElement(element)

            return viewElement ? editor.editing.view.domConverter.mapViewToDom(viewElement) : null
        }

        const getShortcodeCode = (element) => {
            const domElement = getShortcodeDomElement(element)

            return domElement?.getAttribute('code') || ''
        }

        const hideShortcodeToolbar = () => {
            shortcodeToolbar.hidden = true
        }

        const positionShortcodeToolbar = () => {
            if (document.querySelector('.modal.show')) {
                hideShortcodeToolbar()

                return
            }

            const element = getSelectedShortcode()
            const domElement = element ? getShortcodeDomElement(element) : null

            if (!element || !domElement || !domElement.isConnected) {
                hideShortcodeToolbar()

                return
            }

            shortcodeToolbar.hidden = false

            const rect = domElement.getBoundingClientRect()
            const toolbarRect = shortcodeToolbar.getBoundingClientRect()
            const gap = 8
            let top = rect.top - toolbarRect.height - gap

            if (top < gap) {
                top = rect.bottom + gap
            }

            top = Math.min(top, window.innerHeight - toolbarRect.height - gap)
            top = Math.max(gap, top)

            const left = Math.min(Math.max(gap, rect.left), Math.max(gap, window.innerWidth - toolbarRect.width - gap))

            shortcodeToolbar.style.top = top + 'px'
            shortcodeToolbar.style.left = left + 'px'
        }

        const moveSelectedShortcode = (direction) => {
            const element = getSelectedShortcode()

            if (!element) {
                return
            }

            const parent = element.parent

            if (!parent) {
                return
            }

            const index = parent.getChildIndex(element)
            const targetIndex = direction === 'up' ? index - 1 : index + 1

            if (targetIndex < 0 || targetIndex >= parent.childCount) {
                return
            }

            const target = parent.getChild(targetIndex)

            if (!target) {
                return
            }

            editor.model.change((writer) => {
                writer.move(
                    writer.createRangeOn(element),
                    direction === 'up' ? writer.createPositionBefore(target) : writer.createPositionAfter(target),
                )
                writer.setSelection(element, 'on')
            })

            positionShortcodeToolbar()
        }

        const removeSelectedShortcode = () => {
            const element = getSelectedShortcode()

            if (!element) {
                return
            }

            editor.model.change((writer) => writer.remove(element))
            hideShortcodeToolbar()
            editor.editing.view.focus()
        }

        shortcodeToolbar.addEventListener('click', (event) => {
            const button = event.target.closest('[data-shortcode-action]')

            if (!button) {
                return
            }

            event.preventDefault()

            const element = getSelectedShortcode()

            if (!element) {
                return
            }

            const action = button.dataset.shortcodeAction

            if (action === 'edit') {
                const code = getShortcodeCode(element)
                const shortcodeName = code.match(/^\[([a-zA-Z0-9_-]+)/)?.[1]

                hideShortcodeToolbar()

                if (shortcodeName) {
                    document.dispatchEvent(new CustomEvent('ckeditor-bb-shortcode-edit', {
                        detail: { shortcode: code, name: shortcodeName },
                    }))
                }

                return
            }

            if (action === 'up' || action === 'down') {
                moveSelectedShortcode(action)

                return
            }

            if (action === 'delete') {
                removeSelectedShortcode()
            }
        })

        editor.model.document.selection.on('change:range', positionShortcodeToolbar)
        editor.model.document.selection.on('change:attribute', positionShortcodeToolbar)
        editor.model.document.on('change:data', positionShortcodeToolbar)
        editor.editing.view.document.on('blur', hideShortcodeToolbar)
        editor.editing.view.document.on('focus', positionShortcodeToolbar)
        window.addEventListener('scroll', positionShortcodeToolbar, true)
        window.addEventListener('resize', positionShortcodeToolbar)

        window.addEventListener('message', (event) => {
            if (event.data?.type === 'shortcode-preview-select') {
                const frame = Array.from(editable.querySelectorAll('iframe.bb-shortcode-inline-preview'))
                    .find((previewFrame) => previewFrame.contentWindow === event.source)

                if (!frame) {
                    return
                }

                const widget = frame.closest('.bb-shortcode-inline')
                const widgetIndex = Array.from(editable.querySelectorAll('.bb-shortcode-inline')).indexOf(widget)
                const shortcodeElements = Array.from(
                    editor.model.createRangeIn(editor.model.document.getRoot()).getItems()
                ).filter((item) => item.is('element', 'shortcode'))
                const shortcodeElement = shortcodeElements[widgetIndex]

                if (shortcodeElement) {
                    editor.editing.view.focus()
                    editor.model.change((writer) => writer.setSelection(shortcodeElement, 'on'))
                    positionShortcodeToolbar()
                }

                return
            }

            if (event.data?.type !== 'shortcode-preview-height' || !Number.isFinite(event.data.height)) {
                return
            }

            const frame = Array.from(editable.querySelectorAll('iframe.bb-shortcode-inline-preview'))
                .find((previewFrame) => previewFrame.contentWindow === event.source)

            if (frame) {
                updatePreviewHeight(frame, event.data.height)
            }
        })

        const shortcodeButton = document.querySelector('[data-result="content"][data-bb-toggle="shortcode-list-modal"]')
        const toolbar = shortcodeButton?.closest('.btn-list')

        if (toolbar && !toolbar.querySelector('[data-shortcode-preview-viewport]')) {
            const viewportControls = document.createElement('div')
            viewportControls.className = 'btn-group btn-group-sm shortcode-preview-viewport-controls'
            viewportControls.setAttribute('role', 'group')
            viewportControls.setAttribute('aria-label', 'Preview viewport')

                ;[
                    { label: 'Desktop', value: 'fit' },
                    { label: 'Tablet', value: 'tablet' },
                    { label: 'Mobile', value: 'phone' },
                ].forEach(({ label, value }) => {
                    const button = document.createElement('button')
                    button.type = 'button'
                    button.className = 'btn btn-sm btn-outline-secondary'
                    button.dataset.shortcodePreviewViewport = value
                    button.setAttribute('aria-pressed', value === currentViewport ? 'true' : 'false')
                    button.setAttribute('aria-label', label + ' preview')
                    button.title = label + ' preview'
                    button.innerHTML = window.BB_SHORTCODE_PREVIEW.icons[value]
                    button.querySelector('svg')?.setAttribute('aria-hidden', 'true')
                    viewportControls.appendChild(button)
                })

            viewportControls.addEventListener('click', (event) => {
                const button = event.target.closest('[data-shortcode-preview-viewport]')

                if (!button) {
                    return
                }

                currentViewport = button.dataset.shortcodePreviewViewport
                viewportControls.querySelectorAll('[data-shortcode-preview-viewport]').forEach((control) => {
                    control.setAttribute('aria-pressed', control === button ? 'true' : 'false')
                })
                editable.querySelectorAll('iframe.bb-shortcode-inline-preview').forEach(applyPreviewViewport)
            })

            toolbar.appendChild(viewportControls)
        }

        editor.conversion.for('editingDowncast').elementToElement({
            model: 'shortcode',
            view: (modelElement, { writer }) => {
                const code = Array.from(modelElement.getChildren())
                    .map((child) => child.data || '')
                    .join('')
                const match = code.match(/^\[([a-zA-Z0-9_-]+)/)
                const name = match ? match[1] : 'shortcode'
                const label = window.BB_SHORTCODES?.[name] || name
                const widget = writer.createContainerElement('code', {
                    code,
                    class: 'bb-shortcode bb-shortcode-inline',
                    'data-shortcode-name': label,
                    style: 'display:block;width:100%;padding:0;border:0;background:transparent;color:transparent;font-family:inherit;font-size:0;line-height:0;white-space:normal;',
                })
                const stage = writer.createContainerElement('div', {
                    class: 'bb-shortcode-preview-stage',
                    style: 'display:flex;width:100%;justify-content:center;overflow:hidden;',
                })
                const frame = writer.createRawElement('iframe', {
                    class: 'bb-shortcode-inline-preview',
                    'data-shortcode-code': code,
                    title: 'Preview: ' + label,
                    sandbox: 'allow-scripts',
                    style: 'display:block;width:100%;height:220px;min-height:160px;border:0;background:#fff;pointer-events:auto;',
                }, (domElement) => {
                    domElement.addEventListener('load', () => {
                        const previewDocument = domElement.contentDocument

                        if (!previewDocument) {
                            return
                        }

                        const height = Math.max(
                            previewDocument.documentElement.scrollHeight,
                            previewDocument.body.scrollHeight
                        )

                        updatePreviewHeight(domElement, height)
                    })
                })

                writer.insert(writer.createPositionAt(stage, 0), frame)
                writer.insert(writer.createPositionAt(widget, 0), stage)
                writer.setAttribute('contenteditable', 'false', widget)
                writer.addClass('ck-widget', widget)
                writer.setCustomProperty('widget', true, widget)
                writer.setCustomProperty('widgetLabel', [label], widget)
                widget.getFillerOffset = () => null

                return widget
            },
            converterPriority: 'high',
        })

        const shortcodeElements = editor.model.createRangeIn(editor.model.document.getRoot()).getItems()

        for (const item of shortcodeElements) {
            if (item.is('element', 'shortcode')) {
                editor.editing.reconvertItem(item)
            }
        }

        const renderPreviews = () => {
            const requestId = ++latestRequestId
            const widgets = Array.from(editable.querySelectorAll('.bb-shortcode'))
                .map((widget) => ({ widget, code: widget.getAttribute('code') || '' }))
                .filter(({ code }) => code)

            if (!widgets.length) {
                return
            }

            $httpClient
                .make()
                .post(window.BB_SHORTCODE_PREVIEW.codesUrl, {
                    codes: widgets.map(({ code }) => code),
                })
                .then(({ data }) => {
                    if (requestId !== latestRequestId) {
                        return
                    }

                    const previews = Array.isArray(data.data) ? data.data : []

                    widgets.forEach(({ widget, code }, index) => {
                        if (widget.isConnected && widget.getAttribute('code') === code) {
                            const frame = widget.querySelector('iframe.bb-shortcode-inline-preview')

                            if (frame && frame.dataset.previewCode !== code) {
                                frame.dataset.previewCode = code
                                frame.srcdoc = buildPreviewDocument(previews[index] || '<p>No preview is available.</p>')
                                applyPreviewViewport(frame)
                            }
                        }
                    })
                })
                .catch(() => {
                    if (requestId !== latestRequestId) {
                        return
                    }

                    widgets.forEach(({ widget, code }) => {
                        if (widget.isConnected && widget.getAttribute('code') === code) {
                            const frame = widget.querySelector('iframe.bb-shortcode-inline-preview')

                            if (frame) {
                                frame.srcdoc = buildPreviewDocument('<p>Preview unavailable.</p>')
                            }
                        }
                    })
                })
        }

        const queuePreviewUpdate = () => {
            window.clearTimeout(timeout)
            timeout = window.setTimeout(() => {
                renderPreviews()
            }, 350)
        }

        editor.model.document.on('change:data', queuePreviewUpdate)
        renderPreviews()
    }

    function findProjectContentEditor(attempt = 0) {
        const editor = window.EDITOR?.CKEDITOR?.content

        if (editor) {
            initializeInlineShortcodePreviews(editor)
            return
        }

        if (attempt < 50) {
            window.setTimeout(() => findProjectContentEditor(attempt + 1), 100)
        }
    }

    findProjectContentEditor()

    $('[data-bb-toggle="shortcode-item-radio"]').on('change', () => {
        $('[data-bb-toggle="shortcode-use"]').prop('disabled', false).removeClass('disabled')
    })

    $('[data-bb-toggle="shortcode-add-single"]').on('click', function (event) {
        event.preventDefault()

        let formElement = $('.shortcode-modal').find('.shortcode-data-form')
        let formData = formElement.serializeObject()
        let attributes = ''

        $.each(formData, function (name, value) {
            let element = formElement.find('*[name="' + name + '"]')
            let shortcodeAttribute = element.data('shortcode-attribute')
            if ((!shortcodeAttribute || shortcodeAttribute !== 'content') && value) {
                name = name.replace('[]', '')
                if (value && typeof value === 'string') {
                    if (element.is('textarea')) {
                        value = value.replace(/\r?\n/g, '\\n')
                    }

                    value = value.replace(/"([^"]*)"/g, '“$1”')
                    value = value.replace(/"/g, '“')
                }

                if (element.data('shortcode-attribute') !== 'content') {
                    name = name.replace('[]', '')
                    attributes += ' ' + name + '="' + value + '"'
                }
            }
        })

        let content = ''
        let contentElement = formElement.find('*[data-shortcode-attribute=content]')
        if (contentElement != null && contentElement.val() != null && contentElement.val() !== '') {
            content = contentElement.val()
        }

        const $shortCodeKey = $(this).closest('.shortcode-modal').find('.shortcode-input-key').val()

        const editorInstance = $('.add_shortcode_btn_trigger').data('result')

        let shortcode = '[' + $shortCodeKey + attributes + ']' + content + '[/' + $shortCodeKey + ']'

        if (window.EDITOR && window.EDITOR.CKEDITOR && $('.editor-ckeditor').length > 0) {
            window.EDITOR.CKEDITOR[editorInstance].commands.execute('shortcode', shortcode)
        } else if ($('.editor-tinymce').length > 0) {
            shortcode = '[' + $shortCodeKey + attributes + ']' + escapeHtml(content) + '[/' + $shortCodeKey + ']'

            tinymce.get(editorInstance).execCommand('mceInsertContent', false, shortcode)
        } else {
            const coreInsertShortCodeEvent = new CustomEvent('core-insert-shortcode', {
                detail: { shortcode: shortcode },
            })
            document.dispatchEvent(coreInsertShortCodeEvent)
        }

        $(this).closest('.modal').modal('hide')
    })

    $(document).on('click', '[data-bb-toggle="shortcode-list-modal"]', () => {
        $shortcodeListModal.modal('show')
    })

    $('[data-bb-toggle="shortcode-select"]').on('dblclick', (event) => {
        const $currentTarget = $(event.currentTarget)

        triggerShortcode($currentTarget)
    })

    $('[data-bb-toggle="shortcode-use"]').on('click', () => {
        const $shortcodeSelected = $shortcodeListModal
            .find('.shortcode-item-input:checked')
            .closest('.shortcode-item-wrapper')

        triggerShortcode($shortcodeSelected)

        $('[data-bb-toggle="shortcode-item-radio"]').prop('checked', false)
        $('[data-bb-toggle="shortcode-use"]').prop('disabled', true).addClass('disabled')
    })

    $('[data-bb-toggle="shortcode-button-use"]').on('click', (event) => {
        const $shortcodeSelected = $(event.currentTarget).closest('.shortcode-item-wrapper')

        triggerShortcode($shortcodeSelected)
    })

    function triggerShortcode(el) {
        shortcodeCallback({
            href: el.attr('href'),
            key: el.data('key'),
            name: el.data('name'),
            description: el.data('description'),
        })
    }

    function shortcodeCallback(params = {}) {
        const { href, key, name, description = null, data = {}, update = false, previewImage = null } = params

        $('.shortcode-admin-config').html('')

        let $addShortcodeButton = $('.shortcode-modal button[data-bb-toggle="shortcode-add-single"]')

        $addShortcodeButton.text($addShortcodeButton.data(update ? 'update-text' : 'add-text'))

        $('.shortcode-modal .modal-title').text(name)

        if (previewImage != null && previewImage !== '') {
            $('.shortcode-modal .shortcode-preview-image-link').attr('href', previewImage).show()
        } else {
            $('.shortcode-modal .shortcode-preview-image-link').hide()
        }

        $('.shortcode-modal').modal('show')

        const $modalLoading = $shortcodeFormModal.find('.modal-content')
        Botble.showLoading($modalLoading)

        $httpClient
            .make()
            .post(href, data)
            .then(({ data }) => {
                $('.shortcode-data-form').trigger('reset')
                $('.shortcode-input-key').val(key)
                $('.shortcode-admin-config').html(data.data)
                Botble.hideLoading($modalLoading)

                Botble.initResources()
                Botble.initMediaIntegrate()
                Botble.initFieldCollapse()

                document.dispatchEvent(new CustomEvent('core-shortcode-config-loaded'))
            })
    }

    $shortcodeFormModal.on('show.bs.modal', () => {
        $shortcodeListModal.modal('hide')
        $('[data-bb-toggle="shortcode-item-radio"]').prop('checked', false)
        $('[data-bb-toggle="shortcode-use"]').prop('disabled', true).addClass('disabled')
    })

    $(document).on('ckeditor-bb-shortcode-callback', (e) => {
        const { shortcode, options } = e.detail

        shortcodeCallback({
            key: shortcode,
            href: options.url,
            previewImage: '',
        })
    })

    $(document).on('ckeditor-bb-shortcode-edit', (e) => {
        const { shortcode, name } = e.detail
        const $shortcodeItem = $(`[data-bb-toggle="shortcode-select"][data-key="${name}"]`)
        const description = $shortcodeItem.length > 0 ? $shortcodeItem.data('description') : ''

        shortcodeCallback({
            key: name,
            href: $shortcodeItem.data('url'),
            data: {
                key: name,
                code: shortcode,
            },
            name: $shortcodeItem.data('name'),
            description: description,
            previewImage: '',
            update: true,
        })
    })

    $('.shortcode-list-modal')
        .on('keyup', 'input[type="search"]', function (e) {
            e.preventDefault()

            const search = $(this).val().toLowerCase()

            $('.shortcode-item-wrapper').each((index, element) => {
                const $element = $(element)
                const name = $element.data('name').toLowerCase()
                const description = $element.data('description').toLowerCase()

                if (name.includes(search) || description.includes(search)) {
                    $element.parent().show()
                } else {
                    $element.parent().hide()
                }
            })

            if ($('.shortcode-item-wrapper:visible').length === 0) {
                $('.shortcode-empty').show()
            } else {
                $('.shortcode-empty').hide()
            }
        })
        .on('click', '[data-bb-toggle="shortcode-clear-search"]', function (e) {
            e.preventDefault()

            $(this)
                .closest('.shortcode-list-modal')
                .find('input[type="search"]')
                .val('')
                .trigger('keyup')
                .trigger('focus')
        })
})
